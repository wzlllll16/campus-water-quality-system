# 校园水质生态监测与巡检管护管理系统（ThinkPHP 5.1 版）

2024 网络工程专业 WEB 网络编程期末项目 · wd小组

> **GitHub 版说明**：本仓库不含 `vendor/` 和 `thinkphp/` 框架目录。克隆后先在项目根目录运行
> `composer install`（PHP 5.6–7.4），再按下方步骤导入 `campus_water_tp` 数据库、把
> `config/database.php` 里的数据库密码（默认 `123456` 是占位，不是真实密码）改成自己的，
> 网站根目录指到 `public/`。

> 本项目是 Flask 版（`campus-water-quality-local/`，Python + Flask 3.1.2）的 ThinkPHP 重写版，
> 功能与 Flask 版一一对应，数据库结构、视图、触发器、演示数据（含加盐密码哈希）与 Flask 版
> 完全相同，两个版本表结构相同、库名分开（Flask 版 campus_water / 本版 campus_water_tp）。Flask 原版未动，不要覆盖它。

## 技术栈

- 后端：**ThinkPHP 5.1.41 LTS**（`topthink/framework 5.1.*`，Composer 安装，见 `composer.json` / `composer.lock`）
- 语言：**PHP >= 5.6**（代码全部按 PHP 5.6 兼容语法编写：不用 `??`、标量类型声明、返回类型、匿名类；`random_bytes` 不用，用 `openssl_random_pseudo_bytes`）
- 数据库：**MySQL 5.5 / 8**（兼容说明见下），库名默认 `campus_water_tp`（与 Flask 版的 `campus_water` 分开，见 `config/database.php`）
- 架构：**MVC**——`application/index/controller/`（控制器）、`application/index/model/`（模型，业务方法放模型里）、`application/index/view/`（ThinkPHP 模板）
- 前端：ThinkPHP 模板（`{volist}` / `{if}` / `{$var}`），样式复用 Flask 版 `public/static/style.css`

> 注意：ThinkPHP 5.1 不支持 PHP 8.x（框架内部类在 PHP 8.1+ 下会报 ArrayAccess 返回类型错误），
> 请用 PHP 5.6–7.4 运行。本机测试用 PHP 7.4.33。PHP 5.3 跑不了 ThinkPHP 5.1（需要 PHP >= 5.6），
> phpStudy 里请切换到 PHP 5.6 及以上版本。

## MVC 目录结构

```
application/
  config.php                 # 应用配置：验证码位数/有效期、监测阈值、维保提醒天数
  common.php                 # 公共函数：now_str()、build_csv()
  http/middleware/Auth.php   # 登录校验中间件（未登录重定向到登录页）
  index/
    controller/              # 控制器：Index（登录/工作台/验证码）、User、Point、
                             # Measurement、Task、Anomaly、Device、Stats、Archive、Log
    model/                   # 模型：User、MonitoringPoint、Measurement、InspectionTask、
                             # Anomaly、Device、MaintenanceLog、Archive、SystemLog
    view/                    # 模板：base.html + index/、point/、measurement/、task/、
                             # anomaly/、device/、stats/、archive/、user/、log/（共 21 个页面）
config/
  database.php               # 数据库配置（只改这里的 database / password）
  app.php / session.php / template.php ...  # 框架默认配置
route/route.php              # 路由：URL 与 Flask 版一一对应（/login、/points、/tasks 等）
public/
  index.php                  # 唯一入口
  static/style.css           # 样式（复用 Flask 版）
  .htaccess                  # Apache 重写（去掉 index.php）
database/
  schema.sql                 # 建库、9 张表（原样复用 Flask 版，MySQL 5.5 已兼容）
  seed.sql                   # 演示数据（原样复用 Flask 版，含加盐密码哈希）
  views.sql                  # 3 个视图 + 1 个触发器（原样复用 Flask 版）
  install.sh                 # 安装脚本：按顺序导入上面三个 SQL（库名 campus_water_tp）
thinkphp/ vendor/            # ThinkPHP 5.1.41 框架（Composer 安装，不要手改）
```

## MySQL 5.5 兼容

与 Flask 版相同：MySQL 5.5 不支持 `DATETIME DEFAULT CURRENT_TIMESTAMP`（5.6.5 才支持），
所以时间列用 `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`；`anomalies.updated_at` 单独用
`DATETIME DEFAULT '2000-01-01 00:00:00'`，程序和演示数据都会显式写入 `updated_at`，不依赖数据库默认值。

## Windows 运行步骤（phpStudy）

