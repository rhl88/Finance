<?php

namespace App\Apps\Finance\Controllers\Admin;

use App\Apps\Finance\Services\AccountService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AccountController extends Controller
{
    protected $service;

    public function __construct(AccountService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->service->getList($request->all())
        );
    }

    public function show(int $id)
    {
        return response()->json($this->service->show($id));
    }

    public function adjust(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'currency_type_id' => 'required|integer|exists:app_finance_currency_types,id',
            'amount' => 'required|numeric',
            'description' => 'required|string|max:200',
        ]);

        try {
            $transaction = $this->service->adjust(
                $data['user_id'],
                $data['currency_type_id'],
                (float) $data['amount'],
                $data['description']
            );
            return response()->json(ApiResponse::success($transaction, '调整成功'));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40003, $e->getMessage()));
        }
    }
}
