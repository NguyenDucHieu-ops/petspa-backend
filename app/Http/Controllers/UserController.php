<?php
// app/Http/Controllers/UserController.php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Booking; 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth; 
use App\Models\UserVoucher; 
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
class UserController extends Controller
{
    public function indexCustomers()
    {
        $customers = User::where('role', 'customer')
            ->select('id', 'name', 'phone', 'loyalty_points', 'avatar', 'email', 'birthday') // Thêm birthday
            ->get();
            
        return response()->json($customers);
    }

    public function getTopCustomers(Request $request)
    {
        $sortBy = $request->input('sort', 'revenue'); 
        $timeRange = $request->input('timeRange', 'month'); 
        $limit = $request->input('limit', 20);

        $query = User::where('role', 'customer');

        $bookingsStats = DB::table('bookings')
            ->select('user_id', 
                DB::raw('SUM(final_price) as period_revenue'), 
                DB::raw('COUNT(id) as period_bookings')
            )
            ->whereIn('status', ['finished', 'completed']); 

        if ($timeRange === 'month') {
            $bookingsStats->whereMonth('booking_time', Carbon::now()->month)
                          ->whereYear('booking_time', Carbon::now()->year);
        } elseif ($timeRange === 'year') {
            $bookingsStats->whereYear('booking_time', Carbon::now()->year);
        }

        $bookingsStats->groupBy('user_id');

        $query->joinSub($bookingsStats, 'stats', function ($join) {
            $join->on('users.id', '=', 'stats.user_id');
        });

        $query->select(
            'users.id', 
            'users.name', 
            'users.phone', 
            'users.customer_level', 
            'users.avatar',
            'users.email',
            'stats.period_revenue as total_spent', 
            'stats.period_bookings as total_bookings'
        );

        if ($sortBy === 'bookings') {
            $query->orderByDesc('total_bookings');
        } else {
            $query->orderByDesc('total_spent');
        }

        $customers = $query->take($limit)->get();

        $customers->transform(function($cust) {
            $cust->avg_spent = $cust->total_bookings > 0 
                ? round($cust->total_spent / $cust->total_bookings) 
                : 0;
            return $cust;
        });

        return response()->json($customers);
    }
    
