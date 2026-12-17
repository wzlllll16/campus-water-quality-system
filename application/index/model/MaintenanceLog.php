<?php
namespace app\index\model;

use think\Db;

// 维保日志模型：maintenance_logs
class MaintenanceLog
{
    public static function byDevice($deviceId)
    {
        return Db::name('maintenance_logs')
            ->where('device_id', $deviceId)
            ->order('maintain_date desc')->select();
    }

    // 写一条维保记录；如给了下次维保日期，同步更新设备的下次维保日期与状态
    public static function add($deviceId, $data)
    {
        $data['device_id'] = $deviceId;
        $data['created_at'] = now_str();
        Db::name('maintenance_logs')->insert($data);
        if (!empty($data['next_maintenance_date'])) {
            Db::name('devices')->where('id', $deviceId)->update(array(
                'next_maintenance_date' => $data['next_maintenance_date'],
                'status'                => isset($data['device_status']) ? $data['device_status'] : '正常',
            ));
        }
    }

    // 故障/维修次数（统计页用）
    public static function faultCount()
    {
        $row = Db::name('maintenance_logs')
            ->where('type', 'in', array('维修', '故障处理'))
            ->field('COUNT(*) as c')->find();
        return intval($row['c']);
    }
}
