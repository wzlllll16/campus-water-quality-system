<?php
// 校园水质生态监测与巡检管护管理系统 — ThinkPHP 5.1 版应用配置
// 数据库连接见 config/database.php（库名 campus_water_tp，密码默认 123456 占位）
// 注意：ThinkPHP 5.1 要求 PHP >= 5.6；本项目代码全部按 PHP 5.6 兼容语法编写。
return array(
    // 登录验证码
    'captcha_length' => 5,          // 验证码位数
    'captcha_expire' => 300,        // 验证码有效期（秒），过期需重新获取
    // 监测阈值：pH 6.5-8.5、溶解氧>=5 mg/L、浑浊度<=10 NTU、氨氮<=0.5 mg/L
    'threshold_ph_min'       => 6.5,
    'threshold_ph_max'       => 8.5,
    'threshold_do_min'       => 5,
    'threshold_turbidity_max'=> 10,
    'threshold_ammonia_max'  => 0.5,
    // 设备维保到期提醒：提前天数
    'maintain_warn_days'     => 7,
);
