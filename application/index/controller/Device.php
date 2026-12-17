<?php
namespace app\index\controller;

use app\index\model\Device as DeviceModel;
use app\index\model\MaintenanceLog;
use app\index\model\MonitoringPoint;
use app\index\model\SystemLog;

// 设备运维台账
class Device extends Base
{
    public function index()
    {
        $devices = DeviceModel::all();
        foreach ($devices as &$d) {
            $d['is_due'] = ($d['next_maintenance_date'] <= date('Y-m-d'));
        }
        $this->assign('devices', $devices);
        $this->assign('due', DeviceModel::dueNames());
        $this->assign('due_text', implode('、', DeviceModel::dueNames()));
        $this->assign('today', date('Y-m-d'));
        return $this->fetch();
    }

    public function add()
    {
        $deny = $this->requireRole(array('admin'));
        if ($deny) {
            return $deny;
        }
        if ($this->request->isPost()) {
            DeviceModel::add(array(
                'code'                  => $this->request->post('code', ''),
                'name'                  => $this->request->post('name', ''),
                'type'                  => $this->request->post('type', ''),
                'point_id'              => $this->request->post('point_id', '') === '' ? null : $this->request->post('point_id', ''),
                'install_date'          => $this->request->post('install_date', ''),
                'next_maintenance_date' => $this->request->post('next_maintenance_date', ''),
                'status'                => $this->request->post('status', '正常'),
            ));
            SystemLog::write($this->username, '登记设备', $this->request->post('name', ''));
            return $this->redirect(url('index/Device/index'));
        }
        $this->assign('points', MonitoringPoint::all());
        $this->assign('today', date('Y-m-d'));
        return $this->fetch('form');
    }

    // 维保记录：写日志，可同步更新下次维保日期与设备状态
    public function maintain($did)
    {
        if ($this->request->isPost()) {
            MaintenanceLog::add($did, array(
                'type'                  => $this->request->post('type', ''),
                'content'               => $this->request->post('content', ''),
                'maintainer'            => $this->username,
                'maintain_date'         => $this->request->post('maintain_date', ''),
                'next_maintenance_date' => $this->request->post('next_maintenance_date', ''),
                'device_status'         => $this->request->post('device_status', '正常'),
            ));
            $d = DeviceModel::findById($did);
            SystemLog::write($this->username, '设备维保', '设备 ' . $d['name']);
            return $this->redirect(url('index/Device/index'));
        }
        $this->assign('device', DeviceModel::findById($did));
        $this->assign('logs', MaintenanceLog::byDevice($did));
        $this->assign('today', date('Y-m-d'));
        return $this->fetch('maintain');
    }
}
