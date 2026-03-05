<?php

namespace App\Http\Controllers;

use App\Models\StaffSchedule;
use App\Models\User;
use App\Models\Booking;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class StaffScheduleController extends Controller
{
    /**
     * Nhân viên lấy lịch đã đăng ký của mình
     */
    public function mySchedules(Request $request) {
        return StaffSchedule::where('user_id', $request->user()->id)
            ->where('work_date', '>=', now()->startOfWeek())
            ->orderBy('work_date', 'asc')
            ->get();
    }

    /**
     * Nhân viên đăng ký ca làm (Chặn ngày quá khứ)
     */
    public function register(Request $request) {
        try {
            $request->validate([
                'work_date' => 'required|date|after_or_equal:today', 
                'start_time' => 'required',
                'end_time' => 'required|after:start_time',
            ], [
                'work_date.after_or_equal' => 'Bạn không thể đăng ký ca làm cho ngày đã qua.',
                'end_time.after' => 'Giờ kết thúc phải sau giờ bắt đầu.'
            ]);

            $exists = StaffSchedule::where('user_id', $request->user()->id)
                ->where('work_date', $request->work_date)
                ->where('status', '!=', 'rejected')
                ->exists();

            if ($exists) {
                return response()->json(['message' => 'Bạn đã có lịch đăng ký cho ngày này rồi!'], 422);
            }

            $schedule = StaffSchedule::create([
                'user_id' => $request->user()->id,
                'work_date' => $request->work_date,
                'start_time' => $request->start_time,
                'end_time' => $request->end_time,
                'status' => 'pending'
            ]);

            return response()->json(['message' => 'Đã gửi yêu cầu đăng ký ca làm.', 'data' => $schedule]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['message' => $e->validator->errors()->first(), 'errors' => $e->errors()], 422);
        }
    }

    /**
     * Admin: Lấy danh sách yêu cầu ĐANG CHỜ DUYỆT
     */
    public function indexRequests() {
        return StaffSchedule::with('user')
            ->where('status', 'pending')
            ->orderBy('work_date', 'asc')
            ->get();
    }

    /**
     * Admin: Xem TẤT CẢ lịch sử làm việc của nhân viên
     * Fix lỗi 500 bằng cách tách logic query tasks
     */
    public function getAllSchedules(Request $request) {
        $query = StaffSchedule::with(['user'])->orderBy('work_date', 'desc');

        if ($request->has('user_id') && $request->user_id != '') {
            $query->where('user_id', $request->user_id);
        }
        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }

        $schedules = $query->get();

        // Đính kèm danh sách đơn hàng đã làm vào từng ca để Admin xem chi tiết
        $schedules->transform(function($schedule) {
            $schedule->tasks = Booking::where('stylist_id', $schedule->user_id)
                ->whereDate('booking_time', $schedule->work_date)
                ->whereNotIn('status', ['cancelled'])
                ->with('service', 'pet')
                ->get();
            
            $schedule->booking_count = $schedule->tasks->count();
            return $schedule;
        });

        return response()->json($schedules);
    }

    /**
     * Admin: Duyệt hoặc từ chối ca
     */
    public function updateStatus(Request $request, $id) {
        $request->validate(['status' => 'required|in:approved,rejected']);
        $schedule = StaffSchedule::findOrFail($id);
        $schedule->update(['status' => $request->status]);

        return response()->json(['message' => 'Đã cập nhật trạng thái lịch làm việc.']);
    }

    /**
     * Lễ tân/Admin: Xem thợ nào đi làm HÔM NAY (Approved)
     */
    public function getTodaySchedules() {
        $today = Carbon::today()->toDateString();
        
        $schedules = StaffSchedule::with(['user'])
            ->where('work_date', $today)
            ->where('status', 'approved')
            ->get();

        $schedules->transform(function($item) use ($today) {
            $item->bookings = Booking::where('stylist_id', $item->user_id)
                ->whereDate('booking_time', $today)
                ->whereNotIn('status', ['cancelled'])
                ->with('service', 'pet')
                ->get();
            return $item;
        });

        return response()->json($schedules);
    }

    /**
     * Lấy dữ liệu tổng hợp cho trang Lịch vận hành (Master Calendar)
     */
    public function getMasterCalendar(Request $request) {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date',
        ]);

        $start = $request->start_date;
        $end = $request->end_date;

        $schedules = StaffSchedule::with('user')
            ->whereBetween('work_date', [$start, $end])
            ->where('status', 'approved')
            ->get();

        $bookings = Booking::with(['service', 'pet', 'stylist'])
            ->whereBetween('booking_time', [
                Carbon::parse($start)->startOfDay(), 
                Carbon::parse($end)->endOfDay()
            ])
            ->whereNotIn('status', ['cancelled'])
            ->get();

        return response()->json([
            'schedules' => $schedules,
            'bookings' => $bookings
        ]);
    }
}