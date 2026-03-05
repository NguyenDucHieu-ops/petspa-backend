<?php
// app/Http/Controllers/SpaOperationController.php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\BookingNote;
use App\Models\StaffAttendance;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Events\BookingStatusUpdated; 
use Illuminate\Support\Facades\DB; 
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class SpaOperationController extends Controller
{
    public function getTasksByWeek(Request $request)
    {
        $user = $request->user();

        $startDate = Carbon::parse($request->query('start'))->startOfDay();
        $endDate = Carbon::parse($request->query('end'))->endOfDay();

        $query = Booking::whereBetween('booking_time', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->where('status', '!=', 'completed')
            ->with(['pet.tags', 'service', 'note', 'stylist', 'user']);

        if ($user->role === 'staff' || $user->role === 'vet') {
             $query->where('stylist_id', $user->id);
        }

        $tasks = $query->orderBy('booking_time', 'asc')->get();

        return response()->json($tasks);
    }
    
    public function checkInBooking(Request $request, $id)
    {
        $user = $request->user();

        $allowedRoles = ['admin', 'receptionist', 'staff', 'vet'];
        
        if (!in_array($user->role, $allowedRoles)) {
            return response()->json(['message' => 'Bạn không có quyền thực hiện check-in.'], 403);
        }

        $booking = Booking::with('service')->findOrFail($id);

        if ($booking->status !== 'pending' && $booking->status !== 'confirmed' && $booking->status !== 'booked') {
            return response()->json(['message' => 'Đơn hàng không ở trạng thái chờ check-in.'], 400);
        }

        $nextStatus = $booking->service->type === 'vet_exam' ? 'waiting_for_vet' : 'check_in'; 

        DB::beginTransaction();
        try {
            $booking->update([
                'status' => $nextStatus,
                'check_in_time' => now(), 
            ]);

            BookingLog::create([
                'booking_id' => $booking->id,
                'status' => $nextStatus,
                'message' => 'Đã Check-in cho bé ' . ($booking->pet?->name ?? 'không rõ') . ' bởi ' . $user->name,
                'created_at' => now(),
            ]);
            
            if (class_exists(\App\Events\BookingStatusUpdated::class)) {
                 broadcast(new \App\Events\BookingStatusUpdated($booking));
            }

            DB::commit();

            return response()->json([
                'message' => 'Check-in thành công!',
                'next_status' => $nextStatus
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Reception Check-in failed: " . $e->getMessage());
            return response()->json(['message' => 'Lỗi Check-in. Vui lòng thử lại.'], 500);
        }
    }
    
    public function getTaskDetail(Request $request, $id)
    {
        $user = $request->user();
        
        $query = Booking::where('id', $id)
            ->where('status', '!=', 'cancelled')
            ->with(['pet.tags', 'service', 'note', 'stylist', 'user']);

        $shouldFilterByStylist = true;
        
        if ($user->role === 'admin' || $user->role === 'vet' || $user->role === 'receptionist') {
             $shouldFilterByStylist = false;
        } 
        
        if ($shouldFilterByStylist) {
            $query->where('stylist_id', $user->id);
        }

        $task = $query->firstOrFail();
        return response()->json($task);
    }

    // app/Http/Controllers/SpaOperationController.php

    public function getReceptionTasks(Request $request)
    {
        $today = \Carbon\Carbon::today();

        $tasks = \App\Models\Booking::whereDate('booking_time', $today)
            // 👇 SỬA Ở ĐÂY: XÓA DÒNG 'whereNotNull' ĐỂ LẤY CẢ ĐƠN CHƯA CÓ STYLIST
            // ->whereNotNull('stylist_id') <--- XÓA DÒNG NÀY ĐI
            
            ->whereIn('status', [
                'pending', 
                'confirmed', 
                'booked', 
                'check_in', 
                'waiting_for_vet', 
                'examining', 
                'vet_prescribed', 
                'processing', 
                'drying', 
                'finishing',
                'finished' 
            ])
            ->with(['pet', 'service', 'stylist', 'user'])
            ->orderBy('booking_time', 'asc')
            ->get();

        return response()->json($tasks);
    }

    public function searchTask(Request $request)
    {
        $term = $request->query('term');
        
        $query = \App\Models\Booking::with(['pet', 'service', 'stylist', 'user'])
            ->orderBy('booking_time', 'desc'); // Mới nhất lên đầu

        // Nếu có từ khóa thì tìm chính xác
        if ($term) {
            $query->where(function($q) use ($term) {
                $q->where('code', 'like', "%{$term}%")
                  ->orWhere('id', $term);
            })
            ->orWhereHas('user', function($q) use ($term) {
                $q->where('phone', 'like', "%{$term}%")
                  ->orWhere('name', 'like', "%{$term}%");
            });
        } else {
            // Nếu không nhập gì (bấm nút Xem tất cả) -> Lấy 50 đơn gần nhất
            $query->limit(50);
        }

        // QUAN TRỌNG: Không lọc status để thấy cả đơn đã Hủy/Hoàn thành
        $tasks = $query->get();

        return response()->json($tasks);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:confirmed,check_in,waiting_for_vet,examining,vet_prescribed,processing,drying,finishing,finished,cancelled,no_show'
        ]);

        $booking = Booking::with('pet')->findOrFail($id);

        $booking->update([
            'status' => $request->status
        ]);

        if (class_exists(\App\Events\BookingStatusUpdated::class)) {
             broadcast(new \App\Events\BookingStatusUpdated($booking));
        }

        BookingLog::create([
            'booking_id' => $booking->id,
            'status' => $request->status,
            'message' => $this->getStatusMessage($request->status, $booking->pet?->name ?? 'Không rõ'),
            'created_at' => now(),
        ]);

        return response()->json([
            'message' => 'Cập nhật thành công',
            'current_status' => $request->status,
        ]);
    }

    private function getStatusMessage($status, $petName)
    {
        return match ($status) {
            'confirmed' => "Lịch của bé $petName đã được xác nhận!",
            'check_in' => "Bé $petName đã đến Spa và đang check-in.",
            'waiting_for_vet' => "Bé $petName đã được bàn giao cho Bác sĩ.",
            'examining' => "Bé $petName đang được Bác sĩ khám.",
            'vet_prescribed' => "Bác sĩ đã hoàn tất khám và kê đơn thuốc cho bé $petName.",
            'processing' => "Bé $petName đang được các cô tắm gội thư giãn.",
            'drying' => "Bé $petName đang được sấy lông và tạo kiểu.",
            'finishing' => "Bé $petName đang được chăm sóc và chuẩn bị hoàn tất.",
            'finished' => "Bé $petName đã hoàn thành dịch vụ. Sen đến đón bé nhé!",
            'cancelled' => "Lịch hẹn đã bị hủy.",
            default => "Trạng thái đã cập nhật."
        };
    }

    public function storeNote(Request $request, $id)
    {
        $request->validate([
            'health_notes' => 'nullable|string|max:1000',
            'medicine_used' => 'nullable|string|max:1000',
        ]);

        $booking = Booking::with('service')->findOrFail($id);
        $user = $request->user();

        if ($booking->stylist_id !== $user->id && !$user->isAdmin()) {
            return response()->json(
                ['message' => 'Bạn không được phép thêm ghi chú cho công việc này.'],
                Response::HTTP_FORBIDDEN
            );
        }
        
        if (!in_array($booking->status, ['check_in', 'processing', 'drying', 'finishing', 'finished', 'vet_prescribed'])) {
            return response()->json(
                ['message' => 'Không thể thêm ghi chú khi đơn chưa được thực hiện.'],
                Response::HTTP_FORBIDDEN
            );
        }

        $note = \App\Models\BookingNote::updateOrCreate(
            ['booking_id' => $id],
            [
                'staff_id' => $request->user()->id,
                'note' => $request->health_notes,
                'medicine_used' => $request->medicine_used,
            ]
        );
        
        if ($booking->status === 'finishing' || $booking->status === 'vet_prescribed') { 
             $this->updateStatus($request->merge(['status' => 'finished']), $id);
        }

        return response()->json([
            'message' => 'Ghi chú đã được lưu thành công!',
            'note' => $note
        ]);
    }

    public function attendanceStatus(Request $request)
    {
        $user = $request->user();
        $openAttendance = StaffAttendance::where('user_id', $user->id)
            ->whereNull('check_out_time')
            ->first();
        return response()->json($openAttendance);
    }

    public function checkIn(Request $request)
    {
        $user = $request->user();
        $openAttendance = StaffAttendance::where('user_id', $user->id)
            ->whereNull('check_out_time')
            ->first();
        if ($openAttendance) {
            return response()->json([
                'message' => 'Bạn đã Check-in rồi. Hãy Check-out để kết thúc ca làm việc cũ.'
            ], 409);
        }

        $checkInTime = now();

        $attendance = StaffAttendance::create([
            'user_id' => $user->id,
            'check_in_time' => $checkInTime,
            'date_worked' => $checkInTime->toDateString(),
            'status' => 'checked_in',
        ]);
        return response()->json([
            'message' => 'Check-in thành công!',
            'attendance' => $attendance
        ], 201);
    }

    public function checkOut(Request $request)
    {
        $user = $request->user();
        $attendance = StaffAttendance::where('user_id', $user->id)
            ->whereNull('check_out_time')
            ->first();

        if (!$attendance) {
            return response()->json([
                'message' => 'Không có ca làm việc đang mở để Check-out.'
            ], 404);
        }

        $checkInTime = Carbon::parse($attendance->check_in_time);
        $checkOutTime = now();

        if ($checkOutTime->lte($checkInTime->copy()->addSeconds(5))) {
            return response()->json([
                'message' => 'Lỗi Check-out. Thời gian Check-out phải sau thời gian Check-in ít nhất 5 giây.'
            ], 400);
        }

        $durationMinutes = max(1, $checkInTime->diffInMinutes($checkOutTime));

        $attendance->update([
            'check_out_time' => $checkOutTime,
            'duration_minutes' => $durationMinutes,
            'status' => 'checked_out',
        ]);

        if (!$attendance->date_worked) {
            $attendance->update(['date_worked' => $checkInTime->toDateString()]);
        }

        return response()->json([
            'message' => 'Check-out thành công!',
            'total_hours' => round($durationMinutes / 60, 2),
            'attendance' => $attendance
        ], 201);
    }

    public function dashboardStats()
    {
        $today = now()->toDateString();
        return response()->json([
            'revenue_today' => Booking::whereDate('booking_time', $today)
                ->where('status', 'finished')
                ->sum('final_price'),
            'pending_count' => Booking::where('status', 'pending')->count(),
            'busy_staff' => Booking::whereIn('status', ['processing', 'drying'])
                ->whereDate('booking_time', $today)
                ->distinct('stylist_id')
                ->count(),
            'total_staff' => User::where('role', 'staff')->count(),
        ]);
    }
}