    public function sendQuickReward(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id'
        ]);

        $user = User::find($request->user_id);

        $voucher = UserVoucher::create([
            'user_id' => $user->id,
            'code' => 'GIFT-' . strtoupper(Str::random(6)), 
            'name' => 'Quà Tri Ân Từ Admin',
            'discount_value' => 50000, 
            'min_order_value' => 100000, 
            'discount_type' => 'fixed',
            'expires_at' => now()->addDays(30), 
            'is_used' => false
        ]);

        return response()->json([
            'message' => "Đã gửi voucher 50k thành công cho khách {$user->name}!",
            'voucher' => $voucher
        ]);
    }

    public function storeNewDetailedCustomerFromPos(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:users,phone|max:15',
            'email' => 'required|email|unique:users,email|max:255', 
            'address' => 'nullable|string|max:255',
            'birthday' => 'nullable|date', // 👈 Thêm validate
        ]);
        
        try {
            $customer = User::create([
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'address' => $request->address,
                'birthday' => $request->birthday, // 👈 Lưu ngày sinh
                'password' => Hash::make(rand(10000000, 99999999)), 
                'role' => 'customer',
                'is_active' => 1,
                'loyalty_points' => 0,
                'lifetime_revenue' => 0,
                'customer_level' => 'Standard'
            ]);

            return response()->json([
                'message' => 'Tạo khách hàng mới thành công.',
                'customer' => $customer 
            ], 201);
        } catch (\Exception $e) {
            Log::error("POS Detailed Customer Creation Failed: " . $e->getMessage());
            return response()->json(['message' => 'Lỗi server khi tạo khách hàng.', 'error' => $e->getMessage()], 500); 
        }
    }

    // =========================================================
    // ADMIN QUẢN LÝ USER
    // =========================================================

    public function indexUsers()
    {
        $users = User::orderBy('created_at', 'desc')->get();
        return response()->json($users);
    }

    public function storeUser(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|unique:users,phone',
            'password' => 'required|min:6',
            'role' => 'required|in:admin,receptionist,staff,vet,customer',
            'birthday' => 'nullable|date', // 👈 Thêm
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'birthday' => $request->birthday, // 👈 Lưu
            'is_active' => true,
            'customer_level' => 'Standard'
        ]);

        return response()->json(['message' => 'Tạo tài khoản thành công!', 'user' => $user], 201);
    }

    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $id,
            'phone' => 'required|string|unique:users,phone,' . $id,
            'role' => 'required|in:admin,receptionist,staff,vet,customer',
            'birthday' => 'nullable|date', // 👈 Thêm
        ]);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->phone;
        $user->role = $request->role;
        $user->birthday = $request->birthday; // 👈 Lưu

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return response()->json(['message' => 'Cập nhật thành công!', 'user' => $user]);
    }

    public function destroyUser($id)
    {
        $user = User::findOrFail($id);
        
        if (Auth::id() == $id) {
            return response()->json(['message' => 'Không thể xóa chính mình!'], 400);
        }

        $user->delete();
        return response()->json(['message' => 'Đã xóa tài khoản!']);
    }

    public function showStylistDetail($id)
    {
        $stylist = User::with([
            'reviews.user',
            'reviews.booking.pet'
        ])
        ->withCount('reviews')
        ->whereIn('role', ['staff', 'vet'])
        ->findOrFail($id);

        $avgRating = $stylist->reviews()->avg('rating') ?? 5;
        $isVet = $stylist->role === 'vet';

        // 1. DATA CÂU NÓI (QUOTES) - Mỗi người 1 câu dựa trên ID
        $vetQuotes = [
            "Sức khỏe của các bé là sứ mệnh của tôi. Chẩn đoán chính xác, điều trị tận tâm.",
            "Y đức là gốc rễ. Tôi luôn nỗ lực để mang lại cuộc sống khỏe mạnh nhất cho thú cưng.",
            "Mỗi nhịp tim của thú cưng đều đáng trân trọng. Chúng tôi chăm sóc bằng cả chuyên môn và tình thương.",
            "Phòng bệnh hơn chữa bệnh. Hãy để tôi đồng hành cùng sự phát triển của bé cưng nhà bạn."
        ];

        $stylistQuotes = [
            "Cắt tỉa không chỉ là nghề, đó là nghệ thuật làm đẹp cho những người bạn bốn chân.",
            "Biến hóa phong cách, giúp các bé tỏa sáng rực rỡ nhất!",
            "Sự kiên nhẫn và tỉ mỉ tạo nên những tác phẩm grooming hoàn hảo.",
            "Thấy các bé xinh đẹp và vui vẻ sau khi spa là niềm hạnh phúc lớn nhất của tôi."
        ];

        // Lấy câu nói dựa trên ID (chia lấy dư để xoay vòng)
        $quote = $isVet 
            ? $vetQuotes[$id % count($vetQuotes)] 
            : $stylistQuotes[$id % count($stylistQuotes)];


        // 2. DATA BẰNG CẤP (CERTIFICATES) - Random nhẹ để khác nhau
        if ($isVet) {
            $pool = [
                'Bằng Bác sĩ Thú y - ĐH Nông Lâm (Giỏi)',
                'Chứng chỉ Phẫu thuật Ngoại khoa Thú nhỏ',
                'Chuyên khoa Da liễu & Dinh dưỡng',
                'Chứng nhận Chẩn đoán hình ảnh Quốc tế',
                'Thạc sĩ Y khoa Thú y',
                'Chứng chỉ Cấp cứu thú cưng 24/7'
            ];
        } else {
            $pool = [
                'Chứng chỉ Grooming Quốc tế Level 3',
                'Giải nhất cuộc thi Creative Dog Grooming 2023',
                '5 năm kinh nghiệm chăm sóc thú cưng',
                'Chuyên gia nhuộm màu nghệ thuật',
                'Chứng chỉ Spa & Massage thú cưng',
                'Giải Bàn Tay Vàng Grooming 2024'
            ];
        }
        // Lấy ngẫu nhiên 3 bằng cấp từ kho, nhưng seed theo ID để cố định kết quả cho từng user
        srand($id); 
        $certificates = collect($pool)->random(3)->values()->all();


        // 3. DATA ẢNH PORTFOLIO (Khám vs Cắt tỉa)
        if ($isVet) {
            // Ảnh bác sĩ khám bệnh (Thêm nhiều ảnh khác nhau vào đây)
            $imgPool = [
                'https://images.unsplash.com/photo-1628009368231-760335298025?q=80&w=600', // Khám tai
                'https://images.unsplash.com/photo-1576201836106-db1758fd1c97?q=80&w=600', // Ống nghe
                'https://images.unsplash.com/photo-1599443015574-be5fe8a05783?q=80&w=600', // Mèo khám
                'https://images.unsplash.com/photo-1584036561566-b470249c4fba?q=80&w=600', // Phòng khám
                'https://images.unsplash.com/photo-1532938911079-1b06ac7ceec7?q=80&w=600'  // Bác sĩ cười
            ];
        } else {
            // Ảnh cắt tỉa đẹp
            $imgPool = [
                'https://images.unsplash.com/photo-1516734212186-a967f81ad0d7?q=80&w=600',
                'https://images.unsplash.com/photo-1597633425046-08f5110420b5?q=80&w=600',
                'https://images.unsplash.com/photo-1537151608828-ea2b11777ee8?q=80&w=600',
                'https://images.unsplash.com/photo-1583511655826-05700d52f4d9?q=80&w=600',
                'https://images.unsplash.com/photo-1591852662647-37a2e7280a74?q=80&w=600'
            ];
        }
        // Lấy 4 ảnh
        $portfolio = collect($imgPool)->random(4)->values()->all();
        srand(); // Reset random

        return response()->json([
            'data' => $stylist,
            'average_rating' => round($avgRating, 1),
            'certificates' => $certificates,
            'quote' => $quote, // Gửi câu nói xuống
            'portfolio' => $portfolio
        ]);
    }

    public function refreshCustomerLevels()
    {
        $customers = User::where('role', 'customer')->get();
        $count = 0;

        foreach ($customers as $user) {
            $realRevenue = Booking::where('user_id', $user->id)
                ->whereIn('status', ['finished', 'completed'])
                ->sum('final_price');

            $user->lifetime_revenue = $realRevenue;
            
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
            
            $user->save();
            $count++;
        }

        return response()->json([
            'message' => "Đã đồng bộ lại dữ liệu cho {$count} khách hàng! Số liệu 'Chị Lan' giờ sẽ khớp.",
            'updated_count' => $count
        ]);
        
    }
