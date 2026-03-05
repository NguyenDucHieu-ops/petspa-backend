<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; background-color: #f4f4f4; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .header { background-color: #ef4444; padding: 20px; text-align: center; color: #ffffff; }
        .content { padding: 30px; color: #333333; line-height: 1.6; }
        .reason-box { background-color: #fef2f2; border: 1px dashed #ef4444; padding: 15px; margin: 20px 0; color: #b91c1c; font-weight: bold; text-align: center;}
        .footer { background-color: #333; color: #eee; text-align: center; padding: 15px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚫 THÔNG BÁO HỦY LỊCH</h1>
        </div>
        <div class="content">
            <p>Xin chào <strong>{{ $booking->user->name }}</strong>,</p>
            <p>Rất tiếc, lịch hẹn <strong>#{{ $booking->code }}</strong> của bạn đã bị hủy.</p>

            <div class="reason-box">
                Lý do: {{ $booking->note ?? 'Khách hàng yêu cầu hủy / Quá giờ hẹn' }}
            </div>

            <p><strong>Chi tiết lịch đã hủy:</strong></p>
            <ul>
                <li><strong>Thú cưng:</strong> {{ $booking->pet->name }}</li>
                <li><strong>Thời gian hẹn:</strong> {{ $booking->booking_time->format('H:i - d/m/Y') }}</li>
            </ul>

            <p>Nếu đây là nhầm lẫn hoặc bạn muốn đặt lại lịch mới, vui lòng truy cập website hoặc liên hệ hotline.</p>
        </div>
        <div class="footer">
            &copy; 2026 PetSpa System. All rights reserved.
        </div>
    </div>
</body>
</html>