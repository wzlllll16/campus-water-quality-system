<?php
// 校园水质系统 — ThinkPHP 5.1 版公共函数（application/common.php 由框架自动加载）
// 注意：全部按 PHP 5.6 兼容语法编写，不用 ??、标量类型声明、返回类型、匿名类。

// 当前时间字符串 YYYY-MM-DD HH:MM:SS
function now_str()
{
    return date('Y-m-d H:i:s');
}

// CSV 响应体：带 BOM，Excel 直接打开不乱码
function build_csv($header, $rows)
{
    $fp = fopen('php://temp', 'r+');
    fputcsv($fp, $header);
    foreach ($rows as $row) {
        fputcsv($fp, $row);
    }
    rewind($fp);
    $csv = stream_get_contents($fp);
    fclose($fp);
    return "\xEF\xBB\xBF" . $csv;
}
