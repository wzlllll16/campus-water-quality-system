<?php
namespace app\http\middleware;

// 登录校验中间件（ThinkPHP 5.1 控制器中间件）
// 未登录时重定向到登录页；登录页/验证码不在使用本中间件的控制器里。
class Auth
{
    public function handle($request, \Closure $next)
    {
        if (!session('user_id')) {
            return redirect(url('index/Index/login'));
        }
        return $next($request);
    }
}
