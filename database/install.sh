#!/bin/bash
# 校园水质系统（ThinkPHP 5.1 版）数据库安装脚本
# 用法：bash database/install.sh [mysql_root_password]
# 说明：
#   1. database/schema.sql / seed.sql / views.sql 里写的库名就是 campus_water_tp
#      （与 config/database.php 一致），手动依次导入三份 SQL 也能直接用；
#      ThinkPHP 版与 Flask 版（campus_water）用两个库，互不干扰；数据库结构、视图、
#      触发器、演示数据（含加盐密码哈希）与 Flask 版完全相同。
#   注意：导入时必须用 --default-character-set=utf8mb4，否则中文 ENUM 值和
#   演示数据会被当成 latin1 存成乱码，导致新增任务/异常时报 1265。
#   2. 本脚本只是把三份 SQL 按顺序导入，Windows 下手动导入效果相同。
set -e
PASS="${1:-123456}"
cd "$(dirname "$0")"
for f in schema.sql seed.sql views.sql; do
  echo "导入 $f ..."
  mysql --default-character-set=utf8mb4 -u root -p"$PASS" < "$f"
done
echo "数据库 campus_water_tp 初始化完成：9 张表 + 3 视图 + 1 触发器 + 演示数据"
echo "演示账号：admin/admin123（系统管理员），inspector1/123456（巡检员），reviewer/123456（审核员）"
