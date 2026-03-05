<?php
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PetController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\SpaOperationController; 
use App\Http\Controllers\StaffTaskController; 
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ChatController; 
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController; 
use App\Http\Controllers\Api\NotificationController; 
use App\Http\Controllers\Api\VetPrescriptionController; 
use App\Http\Controllers\StaffScheduleController;
use App\Http\Controllers\VnPayController;
use App\Http\Controllers\LoyaltyController;
use App\Http\Controllers\Api\AiToolController; 
use App\Http\Controllers\Api\HealthRecordController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\EventController; 
use App\Http\Controllers\RewardController;
use App\Http\Controllers\PostController; // Controller Blog/Tin tức
 Route::get('/check-gemini-models', function () {
    $apiKey = env('GEMINI_API_KEY');
    
    if (!$apiKey) {
        return response()->json(['error' => 'Chưa có API Key trong file .env'], 500);
    }

    // Gọi API liệt kê danh sách Model
    try {
        $response = Http::withoutVerifying()->get("https://generativelanguage.googleapis.com/v1beta/models?key={$apiKey}");
        
        if ($response->failed()) {
            return response()->json(['error' => $response->json()], $response->status());
        }

        $data = $response->json();
        
        // Lọc ra chỉ lấy tên các model để bạn dễ nhìn
        $models = collect($data['models'] ?? [])
            ->filter(fn($m) => str_contains($m['name'], 'gemini')) // Chỉ lấy gemini
            ->map(fn($m) => [
                'name' => str_replace('models/', '', $m['name']), // Tên rút gọn (dùng để điền vào code)
                'full_name' => $m['name'],
                'methods' => $m['supportedGenerationMethods']
            ])
            ->values();

        return response()->json([
            'message' => 'Dưới đây là danh sách Model mà Key của bạn dùng được:',
            'available_models' => $models
        ]);

    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
});
/* ===================================================================================
   🌍 KHU VỰC CÔNG KHAI (KHÔNG CẦN ĐĂNG NHẬP)
=================================================================================== */
Route::post('/forgot-password', [AuthController::class, 'sendResetOtp']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/reset-password', [AuthController::class, 'resetPasswordWithOtp']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->name('login');

// Dịch vụ
Route::get('/services', [ServiceController::class, 'index']); 
Route::get('/services/{id}', [ServiceController::class, 'show']); 

// Stylist/Bác sĩ
Route::get('/stylists', function () { 
    return \App\Models\User::whereIn('role', ['staff', 'vet'])->get(['id', 'name', 'avatar', 'role']);
});
Route::get('/stylists/{id}', [UserController::class, 'showStylistDetail']);

// Tiện ích & Blog công khai
Route::get('/reviews', [ReviewController::class, 'index']);
Route::get('/vnpay/return', [VnPayController::class, 'return']);
Route::post('/vnpay/ipn', [VnPayController::class, 'ipn']);
Route::get('/team-details', [ReportController::class, 'getOurTeam']);
Route::post('/contacts', [ContactController::class, 'store']);
Route::get('/active-event', [EventController::class, 'getActiveEvent']); 

// 👇 API Blog Public
Route::get('/posts', [PostController::class, 'index']);
Route::get('/posts/{id}', [PostController::class, 'show']);


/* ===================================================================================
   🔒 KHU VỰC ĐÃ ĐĂNG NHẬP (CHUNG CHO KHÁCH & NHÂN VIÊN)
=================================================================================== */
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/user/change-password', [UserController::class, 'changePassword']);
    Route::put('/update-profile', [AuthController::class, 'updateProfile']); 

    // --- Pet & Booking ---
    Route::get('/my-pets', [PetController::class, 'index']); 
    Route::apiResource('pets', PetController::class);
    Route::get('/pet-tags', [PetController::class, 'getAvailableTags']); 
Route::get('/service-reminders', [PetController::class, 'getServiceReminders']);
    Route::post('/calculate-price', [BookingController::class, 'calculatePrice']); 
    Route::get('/slots-check', [BookingController::class, 'checkAvailability']);
    Route::post('/bookings', [BookingController::class, 'store']); 
    Route::get('/my-bookings', [BookingController::class, 'index'])->name('my-history');
    Route::get('/bookings/{id}', [BookingController::class, 'show']);
    
    // --- Chat & Review ---
    Route::get('/messages', [ChatController::class, 'index']);
    Route::post('/messages', [ChatController::class, 'store']);
    Route::post('/reviews', [ReviewController::class, 'store']);
    
    // --- Loyalty & Rewards ---
    Route::get('/client/loyalty-info', [LoyaltyController::class, 'getUserLoyaltyInfo']);
    Route::post('/game/play', [EventController::class, 'playGame']);
    Route::get('/my-vouchers', [EventController::class, 'getMyVouchers']);
    Route::get('/rewards', [RewardController::class, 'index']);
    Route::post('/rewards/redeem', [RewardController::class, 'redeem']);

    // --- Notification ---
    Route::get('/user/notifications', [NotificationController::class, 'index']);
    Route::get('/user/notifications/latest', [NotificationController::class, 'getLatest']);
    Route::post('/user/notifications/mark-as-read', [NotificationController::class, 'markAsRead']);
    Route::patch('/user/notifications/{id}/read', [NotificationController::class, 'markOneAsRead']);

    // --- Staff Schedule (Đăng ký lịch) ---
    Route::get('/staff/my-schedules', [StaffScheduleController::class, 'mySchedules']);
    Route::post('/staff/register-schedule', [StaffScheduleController::class, 'register']);
    Route::get('/staff/today-schedules', [StaffScheduleController::class, 'getTodaySchedules']);

    // --- Health Record ---
    Route::get('/pets/{id}/health-records', [HealthRecordController::class, 'getPetHistory']);
    Route::post('/health-records', [HealthRecordController::class, 'store']); 
    Route::delete('/health-records/{id}', [HealthRecordController::class, 'destroy']);
    Route::get('/pets/{id}/health-records/export', [HealthRecordController::class, 'exportPdf']);
});


