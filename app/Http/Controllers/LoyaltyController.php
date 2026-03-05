<?php
// app/Http/Controllers/LoyaltyController.php

namespace App\Http\Controllers;

use App\Models\LoyaltyTransaction;
use App\Models\Booking; // 👈 Thêm dòng này để truy cập bảng đơn hàng
use Illuminate\Http\Request;

class LoyaltyController extends Controller
{
    /**
     * Lấy thông tin điểm thưởng và cấp độ của người dùng hiện tại
     */
    public function getUserLoyaltyInfo(Request $request)
    {
        $user = $request->user();

        // 👇 [BƯỚC 1] TÍNH TỔNG TIỀN THỰC TẾ TỪ CÁC ĐƠN HÀNG ĐÃ HOÀN THÀNH
        // (Làm như vậy để đảm bảo khớp số liệu với bảng Admin)
        $realRevenue = Booking::where('user_id', $user->id)
            ->whereIn('status', ['finished', 'completed'])
            ->sum('final_price');

        // 👇 [BƯỚC 2] TỰ ĐỘNG SỬA LỖI NẾU DỮ LIỆU BỊ LỆCH
        // Nếu số tiền trong hồ sơ khác với thực tế, cập nhật lại ngay lập tức
        if ($user->lifetime_revenue != $realRevenue) {
            $user->lifetime_revenue = $realRevenue;

            // Tính lại hạng thành viên dựa trên số tiền mới
            if ($realRevenue >= 100000000) {
                $user->customer_level = 'Diamond';
            } elseif ($realRevenue >= 40000000) {
                $user->customer_level = 'Gold';
            } elseif ($realRevenue >= 15000000) {
                $user->customer_level = 'Silver';
            } elseif ($realRevenue >= 5000000) {
                $user->customer_level = 'Bronze';
            } else {
                $user->customer_level = 'Standard';
            }
            
            $user->save(); // Lưu lại vào database
        }

        // 👇 [BƯỚC 3] CHUẨN BỊ DỮ LIỆU TRẢ VỀ CHO FRONTEND
        $loyaltyInfo = [
            'id' => $user->id,               
            'name' => $user->name,           
            'email' => $user->email,         
            'loyalty_points' => $user->loyalty_points ?? 0, 
            'customer_level' => $user->customer_level ?? 'Standard', // Hạng mới nhất
            'lifetime_revenue' => $realRevenue, // 👈 Trả về số tiền thực tế vừa tính (1.700.000)
        ];
        
        // 4. Lấy lịch sử giao dịch điểm
        $transactions = LoyaltyTransaction::where('user_id', $user->id)
            ->orderBy('transaction_date', 'desc')
            ->paginate(10); 
            
        // 5. Trả về kết quả
        return response()->json([
            'loyalty_info' => $loyaltyInfo,
            'transactions' => $transactions
        ]);
    }
}