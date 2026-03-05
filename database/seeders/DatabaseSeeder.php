<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Service;
use App\Models\ServicePrice;
use App\Models\Pet;
use App\Models\PetTag; 
use App\Models\Booking;
use App\Models\BookingLog;
use Illuminate\Support\Str;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Chạy logic tạo dữ liệu mẫu "Full Option"
     */
    public function run(): void
    {
        echo "🚀 Đang khởi tạo dữ liệu Spa...\n";

        // ---------------------------------------------------------
        // 1. TẠO TAGS & 2. TẠO DỊCH VỤ & BẢNG GIÁ giữ nguyên
        // ---------------------------------------------------------
        $tagsData = [
            'Hiền lành' => ['color_code' => '#10B981'],
            'Hay cắn' => ['color_code' => '#EF4444'],
            'Sợ nước' => ['color_code' => '#3B82F6'],
            'Dị ứng da' => ['color_code' => '#F59E0B'],
            'Tăng động' => ['color_code' => '#8B5CF6'],
            'Nhút nhát' => ['color_code' => '#6B7280'],
            'Ham ăn' => ['color_code' => '#EC4899'],
        ];

        $tagIds = [];
        foreach ($tagsData as $name => $data) {
            $createdTag = PetTag::updateOrCreate(['name' => $name], $data);
            $tagIds[$name] = $createdTag->id;
        }
        echo "✅ Tags tính cách: Xong.\n";

        $sv1 = Service::updateOrCreate(['name' => 'Tắm Thơm Tho'], ['description' => 'Combo tắm 3 bước...', 'image' => '/images/tam.jpg', 'duration_minutes' => 60, 'type' => 'grooming' ]);
        $this->createPrice($sv1->id, 0, 5, 150000); $this->createPrice($sv1->id, 5.1, 10, 250000); $this->createPrice($sv1->id, 10.1, 20, 350000); $this->createPrice($sv1->id, 20.1, 40, 500000);
        $sv2 = Service::updateOrCreate(['name' => 'Cắt Tỉa Full Option'], ['description' => 'Tắm + Cắt tỉa tạo kiểu...', 'image' => '/images/cattia.jpg', 'duration_minutes' => 120, 'type' => 'grooming']);
        $this->createPrice($sv2->id, 0, 5, 350000); $this->createPrice($sv2->id, 5.1, 10, 500000); $this->createPrice($sv2->id, 10.1, 20, 700000); $this->createPrice($sv2->id, 20.1, 40, 1000000);
        $sv3 = Service::updateOrCreate(['name' => 'Khách Sạn 5 Sao'], ['description' => 'Dịch vụ lưu trú trọn gói 24 giờ...', 'image' => '/images/hotel.jpg', 'duration_minutes' => 1440, 'type' => 'boarding']);
        $this->createPrice($sv3->id, 0, 10, 200000); $this->createPrice($sv3->id, 10.1, 30, 350000);
        $sv4 = Service::updateOrCreate(['name' => 'Nhuộm Lông Sành Điệu'], ['description' => 'Nhuộm tai, đuôi hoặc tạo hình nghệ thuật...', 'image' => '/images/nhuom.jpg', 'duration_minutes' => 90, 'type' => 'styling']);
        $this->createPrice($sv4->id, 0, 10, 500000); $this->createPrice($sv4->id, 10.1, 30, 800000);
        $sv5 = Service::updateOrCreate(['name' => 'Khám Sức Khỏe Tổng Quát'], ['description' => 'Kiểm tra tổng thể...', 'image' => '/images/default.jpg', 'duration_minutes' => 30, 'type' => 'vet_exam']);
        $this->createPrice($sv5->id, 0, 999, 100000);
        echo "✅ Dịch vụ & Bảng giá: Xong.\n";


        // ---------------------------------------------------------
        // 3. TẠO ADMIN & STAFF & BÁC SĨ & KHÁCH HÀNG
        // ---------------------------------------------------------

        // Admin (ID 1)
        User::firstOrCreate(['email' => 'admin@spa.com'], ['name' => 'Admin Quản Lý', 'phone' => '0999999999', 'password' => Hash::make('password'), 'role' => 'admin', 'avatar' => 'https://ui-avatars.com/api/?name=Admin&background=0D8ABC&color=fff']);

        // Bác sĩ (ID 2)
        $vet = User::firstOrCreate(['email' => 'vet@spa.com'], ['name' => 'Bác Sĩ Minh', 'phone' => '0999888777', 'password' => Hash::make('password'), 'role' => 'vet', 'fixed_salary' => 15000000, 'avatar' => 'https://ui-avatars.com/api/?name=Minh&background=B8860B&color=fff']);
        
        // Lễ Tân chuyên biệt (Staff ID đầu tiên - Sẽ có ID 3 nếu DB sạch)
        $receptionist = User::firstOrCreate(
            ['email' => 'receptionist@spa.com'],
            [
                'name' => 'Lễ Tân Lan Phương',
                'phone' => '0888888889',
                'password' => Hash::make('password'),
                'role' => 'staff',
                'hourly_rate' => 60000, 
                'commission_rate' => 0.05,
                'fixed_salary' => 8000000,
                'avatar' => 'https://ui-avatars.com/api/?name=Lan+Phuong&background=008080&color=fff'
            ]
        );


        // Tạo 5 Stylist (Sau Lễ tân)
        $staffNames = ['Tuấn Anh', 'Mỹ Hạnh', 'Quốc Bảo', 'Thùy Linh', 'Hoàng Nam'];
        foreach ($staffNames as $index => $name) {
            User::firstOrCreate(
                ['email' => 'staff' . ($index + 1) . '@spa.com'],
                [
                    'name' => 'Stylist ' . $name,
                    'phone' => '088888888' . $index,
                    'password' => Hash::make('password'),
                    'role' => 'staff',
                    'hourly_rate' => 60000, 
                    'commission_rate' => 0.15, 
                    'fixed_salary' => 6000000,
                    'avatar' => 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random'
                ]
            );
        }
        
        // Khách VIP: Chị Lan
        $lan = User::firstOrCreate(['email' => 'lan@gmail.com'], ['name' => 'Chị Lan Khách Hàng', 'phone' => '0909090909', 'password' => Hash::make('password'), 'role' => 'customer', 'avatar' => 'https://ui-avatars.com/api/?name=Lan&background=FFC0CB&color=000']);
        
        // Tạo Pet cho Lan
        $milo = Pet::firstOrCreate(['user_id' => $lan->id, 'name' => 'Milo'], ['species' => 'dog', 'breed' => 'Poodle', 'weight' => 4.5, 'age_month' => 24, 'photo' => 'https://placedog.net/500']);
        $bull = Pet::firstOrCreate(['user_id' => $lan->id, 'name' => 'Bull'], ['species' => 'dog', 'breed' => 'Bulldog', 'weight' => 25.0, 'age_month' => 36, 'photo' => 'https://placedog.net/501']);
        echo "✅ Nhân viên, Bác sĩ & Khách hàng: Xong.\n";


        // ---------------------------------------------------------
        // 4. LIÊN KẾT TAGS VÀO PETS (giữ nguyên)
        // ---------------------------------------------------------
        if ($milo) { $milo->tags()->sync([$tagIds['Hiền lành'], $tagIds['Ham ăn']]); }
        if ($bull) { $bull->tags()->sync([$tagIds['Hay cắn'], $tagIds['Tăng động'], $tagIds['Dị ứng da']]); }
        echo "✅ Tags đã được liên kết với Pet mẫu.\n";
        
        
        // ---------------------------------------------------------
        // 5. TẠO BOOKING MẪU VÀ LUỒNG VET (MỚI)
        // ---------------------------------------------------------
        
        // Lấy Lễ Tân Lan Phương để gán cho các booking cần Check-in
        $receptionistUser = User::where('email', 'receptionist@spa.com')->first();
        
        // Booking A: Khám (Kích hoạt Vet Flow) - 9h sáng hôm nay
        $timeA = Carbon::now()->setTime(9, 0, 0);
        $bookingA = $this->createBooking($lan->id, $bull->id, $sv5->id, 100000, 'confirmed', $timeA, $receptionistUser->id);
        echo "✅ Booking Khám Bệnh (ID {$bookingA->id}) đã tạo lúc {$timeA->format('H:i')}.\n";
        
        // Booking B: Grooming Thường (Không có Vet Exam) - 10h sáng hôm nay
        $timeB = Carbon::now()->setTime(10, 0, 0);
        // Task này sẽ được gán cho Stylist Tuấn Anh (ID Staff tiếp theo) để Staff Tasks hoạt động
        $stylistTuấnAnh = User::where('name', 'Stylist Tuấn Anh')->first();
        $bookingB = $this->createBooking($lan->id, $milo->id, $sv2->id, 500000, 'confirmed', $timeB, $stylistTuấnAnh->id);
        echo "✅ Booking Grooming (ID {$bookingB->id}) đã tạo lúc {$timeB->format('H:i')}.\n";
        
        
        echo "🎉 SEEDING HOÀN TẤT! SẴN SÀNG CHẠY APP.\n";
    }

    /**
     * Helper tạo giá tiền nhanh gọn
     */
    private function createPrice($serviceId, $min, $max, $price) {
        ServicePrice::firstOrCreate(
            ['service_id' => $serviceId, 'min_weight' => $min, 'max_weight' => $max], 
            ['price' => $price]
        );
    }

    /**
     * Helper tạo Booking nhanh
     */
    private function createBooking($userId, $petId, $serviceId, $price, $status, $time, $stylistId) {
        
        $booking = Booking::create([
            'code' => 'BK-' . strtoupper(Str::random(5)),
            'user_id' => $userId,
            'pet_id' => $petId,
            'service_id' => $serviceId,
            'stylist_id' => $stylistId, 
            'booking_time' => $time,
            'status' => $status,
            'final_price' => $price,
            'customer_note' => 'Tạo tự động từ Seeder'
        ]);

        BookingLog::create([
            'booking_id' => $booking->id,
            'status' => $status,
            'message' => 'Cập nhật trạng thái: ' . $status,
            'created_at' => now()
        ]);
        
        return $booking;
    }
}