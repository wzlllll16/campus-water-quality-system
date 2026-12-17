<?php
namespace app\index\controller;

use app\index\model\Archive as ArchiveModel;

// 档案管理：按年度、点位汇总查询与导出汇总 CSV；
// 没有巡检记录和异常整改资料的明细归档导出。
class Archive extends Base
{
    public function index()
    {
        $this->assign('rows', ArchiveModel::measurementSummary());
        $this->assign('task_rows', ArchiveModel::taskSummary());
        return $this->fetch();
    }

    public function export()
    {
        $rows = ArchiveModel::exportRows();
        $data = array();
        foreach ($rows as $r) {
            $data[] = array($r['year'], $r['point_name'], $r['c'], $r['e']);
        }
        return $this->csvResponse('archives.csv', array('年度', '点位', '监测记录数', '超标次数'), $data);
    }
}
