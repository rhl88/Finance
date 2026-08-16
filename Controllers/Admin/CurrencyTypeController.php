<?php

namespace App\Apps\Finance\Controllers\Admin;

use App\Apps\Finance\Services\CurrencyTypeService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class CurrencyTypeController extends Controller
{
    protected $service;

    public function __construct(CurrencyTypeService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->service->getList($request->all())
        );
    }

    public function all()
    {
        return response()->json(
            ApiResponse::success($this->service->getAll())
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:30',
            'code' => 'required|string|max:20',
            'symbol' => 'required|string|max:10',
            'precision' => 'required|integer|min:0|max:8',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        try {
            return response()->json($this->service->store($data));
        } catch (\InvalidArgumentException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function show(int $id)
    {
        return response()->json($this->service->show($id));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'name' => 'required|string|max:30',
            'symbol' => 'required|string|max:10',
            'precision' => 'nullable|integer|min:0|max:8',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        return response()->json($this->service->update($id, $data));
    }

    public function destroy(int $id)
    {
        return response()->json($this->service->destroy($id));
    }

    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        return response()->json($this->service->updateStatus($id, $data['status']));
    }
}