public function updatePassword(Request $request)
{
    $request->validate([
        'current_password' => 'required',
        'new_password'     => 'required|string|min:6|confirmed',
    ]);

    /** @var \App\Models\User $user */ // 👈 Dòng này cực quan trọng để sửa lỗi 'save'
    $user = Auth::user();

    // 1. Kiểm tra mật khẩu cũ
    if (!Hash::check($request->current_password, $user->password)) {
        return response()->json([
            'message' => 'Mật khẩu hiện tại không đúng!'
        ], 422);
    }

    // 2. Cập nhật mật khẩu mới
    $user->password = Hash::make($request->new_password);
    
    // Bây giờ hàm save() chắc chắn sẽ chạy được
    $user->save(); 

    return response()->json(['message' => 'Đổi mật khẩu thành công!']);
}
public function changePassword(Request $request)
{
    // Validate dữ liệu gửi lên
    $request->validate([
        'current_password' => 'required',
        'new_password'     => 'required|string|min:6|confirmed',
    ]);

    /** @var \App\Models\User $user */
    $user = Auth::user();

    // Kiểm tra mật khẩu cũ có khớp với mật khẩu trong Database không
    if (!Hash::check($request->current_password, $user->password)) {
        return response()->json([
            'message' => 'Mật khẩu hiện tại không chính xác.'
        ], 422);
    }

    // Mã hóa và lưu mật khẩu mới
    $user->password = Hash::make($request->new_password);
    
    // Lưu vào database
    $user->save();

    return response()->json([
        'message' => 'Đổi mật khẩu thành công!'
    ]);
}
public function checkBirthdayDiscount(Request $request)
{
    /** @var \App\Models\User $user */
    $user = $request->user();
    
    if (!$user || !$user->birthday) {
        return response()->json(['is_birthday' => false, 'discount_percent' => 0]);
    }

    $today = now()->format('m-d');
    $userBirthday = Carbon::parse($user->birthday)->format('m-d');

    if ($today === $userBirthday) {
        return response()->json([
            'is_birthday' => true,
            'discount_percent' => 5, // Giảm 5% cho tất cả dịch vụ
            'message' => "Chúc mừng sinh nhật! Bạn được giảm thêm 5% cho đơn hàng hôm nay."
        ]);
    }

    return response()->json(['is_birthday' => false, 'discount_percent' => 0]);
}
}