1. **切换 PHP 版本**：phpStudy 里把 PHP 切换到 **5.6 及以上、7.4 及以下**版本（ThinkPHP 5.1 不支持 PHP 8.x，PHP 5.3 也不行），启动 Apache + MySQL 5.5，记住 root 密码。
2. **安装 Composer**（如已安装可跳过）：从 https://getcomposer.org/ 下载安装。
3. 把本文件夹放到电脑上，例如 `D:\campus-water-quality-thinkphp`，在该目录运行：
   ```bat
   composer install
   ```
   （GitHub 版不含 `vendor/` 与 `thinkphp/`，克隆后必须先运行这一步。）
4. **导入数据库**：在 MySQL 里执行 `database/install.sh`，或手动依次导入
   `database/schema.sql` → `database/seed.sql` → `database/views.sql`
   （三份 SQL 里写的库名就是 `campus_water_tp`，与 `config/database.php` 一致，
   手动导入不用改任何库名；与 Flask 版的 `campus_water` 是两个独立的库）。
   Windows 下可用 phpStudy 的 MySQL 命令行或 Navicat 导入。
5. **改数据库密码**：打开 `config/database.php`，把 `password` 改成你自己的 MySQL root 密码（默认是 `123456` 占位）。
6. **设置网站根目录**：phpStudy 里把网站根目录指到本项目的 `public/` 目录
   （或用 Apache 虚拟主机指向 `public/`），访问首页；也可以在项目根目录用 PHP 内置服务器：
   ```bat
   php -S 127.0.0.1:8000 -t public public/router.php
   ```
   然后打开 http://127.0.0.1:8000 （登录页）。
7. 停止：关闭内置服务器窗口（`Ctrl+C`）或在 phpStudy 里停止 Apache。

## 测试账号（初始化时自动写入，与 Flask 版一致）

| 用户名 | 密码 | 角色 |
|---|---|---|
| admin | admin123 | 系统管理员 |
| inspector1 | 123456 | 巡检员 |
| inspector2 | 123456 | 巡检员 |
| reviewer | 123456 | 审核员 |
| admin2 | 123456 | 系统管理员 |

不开放自主注册，账号由管理员在“账号管理”里创建，可启用/停用。

## 预置演示数据

6 个监测点位、10 条监测记录（正常与超标混合）、6 个巡检任务、5 条不同状态的异常记录、6 台设备、4 条维保日志、2 份档案。

## 功能说明（9 项，与 Flask 版一一对应，按实际实现写）

1. **账号权限**：三角色菜单与操作按角色控制，登录、改密码、启用/停用；只有管理员能看到账号管理和系统日志菜单，其余 8 项菜单所有角色可见，关键操作由后端权限校验（Auth 中间件 + 控制器 `requireRole`）。
2. **点位台账**：编号、类型（湖泊/景观水池/绿化带）、位置、负责人、启用状态，增删改查、归档。
3. **监测数据**：水温、pH、溶解氧、浑浊度、氨氮；阈值 pH 6.5–8.5、溶解氧 ≥5 mg/L、浑浊度 ≤10 NTU、氨氮 ≤0.5 mg/L，自动判定正常/超标并标红；按点位/日期范围/结果筛选；超标可一键转异常。
4. **巡检任务**：管理员派发，巡检员领取、登记结果与时间；状态 待巡检 → 巡检中 → 已完成，未完成且过了计划日期自动显示“已逾期”。
5. **异常审批**：待审核 →（通过）待整改 → 待复查 → 已归档；（驳回）已驳回，退回补充。
6. **设备运维**：设备登记、故障/维修/维保日志，7 天内到期的维保在工作台和设备页提示。
7. **统计分析**：按点位统计各指标均值、超标次数与超标率，巡检完成率、设备故障次数；导出 CSV（带 BOM，Excel 可直接打开，不是原生 .xlsx）。没有按时间统计、没有异常处理时长。
8. **档案管理**：按年度/点位汇总监测与巡检档案，查询与导出汇总 CSV。没有巡检记录和异常整改资料的明细归档导出。
9. **系统日志**：记录登录、数据登记、任务变更、审批、数据修改等操作（管理员可见）。

## 加盐密码设计

与 Flask 版完全一致，函数在 `application/index/model/User.php`：

- `User::hashPassword($password)`：`$salt = bin2hex(openssl_random_pseudo_bytes(16))`（16 字节随机盐，存为 32 位 hex），`$hash = hash_pbkdf2('sha256', $password, hex2bin($salt), 100000)`（64 位 hex）。
- `User::verifyPassword($password, $salt, $storedHash)`：用存储的盐按同样算法重算一次哈希，再用 `hash_equals` 比较；盐缺失或格式错误返回 `false`。
- **关键**：Flask 用的是盐的原始字节（`bytes.fromhex`），PHP 必须用 `hex2bin` 还原，否则与原版种子哈希对不上。已验证：`hash_pbkdf2('sha256', 'admin123', hex2bin('567262a6f5ca19751d43c5557122a99a'), 100000)` 与 `seed.sql` 里 admin 的哈希完全一致，两个版本可共用数据库。
- `users` 表：`salt CHAR(32) NOT NULL`，`password_hash VARCHAR(128) NOT NULL`。
- 同一密码哈希不同：inspector1、inspector2、reviewer、admin2 密码都是 123456，但盐各不相同，哈希也各不相同；新建/改密码时重新生成新盐。

