<?php
namespace app\index\model;

use think\Db;

// 异常记录模型：anomalies
// 状态流转：待审核 ->（通过）待整改 -> 待复查 -> 已归档；（驳回）已驳回
class Anomaly
{
    public static function all($status = '')
    {
        $query = Db::name('anomalies')->alias('a')
            ->join('monitoring_points p', 'p.id=a.point_id')
            ->field('a.*, p.name as point_name');
        if ($status !== '') {
            $query->where('a.status', $status);
        }
        return $query->order('a.id desc')->select();
    }

    public static function add($data)
    {
        $data['status'] = '待审核';
        $data['reviewer'] = '';
        $data['review_comment'] = '';
        $data['created_at'] = now_str();
        $data['updated_at'] = now_str();
        Db::name('anomalies')->insert($data);
    }

    // 审核：通过 -> 待整改；驳回 -> 已驳回（留审核意见）
    public static function review($id, $action, $comment, $reviewer)
    {
        $new = ($action === 'approve') ? '待整改' : '已驳回';
        Db::name('anomalies')->where('id', $id)->update(array(
            'status'         => $new,
            'reviewer'       => $reviewer,
            'review_comment' => $comment,
            'updated_at'     => now_str(),
        ));
        return $new;
    }

    // 整改完成 -> 待复查；复查通过 -> 已归档（其余状态非法，拒绝）
    public static function changeStatus($id, $new)
    {
        if (!in_array($new, array('待复查', '已归档'))) {
            return false;
        }
        Db::name('anomalies')->where('id', $id)->update(array(
            'status'     => $new,
            'updated_at' => now_str(),
        ));
        return true;
    }

    public static function countByStatus()
    {
        return Db::name('anomalies')->field('status, COUNT(*) as c')->group('status')->select();
    }
}
