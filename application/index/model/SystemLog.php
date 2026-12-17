<?php
namespace app\index\model;

use think\Db;

// 系统日志模型：system_logs
class SystemLog
{
    // 写一条操作日志（登录、登记、派发、审核、改密码等）
    public static function write($username, $action, $detail = '')
    {
        Db::name('system_logs')->insert(array(
            'username'   => $username,
            'action'     => $action,
            'detail'     => $detail,
            'created_at' => now_str(),
        ));
    }

    public static function latest($limit = 200)
    {
        return Db::name('system_logs')->order('id desc')->limit($limit)->select();
    }
}
