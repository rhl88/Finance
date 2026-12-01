<?php

namespace App\Apps\Finance\Controllers\Admin;

use App\Apps\Finance\Services\SettingService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SettingsController extends Controller
{
    protected $service;

    public function __construct(SettingService $service)
    {
        $this->service = $service;
    }

    /**
     * 读取应用设置（当前仅资金提现开关）
     */
    public function show()
    {
        return response()->json(ApiResponse::success([
            'withdraw_enabled' => $this->service->withdrawEnabled(),
        ]));
    }

    /**
     * 保存应用设置
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'withdraw_enabled' => 'required|boolean',
        ]);

        $this->service->saveWithdrawEnabled((bool) $data['withdraw_enabled']);

        return response()->json(ApiResponse::success([
            'withdraw_enabled' => $this->service->withdrawEnabled(),
        ], '保存成功'));
    }
}
