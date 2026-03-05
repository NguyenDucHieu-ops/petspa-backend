<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; background-color: #f4f4f4; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .header { background-color: #4f46e5; padding: 20px; text-align: center; color: #ffffff; }
        .content { padding: 30px; color: #333333; line-height: 1.6; }
        .info-box { background-color: #f8fafc; border-left: 5px solid #4f46e5; padding: 15px; margin: 20px 0; }
        .info-item { margin-bottom: 10px; }
        .footer { background-color: #333; color: #eee; text-align: center; padding: 15px; font-size: 12px; }
        .btn { display: inline-block; background-color: #4f46e5; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>⏰ NHẮC LỊCH HẸN</h1>
        </div>
        <div class="content">
            <p>Xin chào <strong>{{ $booking->user->name }}</strong>,</p>
            
            @if($type == '1h')
                <p>Chỉ còn <strong>1 tiếng nữa</strong> là đến giờ hẹn làm đẹp cho bé cưng rồi. Bạn nhớ chuẩn bị xuất phát nhé!</p>
            @else
                <p>Hệ thống nhắc bạn có một lịch hẹn vào <strong>ngày mai</strong>. Đừng quên nhé!</p>
            @endif

            <div class="info-box">
                <div class="info-item"><strong>🐶 Bé cưng:</strong> {{ $booking->pet->name }}</div>
                <div class="info-item"><strong>✂️ Dịch vụ:</strong> {{ $booking->service->name }}</div>
                <div class="info-item"><strong>🕒 Thời gian:</strong> {{ $booking->booking_time->format('H:i - d/m/Y') }}</div>
                <div class="info-item"><strong>📍 Địa chỉ:</strong> PetSpa Center - 123 Đường ABC</div>
            </div>

            <p>Chúng tôi đã chuẩn bị sẵn sàng để đón tiếp bé.</p>
            <center><a href="{{ url('/') }}" class="btn">Xem chi tiết lịch hẹn</a></center>
        </div>
        <div class="footer">
            &copy; 2026 PetSpa System. All rights reserved.
        </div>
    </div>
</body>
</html>