<?php

namespace App\Apps\Finance\Controllers\User;

use App\Apps\Finance\Services\AccountService;
use App\Apps\Finance\Services\CurrencyTypeService;
use App\Apps\Finance\Services\TransactionService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AccountController extends Controller
{
    protected $accountService;
    protected $transactionService;
    protected $currencyTypeService;

    public function __construct(AccountService $accountService, TransactionService $transactionService, CurrencyTypeService $currencyTypeService)
    {
        $this->accountService = $accountService;
        $this->transactionService = $transactionService;
        $this->currencyTypeService = $currencyTypeService;
    }

    public function index()
    {
        $userId = auth()->id();
        $result = $this->accountService->getUserAccount($userId);
        return response()->json(ApiResponse::success($result));
    }

    public function transactions(Request $request)
    {
        $userId = auth()->id();
        return response()->json(
            $this->transactionService->getUserTransactions($userId, $request->all())
        );
    }

    public function currencyTypes()
    {
        return response()->json(
            ApiResponse::success($this->currencyTypeService->getAll())
        );
    }
}
