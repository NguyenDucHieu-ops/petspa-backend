<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 10px; }
        .header { background-color: #4f46e5; color: white; padding: 15px; text-align: center; border-radius: 10px 10px 0 0; }
        .info { background-color: #f3f4f6; padding: 15px; border-radius: 8px; margin: 20px 0; }
        .footer { text-align: center; font-size: 12px; color: #777; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>🎉 ĐẶT LỊCH THÀNH CÔNG!</h2>
        </div>
        <p>Xin chào <strong>{{ $booking->user->name }}</strong>,</p>
        <p>PetSpa đã nhận được lịch hẹn của bạn. Dưới đây là thông tin chi tiết:</p>
        
        <div class="info">
            <p><strong>🔖 Mã đặt lịch:</strong> {{ $booking->code }}</p>
            <p><strong>🐶 Bé cưng:</strong> {{ $booking->pet->name }}</p>
            <p><strong>✂️ Dịch vụ:</strong> {{ $booking->service->name }}</p>
            <p><strong>⏰ Thời gian:</strong> {{ \Carbon\Carbon::parse($booking->booking_time)->format('H:i - d/m/Y') }}</p>
        </div>

        <p>Vui lòng đến sớm 10 phút để được phục vụ tốt nhất nhé!</p>
        <hr>
        <p><i>Nếu bạn muốn thay đổi lịch, vui lòng chat với Luna để được hỗ trợ.</i></p>
        
        <div class="footer">
            PetSpa System - Chăm sóc thú cưng bằng cả trái tim ❤️
        </div>
    </div>
</body>
</html>