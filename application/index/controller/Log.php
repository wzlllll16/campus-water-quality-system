<?php
namespace app\index\controller;

use app\index\model\SystemLog;

// 系统日志：仅系统管理员可见
class Log extends Base
{
    public function index()
    {
        $deny = $this->requireRole(array('admin'));
        if ($deny) {
            return $deny;
        }
        $this->assign('logs', SystemLog::latest(200));
        return $this->fetch();
    }
}
