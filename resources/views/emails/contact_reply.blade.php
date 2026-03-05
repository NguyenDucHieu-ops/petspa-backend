<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phản hồi từ PetSpa</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f4f6; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;">

    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f3f4f6; padding: 40px 0;">
        <tr>
            <td align="center">
                <table border="0" cellpadding="0" cellspacing="0" width="600" style="background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);">
                    
                    <tr>
                        <td style="background-color: #4f46e5; text-align: center; padding: 0;">
                            <img src="https://images.unsplash.com/photo-1548199973-03cce0bbc87b?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&h=400&q=80" alt="PetSpa Header" style="width: 100%; height: 200px; object-fit: cover; display: block;">
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 40px 40px 20px 40px;">
                            <div style="text-align: center; margin-bottom: 30px;">
                                <h1 style="color: #4f46e5; margin: 0; font-size: 28px; font-weight: 800; letter-spacing: -0.5px;">PetSpa<span style="color: #333;">.</span></h1>
                                <p style="margin: 5px 0 0; color: #6b7280; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">Hệ thống chăm sóc thú cưng chuẩn 5 sao</p>
                            </div>

                            <p style="color: #111827; font-size: 18px; font-weight: 600; margin-bottom: 16px;">
                                Xin chào {{ $contact->name }} 👋,
                            </p>
                            
                            <p style="color: #374151; font-size: 16px; line-height: 1.6; margin-bottom: 24px;">
                                Cảm ơn bạn đã liên hệ với chúng tôi về chủ đề: <br>
                                <span style="display: inline-block; background-color: #e0e7ff; color: #4338ca; padding: 4px 12px; border-radius: 9999px; font-size: 14px; font-weight: 600; margin-top: 8px;">
                                    {{ $contact->topic }}
                                </span>
                            </p>

                            <div style="background-color: #f9fafb; border-left: 4px solid #4f46e5; padding: 20px; border-radius: 0 8px 8px 0; margin-bottom: 24px;">
                                <p style="margin: 0 0 10px; color: #4f46e5; font-size: 14px; font-weight: 700; text-transform: uppercase;">
                                    Phản hồi từ đội ngũ hỗ trợ:
                                </p>
                                <div style="color: #1f2937; font-size: 16px; line-height: 1.7;">
                                    {!! nl2br(e($replyContent)) !!}
                                </div>
                            </div>

                            @if($replyImage)
                                <div style="background-color: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 12px; padding: 12px 16px; margin-bottom: 24px; display: flex; align-items: center;">
                                    <span style="font-size: 20px; margin-right: 12px;">📎</span>
                                    <p style="margin: 0; color: #065f46; font-size: 14px;">
                                        <strong>Có ảnh đính kèm:</strong> Chúng tôi có gửi kèm hình ảnh chi tiết trong email này, bạn vui lòng kiểm tra nhé.
                                    </p>
                                </div>
                            @endif

                            <p style="color: #6b7280; font-size: 15px; line-height: 1.6;">
                                Nếu bạn cần hỗ trợ thêm, đừng ngần ngại trả lời email này hoặc liên hệ hotline. Chúc bạn và bé cưng một ngày tuyệt vời! ❤️
                            </p>

                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin-top: 30px;">
                                <tr>
                                    <td align="center">
                                        <a href="http://petspa.vn" target="_blank" style="background-color: #4f46e5; color: #ffffff; padding: 14px 32px; border-radius: 50px; text-decoration: none; font-weight: bold; font-size: 16px; display: inline-block; box-shadow: 0 4px 6px rgba(79, 70, 229, 0.4);">
                                            Truy cập Website PetSpa
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="background-color: #111827; padding: 30px 40px; text-align: center;">
                            <p style="color: #fff; font-size: 16px; font-weight: bold; margin: 0 0 10px;">PetSpa System</p>
                            <p style="color: #9ca3af; font-size: 13px; line-height: 1.6; margin: 0;">
                                📍 20 Tăng Nhơn Phú, Phước Long B, TP. Thủ Đức, TP.HCM<br>
                                📞 Hotline: 1900 888 888 &nbsp;|&nbsp; 📧 Email: help@petspa.vn
                            </p>
                            <div style="margin-top: 20px; border-top: 1px solid #374151; padding-top: 20px;">
                                <p style="color: #6b7280; font-size: 12px; margin: 0;">
                                    © {{ date('Y') }} PetSpa. All rights reserved.
                                </p>
                            </div>
                        </td>
                    </tr>
                </table>
                
                <table border="0" cellpadding="0" cellspacing="0" height="40"><tr><td></td></tr></table>
            </td>
        </tr>
    </table>

</body>
</html>