/* ===================================================================================
   🚀 KHU VỰC QUẢN TRỊ & NHÂN VIÊN (ADMIN, STAFF, VET, RECEPTIONIST)
=================================================================================== */
Route::middleware(['auth:sanctum', 'role:admin|receptionist|staff|vet'])->group(function () {
    Route::get('/admin/pets', [PetController::class, 'indexAdmin']); 
});



/* QUẢN LÝ LIÊN HỆ */
Route::middleware(['auth:sanctum', 'role:admin|receptionist|staff'])->group(function () {
    Route::get('/admin/contacts', [ContactController::class, 'index']);
    Route::post('/admin/contacts/{id}/reply', [ContactController::class, 'reply']);
    Route::delete('/admin/contacts/{id}', [ContactController::class, 'destroy']); 
});

/* VẬN HÀNH (POS, Check-in, Lễ tân) */
Route::middleware(['auth:sanctum', 'role:admin|receptionist|staff'])->group(function () {
    Route::get('/reception/tasks', [SpaOperationController::class, 'getReceptionTasks']);
    Route::get('/reception/search-task', [SpaOperationController::class, 'searchTask']);
    Route::patch('/reception/tasks/{id}/check-in', [SpaOperationController::class, 'checkInBooking']);
    
    Route::post('/vnpay/create', [BookingController::class, 'createPayment']); 
    Route::patch('/bookings/{id}/assign', [BookingController::class, 'assignStaff']);
    Route::get('/bookings/unassigned', [BookingController::class, 'indexUnassignedBookings']);
    Route::patch('/bookings/{id}/status', [BookingController::class, 'updateStatus']); 
    
    Route::get('/staff/customers', [UserController::class, 'indexCustomers']); 
    Route::get('/customers', [UserController::class, 'indexCustomers']); 
    
    Route::post('/customers/create-pos', [UserController::class, 'storeNewCustomerFromPos']);
    Route::post('/staff/customers/create-detailed-pos', [UserController::class, 'storeNewDetailedCustomerFromPos']);
    Route::post('/admin/bookings/store-pos', [BookingController::class, 'storePos']);

    Route::get('/admin/top-customers', [UserController::class, 'getTopCustomers']);
    Route::post('/admin/send-reward', [UserController::class, 'sendQuickReward']);
    Route::get('/admin/refresh-levels', [UserController::class, 'refreshCustomerLevels']); 
});

