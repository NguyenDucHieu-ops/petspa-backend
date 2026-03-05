<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Routing\Controller as BaseController;
use App\Models\Booking; 
use App\Models\BookingLog; 

class VnPayController extends BaseController
{
    /**
     * Xử lý dữ liệu trả về từ VNPay (Redirect về Frontend)
     */
    public function return(Request $request)
    {
        $vnpHashSecret = config('vnpay.vnp_HashSecret');
        $frontendUrl = env('APP_FRONTEND_URL', 'http://localhost:5173/'); 

        $vnp_SecureHash = $request->get('vnp_SecureHash');
        $inputData = array();
        
        foreach ($request->all() as $key => $value) {
            if (substr($key, 0, 4) == "vnp_") {
                $inputData[$key] = $value;
            }
        }

        unset($inputData['vnp_SecureHash']);
        ksort($inputData);
        $i = 0;
        $hashData = "";
        foreach ($inputData as $key => $value) {
            $hashData .= urlencode($key) . "=" . urlencode($value);
            if ($i < count($inputData) - 1) {
                $hashData .= '&';
            }
            $i++;
        }

        $computedHash = hash_hmac('sha512', $hashData, $vnpHashSecret);

        if ($computedHash === $vnp_SecureHash) {
            $responseCode = $request->get('vnp_ResponseCode');
            $txnRef = $request->get('vnp_TxnRef'); 

            // --- 1. XỬ LÝ NẾU LÀ ĐƠN POS (TẠI QUẦY) ---
            if (str_starts_with($txnRef, 'POS-')) {
                $isSuccess = ($responseCode === '00');
                $message = $isSuccess ? "✅ THANH TOÁN THÀNH CÔNG!" : "❌ GIAO DỊCH ĐÃ HỦY / THẤT BẠI";
                $color = $isSuccess ? '#10B981' : '#EF4444';
                $subMsg = $isSuccess 
                    ? "Giao dịch đã được ghi nhận. Bạn có thể đóng cửa sổ này." 
                    : "Giao dịch chưa hoàn tất. Vui lòng đóng cửa sổ và thử lại trên màn hình POS.";

                // Nếu thành công thì update DB luôn tại đây (để POS check nhanh hơn đợi IPN)
                if ($isSuccess) {
                    $booking = Booking::where('code', $txnRef)->first();
                    if ($booking && ($booking->status === 'pending_payment' || $booking->status === 'pending')) {
                        $booking->status = 'booked'; 
                        $booking->save();
                        BookingLog::create([
                            'booking_id' => $booking->id,
                            'status' => 'booked',
                            'message' => 'Thanh toán VNPay (POS) thành công.',
                            'created_at' => now(),
                        ]);
                    }
                }

                // Trả về trang HTML thông báo đơn giản để đóng tab
                return response()->make("
                    <html>
                    <head>
                        <title>Kết quả thanh toán POS</title>
                        <meta charset='utf-8'>
                        <style>
                            body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; text-align: center; padding-top: 80px; background: #f9fafb; }
                            .card { background: white; padding: 50px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); display: inline-block; max-width: 500px; width: 90%; }
                            h1 { color: $color; margin-bottom: 16px; font-size: 24px; }
                            p { color: #4b5563; margin-bottom: 30px; line-height: 1.5; }
                            button { background: #1f2937; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: 600; transition: background 0.2s; }
                            button:hover { background: #111827; }
                        </style>
                    </head>
                    <body>
                        <div class='card'>
                            <h1>$message</h1>
                            <p>Mã đơn: <strong>$txnRef</strong><br>$subMsg</p>
                            <button onclick='window.close()'>Đóng cửa sổ này</button>
                        </div>
                    </body>
                    </html>
                ");
            }

            // --- 2. XỬ LÝ NẾU LÀ ĐƠN KHÁCH ĐẶT (ONLINE) ---
            if ($responseCode === '00') {
                $booking = Booking::where('code', $txnRef)->first();
                
                if ($booking && ($booking->status === 'pending_payment' || $booking->status === 'pending')) {
                    $booking->status = 'booked'; 
                    $booking->save();

                    BookingLog::create([
                        'booking_id' => $booking->id,
                        'status' => 'booked',
                        'message' => 'Thanh toán VNPay thành công. Luna đã nhận tiền, chờ Sen đưa bé đến!',
                        'created_at' => now(),
                    ]);
                }
                return redirect($frontendUrl . 'my-history?status=success&order_id=' . $txnRef);
            }
            
            // Khách hủy hoặc lỗi -> Về trang lịch sử báo lỗi
            return redirect($frontendUrl . 'my-history?status=failed&code=' . $responseCode . '&order_id=' . $txnRef);
        }

        // Sai chữ ký bảo mật
        return redirect($frontendUrl . 'my-history?status=error&message=checksum_mismatch');
    }

    /**
     * IPN handler: Xử lý thông báo từ Server VNPay (Giao tiếp Server-to-Server)
     */
    public function ipn(Request $request)
    {
        $vnpHashSecret = config('vnpay.vnp_HashSecret');
        $data = $request->all();
        $vnpSecureHash = $data['vnp_SecureHash'] ?? null;
        unset($data['vnp_SecureHash']);
        unset($data['vnp_SecureHashType']);
        ksort($data);
        $hashData = [];
        foreach ($data as $key => $value) {
            if ($value !== null && $value !== '') {
                $hashData[] = $key . '=' . $value;
            }
        }
        $hashString = implode('&', $hashData);
        $computedHash = hash_hmac('sha512', $hashString, $vnpHashSecret);

        if ($computedHash === $vnpSecureHash) {
            $txnRef = $request->get('vnp_TxnRef');
            $responseCode = $request->get('vnp_ResponseCode');
            $amount = $request->get('vnp_Amount') / 100;

            try {
                $booking = Booking::where('code', $txnRef)->first();

                if (!$booking) {
                    return response()->json(['RspCode' => '01', 'Message' => 'Order not found'], 200);
                }

                if ((int)$booking->final_price !== (int)$amount) {
                    return response()->json(['RspCode' => '04', 'Message' => 'Invalid amount'], 200);
                }
                
                if ($responseCode === '00') {
                    if ($booking->status === 'pending_payment' || $booking->status === 'pending') {
                        $booking->status = 'booked'; 
                        $booking->save();
                        
                        BookingLog::create([
                            'booking_id' => $booking->id,
                            'status' => 'booked',
                            'message' => 'Thanh toán VNPAY thành công xác nhận qua IPN.',
                        ]);
                        return response()->json(['RspCode' => '00', 'Message' => 'Success'], 200);
                    } else {
                        return response()->json(['RspCode' => '02', 'Message' => 'Order already confirmed'], 200);
                    }
                } else {
                    return response()->json(['RspCode' => '00', 'Message' => 'Transaction failed (IPN received)'], 200);
                }
            } catch (\Exception $e) {
                Log::error("VNPAY IPN processing error: " . $e->getMessage());
                return response()->json(['RspCode' => '99', 'Message' => 'Unknown error'], 200);
            }
        }
        return response('Checksum invalid', 400);
    }
}