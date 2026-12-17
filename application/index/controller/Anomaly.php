<?php
namespace app\index\controller;

use app\index\model\Anomaly as AnomalyModel;
use app\index\model\MonitoringPoint;
use app\index\model\SystemLog;

// 异常排查审批
class Anomaly extends Base
{
    public function index()
    {
        $rows = AnomalyModel::all($this->request->get('status', ''));
        $canReview = in_array($this->role, array('reviewer', 'admin'));
        foreach ($rows as &$r) {
            $r['can_review_now'] = $canReview && $r['status'] === '待审核';
        }
        $this->assign('rows', $rows);
        $this->assign('status_list', array('待审核', '已驳回', '待整改', '待复查', '已归档'));
        return $this->fetch();
    }

    public function add()
    {
        $deny = $this->requireRole(array('admin', 'inspector'));
        if ($deny) {
            return $deny;
        }
        if ($this->request->isPost()) {
            AnomalyModel::add(array(
                'point_id'    => $this->request->post('point_id', ''),
                'title'       => $this->request->post('title', ''),
                'type'        => $this->request->post('type', ''),
                'description' => $this->request->post('description', ''),
                'reporter'    => $this->username,
            ));
            SystemLog::write($this->username, '登记异常', $this->request->post('title', ''));
            return $this->redirect(url('index/Anomaly/index'));
        }
        $this->assign('points', MonitoringPoint::all());
        return $this->fetch('form');
    }

    // 审核：通过 -> 待整改；驳回 -> 已驳回
    public function review($aid)
    {
        $deny = $this->requireRole(array('reviewer', 'admin'));
        if ($deny) {
            return $deny;
        }
        $new = AnomalyModel::review($aid, $this->request->post('action', ''), $this->request->post('comment', ''), $this->username);
        SystemLog::write($this->username, '审核异常', '异常ID ' . $aid . ' -> ' . $new);
        return $this->redirect(url('index/Anomaly/index'));
    }

    // 整改完成 -> 待复查；复查通过 -> 已归档
    public function status($aid)
    {
        $new = $this->request->post('status', '');
        if (!AnomalyModel::changeStatus($aid, $new)) {
            $this->flashMsg('非法状态流转');
            return $this->redirect(url('index/Anomaly/index'));
        }
        SystemLog::write($this->username, '异常状态变更', '异常ID ' . $aid . ' -> ' . $new);
        return $this->redirect(url('index/Anomaly/index'));
    }
}