## 验证码设计

登录页（仅登录页），`GET /captcha.png`，控制器 `application/index/controller/Index.php::captcha()`：

- **生成**：5 位字符，字符集去掉易混淆的 0/O/1/I/l，只用 `23456789ABCDEFGHJKLMNPQRSTUVWXYZ`。
- **图片**：GD 画 150×50 PNG，白底，每字符随机颜色/位置/轻微旋转（±18°），加 4 条干扰线和 80 个噪点；返回 `image/png` 并加 `no-cache` 头。不依赖系统字体文件。
- **存储**：验证码明文存在 ThinkPHP session（`captcha_code`），过期时间 `captcha_expires` = 当前时间 + 300 秒，只存在服务端，不写数据库。
- **校验**：登录先校验验证码再校验用户名密码；验证码必填、不区分大小写；**一次有效**——无论成功失败，用过就清空 session 里的验证码；超过 300 秒算过期，提示“验证码错误/已过期，请重新输入”并重新生成。
- **刷新**：点击验证码图片或“看不清？换一张”重新获取，请求带时间戳参数防缓存。

## 与 Flask 版的关系

| | Flask 版 | ThinkPHP 版（本项目） |
|---|---|---|
| 后端语言/框架 | Python 3 + Flask 3.1.2 | PHP >= 5.6 + ThinkPHP 5.1.41 LTS |
| 架构 | 单文件 `app.py` + Jinja 模板 | MVC：控制器 / 模型 / 视图分离 |
| 入口 | `python app.py`（:5000） | `public/index.php`（Apache 或 `php -S`，:8000） |
| 数据库 | MySQL 5.5/8，库 `campus_water` | 同上，库 `campus_water_tp`（与 Flask 版分开） |
| 功能/数据 | 9 项功能，演示数据同上 | 9 项功能一一对应，演示数据、加盐哈希与 Flask 版相同 |

## 常见问题

- `Access denied for user 'root'@'localhost'`：`config/database.php` 里的 `password` 与 MySQL root 密码不一致，改成安装时设置的密码。
- `SQLSTATE[HY000] [2002] Connection refused` / `Can't connect to MySQL server`：MySQL 服务没启动，phpStudy 里启动 MySQL。
- `Unknown database 'campus_water_tp'`：先导入 `database/` 下的三个 SQL（或跑 `database/install.sh`）再访问。
- 页面报 `controller not exists`：确认访问的是 `public/` 目录（网站根目录必须指到 `public/`），或用 `php -S 127.0.0.1:8000 -t public public/router.php` 启动。
- `Class 'think\facade\Session' not found` 之类：`vendor/` 或 `thinkphp/` 缺失时运行 `composer install`。
- 导出为 CSV 文件（带 BOM），用 Excel 打开不乱码；不是原生 .xlsx。
- 本系统仅供校内工作人员演示使用，不要把测试账号和密码用于真实生产环境。

## 常见问题

- **用 `php -S` 启动时不要带 `/index.php/` 前缀访问**：ThinkPHP 5.1 在 PHP 内置服务器
  （cli-server）下会把 `index.php` 当成模块名导致 404。请直接访问 `http://127.0.0.1:8000/login`
  这样的干净地址；静态资源 `/static/*` 正常。
- **导入 SQL 出现中文乱码 / 新增任务、异常报 1265**：导入时必须带
  `--default-character-set=utf8mb4`（`database/install.sh` 已带），否则本机 mysql 客户端
  默认 latin1 会把中文 ENUM 值和演示数据存成双重编码。
- **数据库连接报 1698**：MariaDB 的 root 账号需为 `mysql_native_password` 认证方式，
  否则 TCP 连接会被拒绝；可用
  `ALTER USER 'root'@'localhost' IDENTIFIED VIA mysql_native_password USING PASSWORD('你的密码');`
  修正。
- **PHP 8.x 不能跑本项目**：ThinkPHP 5.1 与 PHP 8.3 不兼容（ArrayAccess 返回类型问题），
  必须用 PHP 5.6–7.4 运行；phpStudy 里切换到 PHP 7.4（或 5.6/7.x）。
