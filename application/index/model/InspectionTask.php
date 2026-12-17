<?php
namespace app\index\model;

use think\Db;

// 巡检任务模型：inspection_tasks
class InspectionTask
{
    // 逾期按计划日期自动判定：未完成且计划日期已过 -> 已逾期（与 Flask 版一致）
    public static function displayStatus($task)
    {
        if ($task['status'] !== '已完成' && $task['planned_date'] < date('Y-m-d')) {
            return '已逾期';
        }
        return $task['status'];
    }

    public static function allWithPoint()
    {
        $rows = Db::name('inspection_tasks')->alias('t')
            ->join('monitoring_points p', 'p.id=t.point_id')
            ->field('t.*, p.name as point_name')
            ->order('t.planned_date')->select();
        foreach ($rows as &$t) {
            $t['display_status'] = self::displayStatus($t);
        }
        return $rows;
    }

    public static function findById($id)
    {
        return Db::name('inspection_tasks')->where('id', $id)->find();
    }

    public static function add($data)
    {
        $data['status'] = '待巡检';
        $data['result'] = '';
        $data['inspect_time'] = null;
        $data['remark'] = '';
        $data['created_at'] = now_str();
        Db::name('inspection_tasks')->insert($data);
    }

    // 领取任务：待巡检 -> 巡检中
    public static function start($id)
    {
        Db::name('inspection_tasks')->where('id', $id)->update(array('status' => '巡检中'));
    }

    // 登记巡检结果：状态 -> 已完成，写巡检结果与巡检时间
    public static function finish($id, $result, $inspectTime)
    {
        Db::name('inspection_tasks')->where('id', $id)->update(array(
            'status'       => '已完成',
            'result'       => $result,
            'inspect_time' => $inspectTime ? $inspectTime : now_str(),
        ));
    }
}
