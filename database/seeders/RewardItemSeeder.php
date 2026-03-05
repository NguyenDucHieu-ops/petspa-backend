<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RewardItem;

class RewardItemSeeder extends Seeder
{
    public function run()
    {
        // Xóa dữ liệu cũ để tránh trùng lặp khi chạy lại
        RewardItem::truncate();

        $rewards = [
            [
                'name' => 'Voucher Giảm 20k',
                'description' => 'Giảm trực tiếp 20.000đ cho đơn hàng bất kỳ.',
                'points_required' => 2000,
                'voucher_value' => 20000,
                'voucher_type' => 'fixed',
            ],
            [
                'name' => 'Voucher Giảm 50k',
                'description' => 'Ưu đãi 50.000đ cho các dịch vụ Spa trọn gói.',
                'points_required' => 5000,
                'voucher_value' => 50000,
                'voucher_type' => 'fixed',
            ],
            [
                'name' => 'Voucher Giảm 10%',
                'description' => 'Giảm 10% tổng hóa đơn (Tối đa 100k). Áp dụng cho mọi dịch vụ.',
                'points_required' => 10000,
                'voucher_value' => 10,
                'voucher_type' => 'percent',
            ],
            [
                'name' => 'Voucher Tắm Free',
                'description' => 'Miễn phí 100% suất tắm cơ bản cho bé dưới 5kg.',
                'points_required' => 20000,
                'voucher_value' => 100,
                'voucher_type' => 'percent',
            ],
        ];

        foreach ($rewards as $reward) {
            RewardItem::create($reward);
        }
    }
}