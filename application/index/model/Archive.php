<?php
namespace app\index\model;

use think\Db;

// 档案模型：archives。档案页是按年度/点位汇总查询（不是明细归档导出）。
class Archive
{
    // 按年度、点位汇总监测记录数与超标次数
    public static function measurementSummary()
    {
        return Db::query("SELECT YEAR(measure_date) AS year, p.name AS point_name, COUNT(*) AS m_count, SUM(CASE WHEN result='超标' THEN 1 ELSE 0 END) AS exceed_count FROM measurements m JOIN monitoring_points p ON p.id=m.point_id GROUP BY year, point_name ORDER BY year DESC");
    }

    // 巡检任务按年度汇总
    public static function taskSummary()
    {
        return Db::query("SELECT YEAR(planned_date) AS year, COUNT(*) c, SUM(CASE WHEN status='已完成' THEN 1 ELSE 0 END) done FROM inspection_tasks GROUP BY year");
    }

    public static function exportRows()
    {
        return Db::query("SELECT YEAR(measure_date) AS year, p.name AS point_name, COUNT(*) c, SUM(CASE WHEN result='超标' THEN 1 ELSE 0 END) e FROM measurements m JOIN monitoring_points p ON p.id=m.point_id GROUP BY year, point_name");
    }
}
