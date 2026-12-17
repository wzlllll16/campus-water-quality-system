<?php
namespace app\index\model;

use think\Db;

// 用户模型：账号表 users。业务方法：加盐哈希、校验、建账号、启停用。
// 加盐算法与 Flask 版完全一致（种子数据互通）：
//   salt = bin2hex(openssl_random_pseudo_bytes(16))（16 字节随机盐）
//   hash = hash_pbkdf2('sha256', 密码, hex2bin(salt), 100000)
// 注意 Flask 用的是盐的原始字节（bytes.fromhex），PHP 必须用 hex2bin 还原，
// 否则与原版种子哈希对不上。校验用 hash_equals 做恒定时间比较。
// PHP 5.6 兼容：用 openssl_random_pseudo_bytes，不用 random_bytes（PHP 7+）。
class User
{
    const ROLE_NAMES = array(
        'admin'     => '系统管理员',
        'inspector' => '巡检员',
        'reviewer'  => '审核员',
    );

    // 生成新盐并哈希，返回 array(salt, hash)。新建账号、改密码时调用。
    public static function hashPassword($password)
    {
        $saltBin = openssl_random_pseudo_bytes(16);
        $salt = bin2hex($saltBin);
        $hash = hash_pbkdf2('sha256', $password, $saltBin, 100000);
        return array($salt, $hash);
    }

    // 用存储的盐重算哈希并比较。盐缺失/格式错误返回 false。
    public static function verifyPassword($password, $salt, $storedHash)
    {
        if (empty($salt) || empty($storedHash)) {
            return false;
        }
        $saltBin = hex2bin($salt);
        if ($saltBin === false) {
            return false;
        }
        $hash = hash_pbkdf2('sha256', $password, $saltBin, 100000);
        return hash_equals($storedHash, $hash);
    }

    public static function findByUsername($username)
    {
        return Db::name('users')->where('username', $username)->find();
    }

    public static function findById($id)
    {
        return Db::name('users')->where('id', $id)->find();
    }

    public static function all()
    {
        return Db::name('users')->order('id')->select();
    }

    // 管理员创建账号：重新生成新盐。用户名重复时返回 false。
    public static function createUser($username, $password, $realName, $role)
    {
        if (self::findByUsername($username)) {
            return false;
        }
        list($salt, $hash) = self::hashPassword($password);
        Db::name('users')->insert(array(
            'username'      => $username,
            'salt'          => $salt,
            'password_hash' => $hash,
            'real_name'     => $realName,
            'role'          => $role,
            'status'        => 'active',
            'created_at'    => now_str(),
        ));
        return true;
    }

    // 改密码：重新生成新盐，旧盐旧哈希作废。
    public static function changePassword($id, $newPassword)
    {
        list($salt, $hash) = self::hashPassword($newPassword);
        Db::name('users')->where('id', $id)->update(array(
            'salt'          => $salt,
            'password_hash' => $hash,
        ));
    }

    // 启用/停用切换，返回新状态
    public static function toggleStatus($id)
    {
        $u = self::findById($id);
        $new = ($u['status'] === 'active') ? 'disabled' : 'active';
        Db::name('users')->where('id', $id)->update(array('status' => $new));
        return $new;
    }
}