/* CHUYÊN MÔN (Staff & Vet) */
Route::middleware(['auth:sanctum', 'role:staff|vet|admin|receptionist'])->prefix('staff')->group(function () {
    Route::get('/tasks', [StaffTaskController::class, 'getWeeklyTasks']); 
    Route::get('/tasks/{id}', [StaffTaskController::class, 'getTaskDetail']);
    Route::patch('/tasks/{id}/start', [StaffTaskController::class, 'startService']); 
    Route::patch('/tasks/{id}/status', [StaffTaskController::class, 'updateStatus']); 
    Route::post('/tasks/{id}/notes', [StaffTaskController::class, 'storeNote']);
    
    Route::get('/attendance/status', [SpaOperationController::class, 'attendanceStatus']);
    Route::post('/check-in', [SpaOperationController::class, 'checkIn']); 
    Route::post('/check-out', [SpaOperationController::class, 'checkOut']); 
});

/* BÁC SĨ (Kê đơn) */
Route::middleware(['auth:sanctum', 'role:vet|admin'])->prefix('vet')->group(function () {
    Route::post('/tasks/{booking}/prescription', [VetPrescriptionController::class, 'storePrescription']);
});

/* ===================================================================================
   👑 KHU VỰC ADMIN CAO CẤP (QUẢN TRỊ HỆ THỐNG)
=================================================================================== */
Route::middleware(['auth:sanctum', 'role:admin|receptionist|staff'])->group(function () {
    Route::get('/admin/conversations', [ChatController::class, 'conversations']);
    
    // Quản lý Dịch vụ
    Route::post('/services', [ServiceController::class, 'store']); 
    Route::match(['put', 'post'], '/services/{id}', [ServiceController::class, 'update']); 
    Route::delete('/services/{id}', [ServiceController::class, 'destroy']); 

    // Dashboard & Báo cáo
    Route::get('/admin/dashboard-stats', [DashboardController::class, 'index']);
    Route::get('/admin/dashboard-export', [DashboardController::class, 'exportReport']); // <-- Thêm dòng này
    Route::get('/admin/bookings', [BookingController::class, 'indexAll']); 
    
    // Báo cáo Lương (Payroll)
    Route::get('/admin/reports/payroll', [ReportController::class, 'getPayrollReport']);
    Route::get('/admin/reports/payroll/export', [ReportController::class, 'exportPayrollReport']);
    Route::get('/admin/reports/top-staff', [ReportController::class, 'getTopStaff']);
    Route::get('/admin/attendance/history', [ReportController::class, 'getAttendanceHistory']); 

    // Quản lý lịch làm việc
    Route::get('/admin/schedule-requests', [StaffScheduleController::class, 'indexRequests']);
    Route::get('/admin/all-schedules', [StaffScheduleController::class, 'getAllSchedules']);
    Route::get('/admin/master-calendar', [StaffScheduleController::class, 'getMasterCalendar']); 
    Route::patch('/admin/schedule-requests/{id}', [StaffScheduleController::class, 'updateStatus']);
    Route::apiResource('admin/schedules', StaffScheduleController::class)->only(['store', 'destroy']); 

    // 👇 QUẢN LÝ BLOG / BÀI VIẾT (ĐÃ FIX LỖI UPDATE ẢNH 405)
    Route::post('/admin/posts', [PostController::class, 'store']);
    Route::post('/admin/posts/{id}', [PostController::class, 'update']); // Dùng POST để handle file tốt hơn
    Route::delete('/admin/posts/{id}', [PostController::class, 'destroy']);
    
    // 👇 NHÓM CHỈ ADMIN MỚI ĐƯỢC VÀO
    Route::middleware('role:admin')->group(function () {
        // Quản lý Users
        Route::get('/admin/users', [UserController::class, 'indexUsers']);
        Route::post('/admin/users', [UserController::class, 'storeUser']);
        Route::put('/admin/users/{id}', [UserController::class, 'updateUser']);
        Route::delete('/admin/users/{id}', [UserController::class, 'destroyUser']);

        // Route Quản lý Sự kiện (Events)
        Route::get('/admin/events', [EventController::class, 'index']);
        Route::post('/admin/events', [EventController::class, 'store']);
        Route::post('/admin/events/{id}/toggle', [EventController::class, 'toggleStatus']);
    });

});