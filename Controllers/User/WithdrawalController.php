<?php

namespace App\Apps\Finance\Controllers\User;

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

    public function index(Request $request)
    {
        return response()->json(
            $this->service->getUserList((int) auth()->id(), $request->all())
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'currency_type_id' => 'required|integer|exists:app_finance_currency_types,id',
            'payout_account_id' => 'required|integer|exists:app_finance_payout_accounts,id',
            'amount' => 'required|numeric|min:0.01',
            'remark' => 'nullable|string|max:200',
        ]);

        try {
            $withdrawal = $this->service->create((int) auth()->id(), $data);

            return response()->json(ApiResponse::success($withdrawal, '提现申请已提交'));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40003, $e->getMessage()));
        }
    }
}
