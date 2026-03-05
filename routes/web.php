<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Http; // Thêm cái này để gọi API Google
use App\Http\Controllers\VnPayController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/vnpay/return', [VnPayController::class, 'return']);

// --- ROUTE KIỂM TRA DANH SÁCH MODEL (Dùng xong xóa sau) ---
Route::get('/check-ai', function () {
    $apiKey = env('GEMINI_API_KEY');
    
    if (!$apiKey) {
        return response()->json([
            'error' => 'Chưa tìm thấy GEMINI_API_KEY trong file .env. Hãy kiểm tra lại!',
            'tip' => 'Nhớ chạy php artisan config:clear sau khi sửa .env'
        ], 500);
    }

    // Gọi lên Google hỏi xem tao được dùng những con nào
    $response = Http::get("https://generativelanguage.googleapis.com/v1beta/models?key={$apiKey}");
    
    return $response->json();
});