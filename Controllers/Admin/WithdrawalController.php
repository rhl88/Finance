<?php

namespace App\Apps\Finance\Controllers\Admin;

use App\Apps\Finance\Exceptions\BusinessException;
use App\Apps\Finance\Services\WithdrawalService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class WithdrawalController extends Controller
{
    protected $service;

    public function __construct(WithdrawalService $service)
    {
        $this->service = $service;
    }

    /**
     * 提现单列表（支持用户、状态、资金类型、单号、时间筛选）
     */
    public function index(Request $request)
    {
        return response()->json(
            $this->service->getList($request->all())
        );
    }

    /**
     * 审核提现单：通过或驳回
     */
    public function audit(Request $request, $id)
    {
        $data = $request->validate([
            'approved' => 'required|boolean',
            'remark' => 'nullable|string|max:200',
        ]);

        try {
            $withdrawal = $this->service->audit(
                (int) $id,
                (int) auth('admin')->id(),
                (bool) $data['approved'],
                (string) ($data['remark'] ?? '')
            );

            return response()->json(ApiResponse::success($withdrawal, '审核完成'));
        } catch (BusinessException $e) {
            return response()->json(ApiResponse::error($e->getErrorCode(), $e->getMessage()));
        }
    }
}
