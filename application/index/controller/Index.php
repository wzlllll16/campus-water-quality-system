<?php
namespace app\index\controller;

use think\Controller;
use think\Db;
use think\facade\Session;
use app\index\model\User;
use app\index\model\SystemLog;
use app\index\model\InspectionTask;
use app\index\model\Device;

// 首页 / 登录 / 登出 / 改密码 / 验证码 / 工作台
// 注意：本控制器不继承 Base（登录页不需要登录校验），全部按 PHP 5.6 兼容语法编写。
class Index extends Controller
{
    // 验证码字符集：去掉易混淆的 0/O/1/I/l
    const CAPTCHA_CHARS = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    // base.html 用到的公共模板变量（登录页不走 Base 控制器，这里单独赋值）
    protected function assignCommon()
    {
        $roleNames = array('admin' => '系统管理员', 'inspector' => '巡检员', 'reviewer' => '审核员');
        $role = Session::get('role');
        $this->assign('current_user', Session::get('username'));
        $this->assign('current_role', $role);
        $this->assign('role_name', isset($roleNames[$role]) ? $roleNames[$role] : '');
        $this->assign('is_admin', $role === 'admin');
        $this->assign('flash_msg', Session::pull('flash_msg'));
    }

    public function index()
    {
        if (Session::has('user_id')) {
            return $this->redirect(url('index/Index/dashboard'));
        }
        return $this->redirect(url('index/Index/login'));
    }

    // 登录：先验验证码，再验用户名密码（与 Flask 版顺序一致）
    public function login()
    {
        $this->assignCommon();
        if ($this->request->isPost()) {
            list($ok, $err) = $this->checkCaptcha();
            if (!$ok) {
                $this->assign('flash_msg', $err);
                return $this->fetch('login');
            }
            $username = $this->request->post('username', '');
            $password = $this->request->post('password', '');
            $u = User::findByUsername($username);
            if ($u && User::verifyPassword($password, $u['salt'], $u['password_hash'])) {
                if ($u['status'] !== 'active') {
                    $this->assign('flash_msg', '账号已被停用，请联系管理员');
                    return $this->fetch('login');
                }
                Session::set('user_id', $u['id']);
                Session::set('username', $u['username']);
                Session::set('role', $u['role']);
                Session::set('real_name', $u['real_name']);
                SystemLog::write($u['username'], '登录', '用户登录系统');
                return $this->redirect(url('index/Index/dashboard'));
            }
            Session::set('flash_msg', '用户名或密码错误');
            $this->assign('flash_msg', Session::pull('flash_msg'));
        }
        return $this->fetch('login');
    }

    public function logout()
    {
        if (Session::has('username')) {
            SystemLog::write(Session::get('username'), '退出登录', '');
        }
        Session::clear();
        return $this->redirect(url('index/Index/login'));
    }

    // 改密码：校验原密码，重新生成新盐
    public function changePassword()
    {
        $this->assignCommon();
        if (!Session::has('user_id')) {
            return $this->redirect(url('index/Index/login'));
        }
        if ($this->request->isPost()) {
            $u = User::findById(Session::get('user_id'));
            $old = $this->request->post('old_password', '');
            $new = $this->request->post('new_password', '');
            $confirm = $this->request->post('confirm_password', '');
            if (!User::verifyPassword($old, $u['salt'], $u['password_hash'])) {
                Session::set('flash_msg', '原密码错误');
            } elseif ($new === '' || $new !== $confirm) {
                Session::set('flash_msg', '两次新密码不一致或为空');
            } else {
                User::changePassword(Session::get('user_id'), $new);
                SystemLog::write(Session::get('username'), '修改密码', '');
                Session::set('flash_msg', '密码修改成功');
                return $this->redirect(url('index/Index/dashboard'));
            }
        }
        $this->assignCommon();
        return $this->fetch('change_password');
    }

