<?php
namespace app\index\model;

use think\Db;
use think\facade\Config;

// 监测数据模型：measurements。阈值判定放模型里，不在控制器里散落。
class Measurement
{
    // 阈值：pH 6.5-8.5、溶解氧>=5、浑浊度<=10、氨氮<=0.5，任一项不满足即超标
    public static function checkThreshold($ph, $do, $turbidity, $ammonia)
    {
        if (!is_numeric($ph) || !is_numeric($do) || !is_numeric($turbidity) || !is_numeric($ammonia)) {
            return '超标';
        }
        $ph = floatval($ph);
        $do = floatval($do);
        $turbidity = floatval($turbidity);
        $ammonia = floatval($ammonia);
        if ($ph < floatval(Config::get('threshold_ph_min')) || $ph > floatval(Config::get('threshold_ph_max'))) {
            return '超标';
        }
        if ($do < floatval(Config::get('threshold_do_min'))) {
            return '超标';
        }
        if ($turbidity > floatval(Config::get('threshold_turbidity_max'))) {
            return '超标';
        }
        if ($ammonia > floatval(Config::get('threshold_ammonia_max'))) {
            return '超标';
        }
        return '正常';
    }

    // 筛选只有三项：点位、日期范围、判定结果（正常/超标）。没有按单一指标筛选。
    public static function listFiltered($pointId, $start, $end, $result)
    {
        $query = Db::name('measurements')->alias('m')
            ->join('monitoring_points p', 'p.id=m.point_id')
            ->field('m.*, p.name as point_name');
        if ($pointId !== '') {
            $query->where('m.point_id', $pointId);
        }
        if ($start !== '') {
            $query->where('m.measure_date', '>=', $start);
        }
        if ($end !== '') {
            $query->where('m.measure_date', '<=', $end);
        }
        if ($result !== '') {
            $query->where('m.result', $result);
        }
        return $query->order('m.measure_date desc, m.id desc')->select();
    }

    public static function allOrdered()
    {
        return Db::name('measurements')->alias('m')
            ->join('monitoring_points p', 'p.id=m.point_id')
            ->field('m.*, p.name as point_name')
            ->order('m.measure_date desc')->select();
    }

    public static function findById($id)
    {
        return Db::name('measurements')->alias('m')
            ->join('monitoring_points p', 'p.id=m.point_id')
            ->field('m.*, p.name as point_name')
            ->where('m.id', $id)->find();
    }

    // 登记一条监测数据，返回判定结果。超标时触发器 trg_measurement_exceed 会写日志提醒。
    public static function add($data)
    {
        $result = self::checkThreshold($data['ph'], $data['dissolved_oxygen'], $data['turbidity'], $data['ammonia']);
        $data['result'] = $result;
        $data['created_at'] = now_str();
        Db::name('measurements')->insert($data);
        return $result;
    }

    // 超标一键转异常：生成一条待审核的异常记录（与 Flask 版一致）
    public static function toAnomaly($id, $reporter)
    {
        $m = self::findById($id);
        if (!$m) {
            return false;
        }
        Db::name('anomalies')->insert(array(
            'point_id'       => $m['point_id'],
            'title'          => $m['point_name'] . '水质超标（' . $m['measure_date'] . '）',
            'type'           => '水质超标',
            'description'    => 'pH ' . $m['ph'] . '，溶解氧 ' . $m['dissolved_oxygen'] . 'mg/L，浑浊度 ' . $m['turbidity'] . 'NTU，氨氮 ' . $m['ammonia'] . 'mg/L',
            'status'         => '待审核',
            'reporter'       => $reporter,
            'reviewer'       => '',
            'review_comment' => '',
            'created_at'     => now_str(),
            'updated_at'     => now_str(),
        ));
        return true;
    }
}
