<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Booking;
use App\Models\Service;
use Carbon\Carbon;

class AiToolController extends Controller
{
    /**
     * API 1: Lấy danh sách Dịch vụ và Bảng giá
     * Dùng để trả lời: "Tắm chó 5kg bao nhiêu?", "Có dịch vụ gì?"
     */
    public function getServicesInfo()
    {
        // Lấy dịch vụ kèm bảng giá
        $services = Service::with('prices')->get();

        if ($services->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Hiện tại chưa có dịch vụ nào trong hệ thống.'
            ]);
        }

        // Format dữ liệu cho Bot dễ đọc
        $data = $services->map(function ($s) {
            $priceList = "Liên hệ";
            if ($s->prices && $s->prices->isNotEmpty()) {
                $priceList = $s->prices->map(function ($p) {
                    return "Từ {$p->min_weight}kg - {$p->max_weight}kg: " . number_format($p->price) . " VNĐ";
                })->implode('; ');
            }

            return [
                'service_name' => $s->name,
                'description' => $s->description,
                'type' => $s->type === 'vet_exam' ? 'Khám thú y' : 'Spa/Làm đẹp',
                'price_list' => $priceList
            ];
        });

        return response()->json([
            'status' => 'success',
            'shop_info' => 'PetSpa - Chăm sóc thú cưng & Khám chữa bệnh',
            'services' => $data
        ]);
    }

    /**
     * API 2: Kiểm tra lịch rảnh của Bác sĩ/Nhân viên
     * Dùng để trả lời: "Mai bác sĩ Minh rảnh không?"
     */
    public function checkSchedule(Request $request)
    {
        $date = $request->input('date'); // YYYY-MM-DD
        $staffName = $request->input('staff_name');

        if (!$date) {
            return response()->json(['status' => 'error', 'message' => 'Thiếu ngày kiểm tra.']);
        }

        // Tìm nhân viên
        $query = User::whereIn('role', ['staff', 'vet']);
        if ($staffName) {
            $query->where('name', 'like', "%{$staffName}%");
        }
        $staff = $query->first();

        // Nếu khách hỏi đích danh mà không tìm thấy
        if ($staffName && !$staff) {
            return response()->json([
                'status' => 'success',
                'message' => "Không tìm thấy bác sĩ/nhân viên nào tên là '{$staffName}'."
            ]);
        }

        // Nếu không hỏi tên ai, lấy đại diện 1 người (hoặc xử lý logic random)
        $targetStaff = $staff ?? User::whereIn('role', ['staff', 'vet'])->first();
        
        if (!$targetStaff) {
             return response()->json(['status' => 'success', 'message' => "Hiện chưa có nhân viên nào trực."]);
        }

        // Check lịch bận trong DB
        $busySlots = Booking::where('stylist_id', $targetStaff->id)
            ->whereDate('booking_time', $date)
            ->whereIn('status', ['booked', 'confirmed', 'processing'])
            ->pluck('booking_time')
            ->map(fn($time) => Carbon::parse($time)->format('H:i'))
            ->toArray();

        if (empty($busySlots)) {
            return response()->json([
                'status' => 'success',
                'message' => "Vào ngày {$date}, bác sĩ {$targetStaff->name} đang RẢNH CẢ NGÀY."
            ]);
        }

        return response()->json([
            'status' => 'success',
            'message' => "Ngày {$date}, bác sĩ {$targetStaff->name} BẬN vào các giờ: " . implode(', ', $busySlots) . ". Các giờ khác đều rảnh."
        ]);
    }
}