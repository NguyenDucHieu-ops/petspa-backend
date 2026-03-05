<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RewardItem; // Model kho quà
use App\Models\UserVoucher;
use App\Models\LoyaltyTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RewardController extends Controller
{
    // 1. Lấy danh sách quà (Cho trang Cửa hàng đổi điểm)
    public function index()
    {
        return RewardItem::all();
    }

    // 2. Xử lý đổi điểm lấy Voucher
    public function redeem(Request $request)
    {
        $request->validate([
            'reward_id' => 'required|exists:reward_items,id'
        ]);

        $user = $request->user();
        $reward = RewardItem::find($request->reward_id);

        // A. Kiểm tra đủ điểm không
        if ($user->loyalty_points < $reward->points_required) {
            return response()->json(['message' => 'Bạn không đủ điểm để đổi quà này!'], 400);
        }

        DB::beginTransaction();
        try {
            // B. Trừ điểm user
            $user->decrement('loyalty_points', $reward->points_required);

            // C. Tạo Voucher vào ví user
            // Mã voucher ví dụ: REDEEM-X8291
            $code = 'REDEEM-' . strtoupper(Str::random(6));
            
            UserVoucher::create([
                'user_id' => $user->id,
                'code' => $code,
                'name' => $reward->name,
                'discount_value' => $reward->voucher_value,
                'discount_type' => $reward->voucher_type,
                'expires_at' => now()->addDays(60), // Hạn sử dụng 60 ngày
                'is_used' => false
            ]);

            // D. Lưu lịch sử giao dịch (Để khách xem lại tại sao bị trừ điểm)
            LoyaltyTransaction::create([
                'user_id' => $user->id,
                'points_change' => -$reward->points_required, // Số âm
                'transaction_type' => 'redeemed', // Loại: đổi quà
                'reason' => 'Đổi quà: ' . $reward->name
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Đổi quà thành công! Voucher đã vào ví.',
                'new_balance' => $user->loyalty_points
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Lỗi: ' . $e->getMessage()], 500);
        }
    }
}