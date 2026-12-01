<?php

namespace App\Apps\Finance\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * API 强制 JSON 响应中间件
 *
 * 应用 API 由 fetch / jQuery 调用，统一注入 Accept: application/json，
 * 保证 validate() 失败走 422 JSON 分支，而不是 302 重定向回上一页。
 */
class ForceJsonResponse
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
