<?php

namespace App\Apps\Finance\Controllers\Admin;

use App\Apps\Finance\Models\SourceChannel;
use App\Http\Responses\ApiResponse;
use Illuminate\Routing\Controller;

class SourceChannelController extends Controller
{
    public function index()
    {
        $query = SourceChannel::orderBy('id', 'asc');

        $keyword = request('keyword', '');
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('code', 'like', "%{$keyword}%");
            });
        }

        $status = request('status', '');
        if ($status !== '') {
            $query->where('status', (int) $status);
        }

        $items = $query->paginate(20);

        $items->through(function ($item) {
            return [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'app_id' => $item->app_id,
                'description' => $item->description,
                'status' => $item->status,
                'create_time' => $item->create_time,
            ];
        });

        return ApiResponse::paginate($items);
    }

    public function update($id)
    {
        $channel = SourceChannel::findOrFail($id);
        $data = request()->only(['name', 'description', 'status']);

        if (isset($data['status'])) {
            $data['status'] = (int) $data['status'];
        }

        $channel->update($data);

        return ApiResponse::success($channel, '更新成功');
    }
}
