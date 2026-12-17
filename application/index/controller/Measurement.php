<?php
namespace app\index\controller;

use app\index\model\Measurement as MeasurementModel;
use app\index\model\MonitoringPoint;
use app\index\model\SystemLog;

// 监测数据登记与查询
class Measurement extends Base
{
    public function index()
    {
        $rows = MeasurementModel::listFiltered(
            $this->request->get('point_id', ''),
            $this->request->get('start', ''),
            $this->request->get('end', ''),
            $this->request->get('result', '')
        );
        $this->assign('rows', $rows);
        $this->assign('points', MonitoringPoint::enabled());
        $this->assign('args', array(
            'point_id' => $this->request->get('point_id', ''),
            'start'    => $this->request->get('start', ''),
            'end'      => $this->request->get('end', ''),
            'result'   => $this->request->get('result', ''),
        ));
        return $this->fetch();
    }

    public function add()
    {
        $deny = $this->requireRole(array('admin', 'inspector'));
        if ($deny) {
            return $deny;
        }
        if ($this->request->isPost()) {
            $result = MeasurementModel::add(array(
                'point_id'         => $this->request->post('point_id', ''),
                'measure_date'     => $this->request->post('measure_date', ''),
                'temperature'      => $this->request->post('temperature', '') === '' ? null : $this->request->post('temperature', ''),
                'ph'               => $this->request->post('ph', ''),
                'dissolved_oxygen' => $this->request->post('dissolved_oxygen', ''),
                'turbidity'        => $this->request->post('turbidity', ''),
                'ammonia'          => $this->request->post('ammonia', ''),
                'recorder'         => $this->username,
                'remark'           => $this->request->post('remark', ''),
            ));
            SystemLog::write($this->username, '登记监测数据', '判定结果：' . $result);
            $this->flashMsg('登记成功，判定结果：' . $result);
            return $this->redirect(url('index/Measurement/index'));
        }
        $this->assign('points', MonitoringPoint::enabled());
        $this->assign('today', date('Y-m-d'));
        return $this->fetch('form');
    }

    // 超标一键转异常
    public function toAnomaly($mid)
    {
        $deny = $this->requireRole(array('admin', 'inspector'));
        if ($deny) {
            return $deny;
        }
        MeasurementModel::toAnomaly($mid, $this->username);
        SystemLog::write($this->username, '超标转异常', '监测ID ' . $mid);
        return $this->redirect(url('index/Anomaly/index'));
    }

    public function export()
    {
        $rows = MeasurementModel::allOrdered();
        $data = array();
        foreach ($rows as $r) {
            $data[] = array($r['measure_date'], $r['point_name'], $r['temperature'], $r['ph'], $r['dissolved_oxygen'], $r['turbidity'], $r['ammonia'], $r['result'], $r['recorder']);
        }
        return $this->csvResponse('measurements.csv', array('日期', '点位', '水温', 'pH', '溶解氧', '浑浊度', '氨氮', '结果', '登记人'), $data);
    }
}
