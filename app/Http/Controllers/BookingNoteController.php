<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingNote;
use Illuminate\Http\Request;

class BookingNoteController extends Controller
{
    // Lấy ghi chú của 1 booking (dành cho staff hoặc khách)
  public function show($id)
{
    $booking = Booking::with(['pet', 'service', 'stylist', 'note'])->findOrFail($id);

    return response()->json([
        'data' => $booking
    ]);
}

    // Tạo hoặc cập nhật ghi chú (staff)
    public function store(Request $request, $bookingId)
    {
        $request->validate([
            'health_notes' => 'nullable|string|max:1000',
            'medicine_used' => 'nullable|string|max:1000',
        ]);

        $booking = Booking::findOrFail($bookingId);

        $user = $request->user();
        if (!in_array($user->role, ['staff', 'admin'])) {
            return response()->json(['message' => 'Không có quyền'], 403);
        }

        if (!in_array($booking->status, ['check_in','processing','drying','finished'])) {
            return response()->json(['message' => 'Không thể thêm ghi chú khi đơn chưa bắt đầu'], 403);
        }

        // Lấy hoặc tạo note mới cho booking
        $note = BookingNote::firstOrNew(['booking_id' => $bookingId]);

        $note->staff_id = $user->id;
        $note->note = $request->health_notes ?? $note->note; // giữ cũ nếu null
        $note->medicine = $request->medicine_used ?? $note->medicine;
        $note->health_status = $note->health_status ?? null;

        $note->save();

        return response()->json([
            'message' => 'Ghi chú đã lưu thành công',
            'note' => $note
        ]);
    }
}
