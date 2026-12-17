<?php
namespace app\index\model;

use think\Db;

// 监测点位模型：monitoring_points
class MonitoringPoint
{
    public static function all($q = '', $type = '')
    {
        $query = Db::name('monitoring_points');
        if ($q !== '') {
            $query->where('name|code|location', 'like', '%' . $q . '%');
        }
        if ($type !== '') {
            $query->where('type', $type);
        }
        return $query->order('id')->select();
    }

    public static function enabled()
    {
        return Db::name('monitoring_points')->where('status', '启用')->order('id')->select();
    }

    public static function findById($id)
    {
        return Db::name('monitoring_points')->where('id', $id)->find();
    }

    public static function add($data)
    {
        $data['status'] = '启用';
        $data['archived'] = 0;
        $data['created_at'] = now_str();
        Db::name('monitoring_points')->insert($data);
    }

    public static function edit($id, $data)
    {
        Db::name('monitoring_points')->where('id', $id)->update($data);
    }

    // 归档：archived=1 且状态改为停用（与 Flask 版一致）
    public static function archive($id)
    {
        Db::name('monitoring_points')->where('id', $id)->update(array('archived' => 1, 'status' => '停用'));
    }

    public static function remove($id)
    {
        Db::name('monitoring_points')->where('id', $id)->delete();
    }
}
