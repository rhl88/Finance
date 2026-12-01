<?php

namespace App\Apps\Finance\Controllers\Admin;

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
            $this->service->getList($request->all())
        );
    }

    public function audit(Request $request, int $id)
    {
        $data = $request->validate([
            'approved' => 'required|boolean',
            'remark' => 'nullable|string|max:200',
        ]);

        try {
            $withdrawal = $this->service->audit(
                $id,
                (int) auth('admin')->id(),
                (bool) $data['approved'],
                (string) ($data['remark'] ?? '')
            );

            return response()->json(ApiResponse::success($withdrawal, '审核完成'));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40003, $e->getMessage()));
        }
    }
}