    // 工作台
    public function dashboard()
    {
        $this->assignCommon();
        if (!Session::has('user_id')) {
            return $this->redirect(url('index/Index/login'));
        }
        $exceed = Db::name('measurements')->where('result', '超标')->count();
        $tasks = InspectionTask::allWithPoint();
        $overdue = 0;
        $done = 0;
        foreach ($tasks as $t) {
            if ($t['display_status'] === '已逾期') {
                $overdue++;
            }
            if ($t['status'] === '已完成') {
                $done++;
            }
        }
        $total = count($tasks) ? count($tasks) : 1;
        $pendingAnom = Db::name('anomalies')->where('status', '待审核')->count();
        $dueDevices = Device::dueSoon();
        $dueText = array();
        foreach ($dueDevices as $d) {
            $dueText[] = $d['name'] . '（' . $d['next_maintenance_date'] . '）';
        }
        $this->assign('due_text', implode('、', $dueText));
        $recent = Db::name('measurements')->order('id desc')->limit(5)->select();
        $this->assign('exceed', $exceed);
        $this->assign('tasks', $tasks);
        $this->assign('overdue', $overdue);
        $this->assign('done', $done);
        $this->assign('total', count($tasks));
        $this->assign('rate', round($done / $total * 100));
        $this->assign('pending_anom', $pendingAnom);
        $this->assign('due_devices', $dueDevices);
        $this->assign('recent', $recent);
        $this->assignCommon();
        return $this->fetch('dashboard');
    }

    // ---------- 登录验证码 ----------
    // GET /captcha.png：GD 画 150x50 PNG，白底，每字符随机颜色/位置/轻微旋转，
    // 4 条干扰线、80 个噪点。验证码存 $_SESSION（ThinkPHP session），300 秒过期。
    public function captcha()
    {
        $length = 5;
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= self::CAPTCHA_CHARS[mt_rand(0, strlen(self::CAPTCHA_CHARS) - 1)];
        }
        Session::set('captcha_code', $code);
        Session::set('captcha_expires', time() + 300);

        $w = 150;
        $h = 50;
        $img = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($img, 255, 255, 255);
        imagefill($img, 0, 0, $white);
        // 干扰线
        for ($i = 0; $i < 4; $i++) {
            $c = imagecolorallocate($img, mt_rand(150, 220), mt_rand(150, 220), mt_rand(150, 220));
            imageline($img, mt_rand(0, $w), mt_rand(0, $h), mt_rand(0, $w), mt_rand(0, $h), $c);
        }
        // 噪点
        for ($i = 0; $i < 80; $i++) {
            $c = imagecolorallocate($img, mt_rand(150, 230), mt_rand(150, 230), mt_rand(150, 230));
            imagesetpixel($img, mt_rand(0, $w - 1), mt_rand(0, $h - 1), $c);
        }
        // 字符：逐个画在独立小图上再旋转粘贴
        $slot = (int)($w / $length);
        for ($i = 0; $i < $length; $i++) {
            $charImg = imagecreatetruecolor(30, 40);
            imagesavealpha($charImg, true);
            imagealphablending($charImg, false);
            $transparent = imagecolorallocatealpha($charImg, 0, 0, 0, 127);
            imagefill($charImg, 0, 0, $transparent);
            $color = imagecolorallocate($charImg, mt_rand(0, 120), mt_rand(0, 120), mt_rand(0, 120));
            imagestring($charImg, 5, 8, 10, $code[$i], $color);
            $rotated = imagerotate($charImg, mt_rand(-18, 18), $transparent);
            imagealphablending($img, true);
            imagecopy($img, $rotated, $i * $slot + mt_rand(0, 6), mt_rand(4, 10), 0, 0, imagesx($rotated), imagesy($rotated));
            imagedestroy($charImg);
            imagedestroy($rotated);
        }
        ob_start();
        imagepng($img);
        $data = ob_get_clean();
        imagedestroy($img);
        return response($data, 200, array(
            'Content-Type'  => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma'        => 'no-cache',
            'Expires'       => '0',
        ));
    }

    // 校验登录验证码：必填、不区分大小写、一次有效、300 秒过期。
    // 无论成功失败，用过就清空。返回 array(ok, 错误提示或 null)。
    protected function checkCaptcha()
    {
        $code = strtoupper(trim($this->request->post('captcha', '')));
        $stored = Session::get('captcha_code');
        $expires = Session::get('captcha_expires');
        Session::delete('captcha_code');
        Session::delete('captcha_expires');
        if ($code === '' || $stored === null || $stored === '') {
            return array(false, '验证码错误/已过期，请重新输入');
        }
        if ($expires !== null && time() > intval($expires)) {
            return array(false, '验证码错误/已过期，请重新输入');
        }
        if ($code !== strtoupper($stored)) {
            return array(false, '验证码错误/已过期，请重新输入');
        }
        return array(true, null);
    }
}
