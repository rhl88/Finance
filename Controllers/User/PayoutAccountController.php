<?php

namespace App\Apps\Finance\Controllers\User;

use App\Apps\Finance\Exceptions\BusinessException;
use App\Apps\Finance\Services\PayoutAccountService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PayoutAccountController extends Controller
{
    protected $service;

    public function __construct(PayoutAccountService $service)
    {
        $this->service = $service;
    }

    /**
     * 当前用户的收款账户列表
     */
    public function index(Request $request)
    {
        return response()->json(
            $this->service->getList((int) auth()->id(), $request->all())
        );
    }

    /**
     * 新增收款账户
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|integer|in:1,2,3',
            'account_name' => 'required|string|max:50',
            'account_no' => 'required|string|max:100',
            'bank_name' => 'nullable|string|max:100',
        ]);

        try {
            $account = $this->service->create((int) auth()->id(), $data);

            return response()->json(ApiResponse::success($account, '添加成功'));
        } catch (BusinessException $e) {
            return response()->json(ApiResponse::error($e->getErrorCode(), $e->getMessage()));
        }
    }

    /**
     * 编辑收款账户（仅本人账户）
     */
    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'type' => 'required|integer|in:1,2,3',
            'account_name' => 'required|string|max:50',
            'account_no' => 'required|string|max:100',
            'bank_name' => 'nullable|string|max:100',
        ]);

        try {
            $account = $this->service->update((int) $id, (int) auth()->id(), $data);

            return response()->json(ApiResponse::success($account, '保存成功'));
        } catch (BusinessException $e) {
            return response()->json(ApiResponse::error($e->getErrorCode(), $e->getMessage()));
        }
    }

    /**
     * 删除收款账户（仅本人账户）
     */
    public function destroy($id)
    {
        try {
            $this->service->delete((int) $id, (int) auth()->id());

            return response()->json(ApiResponse::success(null, '删除成功'));
        } catch (BusinessException $e) {
            return response()->json(ApiResponse::error($e->getErrorCode(), $e->getMessage()));
        }
    }
}
