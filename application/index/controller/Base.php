<?php
namespace app\index\controller;

use think\Controller;
use think\Db;
use think\facade\Session;

// 业务控制器基类：登录校验走 Auth 中间件；这里只做模板公共变量与工具方法。
// 注意：全部按 PHP 5.6 兼容语法编写。
class Base extends Controller
{
    protected $middleware = array('app\http\middleware\Auth');

    protected $userId;
    protected $username;
    protected $role;
    protected $realName;

    protected function initialize()
    {
        $this->userId   = Session::get('user_id');
        $this->username = Session::get('username');
        $this->role     = Session::get('role');
        $this->realName = Session::get('real_name');

        $roleNames = array(
            'admin'     => '系统管理员',
            'inspector' => '巡检员',
            'reviewer'  => '审核员',
        );
        $this->assign('current_user', $this->username);
        $this->assign('current_role', $this->role);
        $this->assign('role_name', isset($roleNames[$this->role]) ? $roleNames[$this->role] : '');
        $this->assign('role_names', $roleNames);
        // 角色可见性：只有管理员能看到账号管理和系统日志菜单
        $this->assign('is_admin', $this->role === 'admin');
        $this->assign('can_add_measurement', in_array($this->role, array('admin', 'inspector')));
        $this->assign('can_review', in_array($this->role, array('reviewer', 'admin')));
        // flash 提示（一次有效）
        $flash = Session::get('flash_msg');
        if ($flash) {
            Session::delete('flash_msg');
        }
        $this->assign('flash_msg', $flash);
    }

    // 设置一条一次有效的提示信息，下次渲染页面时显示
    protected function flashMsg($msg)
    {
        Session::set('flash_msg', $msg);
    }

    // 角色权限校验：不满足时提示并跳回工作台（与 Flask 版 role_required 等价）
    protected function requireRole($roles)
    {
        $roleNames = array(
            'admin'     => '系统管理员',
            'inspector' => '巡检员',
            'reviewer'  => '审核员',
        );
        if (!in_array($this->role, $roles)) {
            $need = array();
            foreach ($roles as $r) {
                $need[] = isset($roleNames[$r]) ? $roleNames[$r] : $r;
            }
            $this->flashMsg('权限不足：该操作需要 ' . implode('、', $need));
            return $this->redirect(url('index/Index/dashboard'));
        }
        return null;
    }

    // CSV 文件下载响应（带 BOM，Excel 可直接打开；不是原生 .xlsx）
    protected function csvResponse($filename, $header, $rows)
    {
        $content = build_csv($header, $rows);
        return response($content, 200, array(
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ));
    }
}
