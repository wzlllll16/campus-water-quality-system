<?php
// 校园水质系统路由（ThinkPHP 5.1）：URL 与 Flask 版一一对应。
// 例如 GET /login -> index/Index/login，GET /points -> index/Point/index。
use think\facade\Route;

Route::get('/', 'index/Index/index');
Route::get('login', 'index/Index/login');
Route::post('login', 'index/Index/login');
Route::get('logout', 'index/Index/logout');
Route::get('change_password', 'index/Index/changePassword');
Route::post('change_password', 'index/Index/changePassword');
Route::get('captcha.png', 'index/Index/captcha');
Route::get('dashboard', 'index/Index/dashboard');

Route::get('points', 'index/Point/index');
Route::get('points/add', 'index/Point/add');
Route::post('points/add', 'index/Point/add');
Route::get('points/:pid/edit', 'index/Point/edit');
Route::post('points/:pid/edit', 'index/Point/edit');
Route::post('points/:pid/archive', 'index/Point/archive');
Route::post('points/:pid/delete', 'index/Point/delete');

Route::get('measurements', 'index/Measurement/index');
Route::get('measurements/add', 'index/Measurement/add');
Route::post('measurements/add', 'index/Measurement/add');
Route::post('measurements/:mid/to_anomaly', 'index/Measurement/toAnomaly');
Route::get('measurements/export', 'index/Measurement/export');

Route::get('tasks', 'index/Task/index');
Route::get('tasks/add', 'index/Task/add');
Route::post('tasks/add', 'index/Task/add');
Route::post('tasks/:tid/start', 'index/Task/start');
Route::get('tasks/:tid/finish', 'index/Task/finish');
Route::post('tasks/:tid/finish', 'index/Task/finish');

Route::get('anomalies', 'index/Anomaly/index');
Route::get('anomalies/add', 'index/Anomaly/add');
Route::post('anomalies/add', 'index/Anomaly/add');
Route::post('anomalies/:aid/review', 'index/Anomaly/review');
Route::post('anomalies/:aid/status', 'index/Anomaly/status');

Route::get('devices', 'index/Device/index');
Route::get('devices/add', 'index/Device/add');
Route::post('devices/add', 'index/Device/add');
Route::get('devices/:did/maintain', 'index/Device/maintain');
Route::post('devices/:did/maintain', 'index/Device/maintain');

Route::get('stats', 'index/Stats/index');
Route::get('stats/export', 'index/Stats/export');

Route::get('archives', 'index/Archive/index');
Route::get('archives/export', 'index/Archive/export');

Route::get('users', 'index/User/index');
Route::get('users/add', 'index/User/add');
Route::post('users/add', 'index/User/add');
Route::post('users/:uid/toggle', 'index/User/toggle');

Route::get('logs', 'index/Log/index');

return array();
