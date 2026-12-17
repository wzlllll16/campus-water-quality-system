<?php
namespace app\index\controller;

use app\index\model\MonitoringPoint;
use app\index\model\SystemLog;

// 监测点位台账
class Point extends Base
{
    public function index()
    {
        $q = $this->request->get('q', '');
        $type = $this->request->get('type', '');
        $this->assign('points', MonitoringPoint::all($q, $type));
        $this->assign('q', $q);
        return $this->fetch();
    }

    public function add()
    {
        $deny = $this->requireRole(array('admin'));
        if ($deny) {
            return $deny;
        }
        if ($this->request->isPost()) {
            MonitoringPoint::add(array(
                'code'     => $this->request->post('code', ''),
                'name'     => $this->request->post('name', ''),
                'type'     => $this->request->post('type', ''),
                'location' => $this->request->post('location', ''),
                'manager'  => $this->request->post('manager', ''),
            ));
            SystemLog::write($this->username, '新增点位', $this->request->post('name', ''));
            return $this->redirect(url('index/Point/index'));
        }
        $this->assign('point', null);
        return $this->fetch('form');
    }

    public function edit($pid)
    {
        $deny = $this->requireRole(array('admin'));
        if ($deny) {
            return $deny;
        }
        if ($this->request->isPost()) {
            MonitoringPoint::edit($pid, array(
                'code'     => $this->request->post('code', ''),
                'name'     => $this->request->post('name', ''),
                'type'     => $this->request->post('type', ''),
                'location' => $this->request->post('location', ''),
                'manager'  => $this->request->post('manager', ''),
                'status'   => $this->request->post('status', '启用'),
            ));
            SystemLog::write($this->username, '修改点位', $this->request->post('name', ''));
            return $this->redirect(url('index/Point/index'));
        }
        $this->assign('point', MonitoringPoint::findById($pid));
        return $this->fetch('form');
    }

    public function archive($pid)
    {
        $deny = $this->requireRole(array('admin'));
        if ($deny) {
            return $deny;
        }
        MonitoringPoint::archive($pid);
        SystemLog::write($this->username, '归档点位', '点位ID ' . $pid);
        return $this->redirect(url('index/Point/index'));
    }

    public function delete($pid)
    {
        $deny = $this->requireRole(array('admin'));
        if ($deny) {
            return $deny;
        }
        MonitoringPoint::remove($pid);
        SystemLog::write($this->username, '删除点位', '点位ID ' . $pid);
        return $this->redirect(url('index/Point/index'));
    }
}
