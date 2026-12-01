<?php

namespace App\Apps\Finance\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;

/**
 * 后台接口权限校验中间件
 *
 * 框架 CheckPermission 仅按 api/admin/* 推导权限码，覆盖不到
 * admin/finance/api/*，因此应用侧按路由显式声明所需权限码：
 *   ->middleware(AdminPermission::class . ':finance.withdraw.audit')
 * 超管直接放行，其余管理员需拥有对应权限码。
 */
class AdminPermission
{
    public function handle(Request $request, Closure $next, string ...$codes)
    {
        $user = auth('admin')->user();

        if (! $user) {
            return response()->json(ApiResponse::error(40003, '登录已过期，请重新登录'), 401);
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $owned = $user->getAllPermissions();

        // 传入单个权限码时须拥有该权限；传入多个时为「任一满足」，
        // 便于公共下拉数据等被多个页面共用的接口复用同一路由声明
        foreach ($codes as $code) {
            if (in_array($code, $owned, true)) {
                return $next($request);
            }
        }

        return response()->json(ApiResponse::error(40101, '无访问权限'), 403);
    }
}
