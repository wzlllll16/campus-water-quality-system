<?php
namespace app\index\model;

use think\Db;
use think\facade\Config;

// 设备台账模型：devices
class Device
{
    public static function all()
    {
        return Db::name('devices')->alias('d')
            ->join('monitoring_points p', 'p.id=d.point_id', 'LEFT')
            ->field('d.*, p.name as point_name')
            ->order('d.id')->select();
    }

    public static function findById($id)
    {
        return Db::name('devices')->where('id', $id)->find();
    }

    public static function add($data)
    {
        $data['created_at'] = now_str();
        Db::name('devices')->insert($data);
    }

    // 7 天内到期的设备（不含已报废），用于工作台与设备页提示
    public static function dueSoon($today = null)
    {
        if ($today === null) {
            $today = date('Y-m-d');
        }
        $warnDays = intval(Config::get('maintain_warn_days'));
        $limit = date('Y-m-d', strtotime($today . ' +' . $warnDays . ' days'));
        return Db::name('devices')
            ->where('next_maintenance_date', '<=', $limit)
            ->where('status', '<>', '报废')
            ->select();
    }

    public static function dueNames($today = null)
    {
        $rows = self::dueSoon($today);
        $names = array();
        foreach ($rows as $r) {
            $names[] = $r['name'];
        }
        return $names;
    }
}
