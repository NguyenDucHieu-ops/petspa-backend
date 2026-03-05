<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\BookingNote;
use App\Models\User;
// 👇 BẮT BUỘC: Phải import Model này để tính năng chat hoạt động
use App\Models\ChatMessage; 
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Events\MessageSent; 
use App\Notifications\NewChatMessage; 
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class StaffTaskController extends Controller
{
    private function isManagement(User $user): bool
    {
        return $user->role === 'admin' || 
               $user->role === 'receptionist' || 
               (isset($user->is_receptionist) && $user->is_receptionist == 1);
    }

    public function getWeeklyTasks(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'start' => 'required|date_format:Y-m-d',
            'end'   => 'required|date_format:Y-m-d',
        ]);

        $startDate = Carbon::parse($request->query('start'))->startOfDay();
        $endDate   = Carbon::parse($request->query('end'))->endOfDay();

        $query = Booking::whereBetween('booking_time', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->with(['pet.tags', 'service', 'note', 'stylist', 'user']);

        // Nếu không phải Admin/Lễ tân, thì xem đơn của mình HOẶC đơn chưa gán ai (null)
        if (!$this->isManagement($user)) {
            $query->where(function($q) use ($user) {
                $q->where('stylist_id', $user->id)
                  ->orWhereNull('stylist_id'); 
            });
        }

        return response()->json($query->orderBy('booking_time', 'asc')->get());
    }

    public function getTaskDetail(Request $request, int $id)
    {
        $user = $request->user();
        $task = Booking::with(['pet.tags', 'service', 'note', 'stylist', 'user', 'logs' => function($q) {
            $q->orderBy('created_at', 'desc');
        }])->findOrFail($id);

        // Cho phép xem nếu là Admin/Vet HOẶC đơn của chính mình HOẶC đơn chưa ai nhận
        $isAssignedToMe = $task->stylist_id === $user->id;
        $isUnassigned = $task->stylist_id === null;

        if (!$this->isManagement($user) && !$user->isVet() && !$isAssignedToMe && !$isUnassigned) {
            return response()->json(['message' => 'Bạn không có quyền xem chi tiết.'], 403);
        }

        return response()->json($task);
    }

    public function startService(Request $request, int $id)
    {
        $booking = Booking::with(['pet', 'service'])->findOrFail($id);
        $user = $request->user();

        // Nếu đơn chưa gán ai, cho phép bắt đầu và tự động gán cho người bấm
        if ($booking->stylist_id !== $user->id && $booking->stylist_id !== null && !$user->isAdmin()) {
            return response()->json(['message' => 'Bạn không được phân công đơn này.'], 403);
        }

        if (!in_array($booking->status, ['check_in', 'waiting_for_vet', 'confirmed', 'booked'])) {
            return response()->json(['message' => 'Chỉ có thể bắt đầu khi khách đã check-in.'], 400);
        }

        $newStatus = ($booking->service && $booking->service->type === 'vet_exam') ? 'examining' : 'processing';

        DB::transaction(function () use ($booking, $newStatus, $user) {
            // Nếu chưa có stylist, gán luôn cho người đang bấm bắt đầu
            if ($booking->stylist_id === null) {
                $booking->stylist_id = $user->id;
            }

            $booking->update(['status' => $newStatus]);
            
            // Gọi hàm message thông minh
            $message = $this->getStatusMessage($newStatus, $booking->pet->name, $booking->service);

            BookingLog::create([
                'booking_id' => $booking->id,
                'status'     => $newStatus,
                'message'    => $message . " (Bắt đầu bởi {$user->name})",
                'created_at' => now(),
            ]);
        });

        return response()->json(['message' => 'Đã bắt đầu công việc!', 'current_status' => $newStatus]);
    }

    public function updateStatus(Request $request, int $id)
    {
        $request->validate([
            'status' => 'required|in:waiting_for_vet,examining,processing,drying,finishing,finished,completed'
        ]);

        $booking = Booking::with(['pet', 'service'])->findOrFail($id);
        $user = $request->user();

        if ($booking->stylist_id !== $user->id && !$user->isAdmin() && !$user->isVet()) {
            return response()->json(['message' => 'Bạn không có quyền cập nhật.'], 403);
        }

        $newStatus = $request->status;

        DB::transaction(function () use ($booking, $newStatus) {
            $booking->update(['status' => $newStatus]);
            
            // Gọi hàm message thông minh
            $message = $this->getStatusMessage($newStatus, $booking->pet->name, $booking->service);

            BookingLog::create([
                'booking_id' => $booking->id,
                'status'     => $newStatus,
                'message'    => $message,
                'created_at' => now(),
            ]);
        });

        return response()->json(['message' => 'Đã cập nhật trạng thái!', 'current_status' => $newStatus]);
    }

    public function storeNote(Request $request, int $bookingId)
    {
        $request->validate([
            'health_notes'     => 'nullable|string|max:1000',
            'medicine_used'    => 'nullable|string|max:1000',
            'additional_price' => 'nullable|numeric|min:0', 
        ]);

        $booking = Booking::with(['pet', 'service', 'user'])->findOrFail($bookingId);
        $user = $request->user();

        if ($booking->stylist_id !== $user->id && !$user->isAdmin() && !$user->isVet()) {
            return response()->json(['message' => 'Không có quyền ghi chú.'], 403);
        }

        DB::transaction(function () use ($booking, $request, $user) {
            
            // 1. Lưu ghi chú
            BookingNote::updateOrCreate(
                ['booking_id' => $booking->id],
                [
                    'staff_id' => $user->id,
                    'note'     => $request->health_notes,
                    'medicine' => $request->medicine_used,
                ]
            );

            // 2. Cập nhật giá tiền (Nếu có)
            if ($request->filled('additional_price')) {
                $booking->final_price += $request->additional_price;
            }

            // 3. Logic chuyển trạng thái tự động khi xong việc
            if (in_array($booking->status, ['examining', 'finishing', 'vet_prescribed', 'processing', 'drying'])) {
                $newStatus = ($booking->payment_method === 'vnpay') ? 'completed' : 'finished';
                $booking->status = $newStatus;
            }

            $booking->save(); 

            // 4. Ghi log
            $logMsg = "Bác sĩ/Nhân viên {$user->name} đã hoàn tất hồ sơ.";
            if ($request->filled('additional_price')) {
                $logMsg .= " Phí phát sinh: " . number_format($request->additional_price) . "đ";
            }

            BookingLog::create([
                'booking_id' => $booking->id,
                'status'     => $booking->status,
                'message'    => $logMsg,
                'created_at' => now(),
            ]);

            // ⭐ 5. THÔNG BÁO REALTIME (ĐÃ SỬA: Tạo tin nhắn thật vào DB)
            try {
                // Tạo nội dung thông báo
                $messageContent = "Bé {$booking->pet->name} đã làm xong dịch vụ {$booking->service->name}. " .
                                  "Tổng tiền: " . number_format($booking->final_price) . "đ. Vui lòng đón bé!";

                // Lưu vào bảng chat_messages để có Model thật
                $chatMessage = ChatMessage::create([
                    'sender_id'   => $user->id,          // Người gửi: Staff/Vet
                    'receiver_id' => $booking->user_id,  // Người nhận: Khách hàng (Chủ Pet)
                    'message'     => $messageContent,
                    'is_read'     => false,
                    'type'        => 'system_notification' // Đánh dấu là thông báo hệ thống
                ]);

                // Gửi sự kiện đi (Lúc này $chatMessage là Model chuẩn nên không bị lỗi)
                broadcast(new MessageSent($chatMessage))->toOthers(); 

            } catch (\Exception $e) {
                // Nếu lỗi kết nối socket thì ghi log, KHÔNG làm crash ứng dụng
                Log::error("Broadcast failed: " . $e->getMessage());
            }
        });

        return response()->json([
            'message' => 'Đã lưu ghi chú và gửi thông báo hoàn tất!',
            'current_status' => $booking->status,
            'total_price' => $booking->final_price
        ]);
    }

    // 👇 HÀM MESSAGE THÔNG MINH THEO LOẠI DỊCH VỤ
    private function getStatusMessage(string $status, string $petName, $service = null): string
    {
        $type = $service ? $service->type : 'grooming'; 

        return match ($status) {
            'check_in' => "Bé {$petName} đã được check-in và đang chờ phục vụ.",
            
            'processing' => match($type) {
                'boarding' => "Bé {$petName} đã nhận phòng và đang lưu trú.", // Khách sạn
                'vet_exam' => "Bác sĩ đang tiến hành khám tổng quát cho bé {$petName}.", // Khám bệnh
                default    => "Bé {$petName} đang được tắm gội massage thư giãn." // Spa/Grooming
            },

            'drying' => match($type) {
                'boarding' => "Bé {$petName} đang được chăm sóc/cho ăn.", // Khách sạn
                default    => "Bé {$petName} đang được sấy khô lông."
            },

            'finishing' => match($type) {
                'boarding' => "Bé {$petName} đang được chuẩn bị đồ để trả phòng.",
                default    => "Bé {$petName} đang được cắt tỉa và tạo kiểu tóc."
            },

            'finished' => "Dịch vụ của bé {$petName} đã hoàn tất. Ba mẹ có thể đến đón bé.",
            
            'completed' => "Đơn hàng của bé {$petName} đã thanh toán xong. Cảm ơn quý khách!",
            
            'vet_prescribed' => "Bác sĩ đã kê đơn thuốc xong cho bé {$petName}.",
            
            default => "Trạng thái của bé {$petName} đã chuyển sang {$status}."
        };
    }
}