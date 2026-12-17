<?php
namespace app\index\controller;

use think\Db;
use app\index\model\Anomaly;
use app\index\model\MaintenanceLog;

// 统计分析：按点位统计；没有按时间统计、没有异常处理时长。
// 导出是 CSV（Excel 可打开），不是原生 .xlsx。
class Stats extends Base
{
    public function index()
    {
        $pointStats = Db::query('SELECT * FROM v_point_stats');
        $totalM = intval(Db::name('measurements')->count());
        $exceed = intval(Db::name('measurements')->where('result', '超标')->count());
        $tasksTotal = intval(Db::name('inspection_tasks')->count());
        $tasksDone = intval(Db::name('inspection_tasks')->where('status', '已完成')->count());
        $this->assign('point_stats', $pointStats);
        $this->assign('total_m', $totalM);
        $this->assign('exceed', $exceed);
        $this->assign('exceed_rate', $totalM ? round($exceed / $totalM * 100, 1) : 0);
        $this->assign('tasks_total', $tasksTotal);
        $this->assign('tasks_done', $tasksDone);
        $this->assign('task_rate', $tasksTotal ? round($tasksDone / $tasksTotal * 100, 1) : 0);
        $this->assign('faults', MaintenanceLog::faultCount());
        $this->assign('anoms', Anomaly::countByStatus());
        return $this->fetch();
    }

    public function export()
    {
        $rows = Db::query('SELECT * FROM v_point_stats');
        $data = array();
        foreach ($rows as $r) {
            $data[] = array($r['point_name'], $r['total'], $r['avg_ph'], $r['avg_do'], $r['avg_turbidity'], $r['avg_ammonia'], $r['exceed_count']);
        }
        return $this->csvResponse('stats.csv', array('点位', '监测总数', 'pH均值', '溶解氧均值', '浑浊度均值', '氨氮均值', '超标次数'), $data);
    }
}
