<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventReward;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminEventController extends Controller
{
    public function index()
    {
        // Lấy danh sách sự kiện kèm theo các phần quà
        return Event::with('rewards')->orderBy('created_at', 'desc')->get();
    }

    public function store(Request $request)
    {
        // Validate dữ liệu
        $request->validate([
            'name' => 'required',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'rewards' => 'required|array|min:1'
        ]);

        DB::beginTransaction(); // Đảm bảo toàn vẹn dữ liệu
        try {
            $event = Event::create([
                'name' => $request->name,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'is_active' => $request->is_active ?? false,
                'theme_color' => $request->theme_color ?? 'from-red-900 to-red-600',
            ]);

            foreach ($request->rewards as $reward) {
                // Xử lý upload ảnh nếu có (bỏ qua cho ngắn gọn)
                $event->rewards()->create($reward);
            }

            DB::commit();
            return response()->json(['message' => 'Tạo sự kiện thành công', 'data' => $event]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Lỗi: ' . $e->getMessage()], 500);
        }
    }

    public function toggleStatus($id)
    {
        $event = Event::findOrFail($id);
        // Nếu bật sự kiện này, tắt các sự kiện khác đang chạy để tránh xung đột
        if (!$event->is_active) {
            Event::where('id', '!=', $id)->update(['is_active' => false]);
        }
        $event->update(['is_active' => !$event->is_active]);
        return response()->json(['message' => 'Đã cập nhật trạng thái']);
    }
    
    // ... Thêm hàm update, delete tương tự
}