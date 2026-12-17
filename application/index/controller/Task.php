<?php
namespace app\index\controller;

use app\index\model\InspectionTask;
use app\index\model\MonitoringPoint;
use app\index\model\SystemLog;

// 巡检任务管理
class Task extends Base
{
    public function index()
    {
        $tasks = InspectionTask::allWithPoint();
        foreach ($tasks as &$t) {
            $t['can_finish'] = in_array($t['status'], array('待巡检', '巡检中'));
        }
        $this->assign('tasks', $tasks);
        return $this->fetch();
    }

    public function add()
    {
        $deny = $this->requireRole(array('admin'));
        if ($deny) {
            return $deny;
        }
        if ($this->request->isPost()) {
            InspectionTask::add(array(
                'point_id'     => $this->request->post('point_id', ''),
                'title'        => $this->request->post('title', ''),
                'cycle'        => $this->request->post('cycle', ''),
                'assignee'     => $this->request->post('assignee', ''),
                'planned_date' => $this->request->post('planned_date', ''),
            ));
            SystemLog::write($this->username, '派发巡检任务', $this->request->post('title', ''));
            return $this->redirect(url('index/Task/index'));
        }
        $this->assign('points', MonitoringPoint::enabled());
        return $this->fetch('form');
    }

    // 领取任务：待巡检 -> 巡检中
    public function start($tid)
    {
        InspectionTask::start($tid);
        SystemLog::write($this->username, '领取巡检任务', '任务ID ' . $tid);
        return $this->redirect(url('index/Task/index'));
    }

    // 登记巡检结果：状态 -> 已完成
    public function finish($tid)
    {
        if ($this->request->isPost()) {
            InspectionTask::finish($tid, $this->request->post('result', ''), $this->request->post('inspect_time', ''));
            SystemLog::write($this->username, '完成巡检任务', '任务ID ' . $tid);
            return $this->redirect(url('index/Task/index'));
        }
        $this->assign('task', InspectionTask::findById($tid));
        return $this->fetch('finish');
    }
}
