<?php
// app/Http/Controllers/Api/VetPrescriptionController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VetPrescriptionController extends Controller
{
    /**
     * Kê đơn thuốc/ghi chú y tế sau khi khám.
     */
    public function storePrescription(Request $request, Booking $booking)
    {
        if ($booking->status !== 'examining') {
            return response()->json([
                'message' => 'Không thể kê đơn. Booking không ở trạng thái khám.'
            ], 403);
        }

        $request->validate([
            'diagnosis_notes' => 'nullable|string',
            'prescription_text' => 'required|string',
        ]);

        DB::beginTransaction();

        try {
            $note = BookingNote::updateOrCreate(
                ['booking_id' => $booking->id],
                [
                    'staff_id' => $request->user()->id,
                    'note' => $request->input('diagnosis_notes'),
                    'medicine' => $request->input('prescription_text'),
                ]
            );

            // Luôn chuyển về vet_prescribed để Staff xử lý bước bán thuốc/checkout.
            $newStatus = 'vet_prescribed';

            $booking->update(['status' => $newStatus]);

            DB::commit();

            return response()->json([
                'message' => 'Đơn thuốc đã được lưu thành công. Chuyển sang bước tiếp theo.',
                'current_status' => $newStatus
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Lỗi khi lưu đơn thuốc.'], 500);
        }
    }
}
