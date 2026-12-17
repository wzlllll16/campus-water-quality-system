<?php
namespace app\index\controller;

use app\index\model\User as UserModel;
use app\index\model\SystemLog;

// 账号管理：仅系统管理员可见。无注册入口，账号由管理员创建。
class User extends Base
{
    public function index()
    {
        $deny = $this->requireRole(array('admin'));
        if ($deny) {
            return $deny;
        }
        $users = UserModel::all();
        foreach ($users as &$u) {
            $u['role_name'] = isset(UserModel::ROLE_NAMES[$u['role']]) ? UserModel::ROLE_NAMES[$u['role']] : $u['role'];
        }
        $this->assign('users', $users);
        return $this->fetch();
    }

    public function add()
    {
        $deny = $this->requireRole(array('admin'));
        if ($deny) {
            return $deny;
        }
        if ($this->request->isPost()) {
            $ok = UserModel::createUser(
                $this->request->post('username', ''),
                $this->request->post('password', ''),
                $this->request->post('real_name', ''),
                $this->request->post('role', 'inspector')
            );
            if (!$ok) {
                $this->flashMsg('用户名已存在');
                return $this->fetch('add');
            }
            SystemLog::write($this->username, '创建账号', $this->request->post('username', ''));
            return $this->redirect(url('index/User/index'));
        }
        return $this->fetch('add');
    }

    public function toggle($uid)
    {
        $deny = $this->requireRole(array('admin'));
        if ($deny) {
            return $deny;
        }
        $u = UserModel::findById($uid);
        $new = UserModel::toggleStatus($uid);
        SystemLog::write($this->username, '启用/停用账号', $u['username'] . ' -> ' . $new);
        return $this->redirect(url('index/User/index'));
    }
}
