<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Hồ Sơ Sức Khỏe - {{ $pet->name }}</title>
    <style>
        /* Cấu hình chung */
        body { 
            font-family: 'DejaVu Sans', sans-serif; 
            font-size: 13px; 
            color: #333; 
            line-height: 1.4;
        }
        
        /* Layout Header */
        .header-table { width: 100%; border-bottom: 2px solid #4f46e5; margin-bottom: 20px; padding-bottom: 10px; }
        .company-name { font-size: 24px; font-weight: bold; color: #4f46e5; text-transform: uppercase; }
        .company-info { font-size: 10px; color: #666; }
        .report-title { font-size: 16px; font-weight: bold; text-align: right; color: #333; }

        /* Khung thông tin (Giả lập thẻ Card) */
        .info-container {
            width: 100%;
            margin-bottom: 30px;
            background-color: #f9fafb;
            border-radius: 8px;
            padding: 15px;
            border: 1px solid #e5e7eb;
        }
        .info-table { width: 100%; }
        .info-label { font-size: 10px; text-transform: uppercase; color: #6b7280; font-weight: bold; margin-bottom: 2px; }
        .info-value { font-size: 14px; font-weight: bold; color: #111827; margin-bottom: 10px; }
        
        /* Ảnh đại diện */
        .pet-avatar {
            width: 80px; height: 80px; 
            border-radius: 50%; 
            background-color: #e5e7eb; 
            border: 3px solid #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            object-fit: cover;
        }

        /* Bảng dữ liệu chính */
        .data-table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 12px; }
        .data-table th { 
            background-color: #4f46e5; 
            color: #fff; 
            padding: 10px; 
            text-align: left; 
            font-weight: bold; 
            border: 1px solid #4338ca;
        }
        .data-table td { 
            padding: 10px; 
            border: 1px solid #e5e7eb; 
            vertical-align: top;
        }
        /* Zebra Striping: Màu xen kẽ cho dòng */
        .data-table tr:nth-child(even) { background-color: #f3f4f6; }

        /* Badges (Huy hiệu màu) */
        .badge {
            display: inline-block;
            padding: 3px 6px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
            color: white;
        }
        .badge-vaccine { background-color: #059669; } /* Xanh lá */
        .badge-checkup { background-color: #3b82f6; } /* Xanh dương */
        .badge-alert { 
            display: inline-block;
            margin-top: 4px;
            padding: 4px 8px;
            background-color: #fff7ed; 
            border: 1px solid #fdba74; 
            color: #c2410c; 
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
        }

        /* Footer */
        .footer {
            margin-top: 40px;
            padding-top: 10px;
            border-top: 1px solid #eee;
            text-align: center;
            font-size: 10px;
            color: #999;
        }
    </style>
</head>
<body>

    <table class="header-table">
        <tr>
            <td width="60%" style="border: none;">
                <div class="company-name">PetSpa System</div>
                <div class="company-info">
                    Địa chỉ: 123 Đường Thú Cưng, TP.HCM<br>
                    Hotline: 1900 1234 - Website: www.petspa.vn
                </div>
            </td>
            <td width="40%" style="border: none; text-align: right; vertical-align: bottom;">
                <div class="report-title">HỒ SƠ SỨC KHỎE ĐIỆN TỬ</div>
                <div style="font-size: 11px; color: #666;">Mã hồ sơ: #{{ $pet->id }}-{{ date('Y') }}</div>
            </td>
        </tr>
    </table>

    <div class="info-container">
        <table class="info-table">
            <tr>
                <td width="15%" style="border: none; vertical-align: middle;">
                    <div class="pet-avatar" style="text-align: center; line-height: 80px; color: #999; font-size: 30px;">
                        🐶
                    </div>
                </td>

                <td width="45%" style="border: none; padding-left: 15px;">
                    <div class="info-label">Thú cưng</div>
                    <div class="info-value" style="font-size: 18px; color: #4f46e5;">{{ $pet->name }}</div>
                    
                    <table style="width: 100%;">
                        <tr>
                            <td style="border: none; padding: 0; padding-bottom: 5px;">
                                <div class="info-label">Giống loài</div>
                                <div style="font-weight: bold;">{{ $pet->breed ?? 'Không rõ' }} ({{ $pet->species == 'dog' ? 'Chó' : 'Mèo' }})</div>
                            </td>
                            <td style="border: none; padding: 0; padding-bottom: 5px;">
                                <div class="info-label">Cân nặng</div>
                                <div style="font-weight: bold;">{{ $pet->weight }} kg</div>
                            </td>
                        </tr>
                    </table>
                </td>

                <td width="40%" style="border: none; border-left: 2px dashed #e5e7eb; padding-left: 20px;">
                    <div class="info-label">Chủ sở hữu</div>
                    @if($pet->user)
                        <div class="info-value">{{ $pet->user->name }}</div>
                        <div style="font-size: 12px;">📞 {{ $pet->user->phone }}</div>
                        <div style="font-size: 12px;">📧 {{ $pet->user->email ?? 'Chưa cập nhật email' }}</div>
                    @else
                        <div class="info-value" style="color: #999;">(Khách vãng lai)</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <h3 style="color: #333; margin-bottom: 10px; border-left: 4px solid #4f46e5; padding-left: 10px;">
        CHI TIẾT LỊCH SỬ KHÁM BỆNH
    </h3>
    
    <table class="data-table">
        <thead>
            <tr>
                <th width="12%">Ngày khám</th>
                <th width="10%">Cân nặng</th>
                <th width="20%">Tình trạng</th>
                <th width="25%">Dịch vụ / Vắc xin</th>
                <th>Ghi chú & Lịch hẹn</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $rec)
            <tr>
                <td style="text-align: center;">
                    <strong>{{ $rec->created_at->format('d/m') }}</strong><br>
                    <span style="font-size: 10px; color: #666;">{{ $rec->created_at->format('Y') }}</span>
                </td>
                <td style="text-align: center;">
                    @if($rec->weight > 0)
                        {{ $rec->weight }} kg
                    @else
                        -
                    @endif
                </td>
                <td>{{ $rec->condition }}</td>
                <td>
                    @if($rec->vaccine_name)
                        <span class="badge badge-vaccine">VACCINE</span><br>
                        <div style="margin-top: 4px; font-weight: bold;">{{ $rec->vaccine_name }}</div>
                    @else
                        <span class="badge badge-checkup">CHECK-UP</span>
                        <div style="margin-top: 4px;">Kiểm tra định kỳ</div>
                    @endif
                </td>
                <td>
                    <div style="margin-bottom: 5px;">{{ $rec->notes }}</div>
                    
                    @if($rec->next_vaccine_date)
                        <div class="badge-alert">
                            📅 Tái chủng: {{ date('d/m/Y', strtotime($rec->next_vaccine_date)) }}
                        </div>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" style="text-align: center; padding: 20px; color: #999; font-style: italic;">
                    Chưa có lịch sử khám bệnh nào được ghi nhận.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>Phiếu này được xuất tự động từ hệ thống PetSpa Management.</p>
        <p>Ngày xuất phiếu: {{ date('d/m/Y H:i') }} | Người xuất: {{ auth()->user()->name ?? 'Hệ thống' }}</p>
        <br>
        <div style="font-weight: bold; font-size: 14px; letter-spacing: 2px;">CẢM ƠN QUÝ KHÁCH ĐÃ TIN TƯỞNG! ❤️</div>
    </div>

</body>
</html>