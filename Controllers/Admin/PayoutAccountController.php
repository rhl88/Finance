<?php

namespace App\Apps\Finance\Controllers\Admin;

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

    public function index(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        return response()->json(
            $this->service->getList((int) $data['user_id'], $request->all())
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'type' => 'required|integer|in:1,2,3',
            'account_name' => 'required|string|max:50',
            'account_no' => 'required|string|max:100',
            'bank_name' => 'nullable|string|max:100',
        ]);

        try {
            $account = $this->service->create((int) $data['user_id'], $data);

            return response()->json(ApiResponse::success($account, '添加成功'));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40003, $e->getMessage()));
        }
    }

    public function destroy(int $id)
    {
        try {
            $this->service->delete($id);

            return response()->json(ApiResponse::success(null, '删除成功'));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40003, $e->getMessage()));
        }
    }
}
