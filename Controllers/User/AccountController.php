<?php

namespace App\Apps\Finance\Controllers\User;

use App\Apps\Finance\Services\AccountService;
use App\Apps\Finance\Services\CurrencyTypeService;
use App\Apps\Finance\Services\SettingService;
use App\Apps\Finance\Services\TransactionService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AccountController extends Controller
{
    protected $accountService;
    protected $transactionService;
    protected $currencyTypeService;
    protected $settingService;

    public function __construct(AccountService $accountService, TransactionService $transactionService, CurrencyTypeService $currencyTypeService, SettingService $settingService)
    {
        $this->accountService = $accountService;
        $this->transactionService = $transactionService;
        $this->currencyTypeService = $currencyTypeService;
        $this->settingService = $settingService;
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

    /**
     * 用户端功能开关（提现开关）
     */
    public function settings()
    {
        return response()->json(ApiResponse::success([
            'withdraw_enabled' => $this->settingService->withdrawEnabled(),
        ]));
    }
}
