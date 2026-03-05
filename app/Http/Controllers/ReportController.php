<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\StaffAttendance;
use App\Models\User;
use App\Models\Review;
use Illuminate\Http\Request;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    // === CẤU HÌNH LƯƠNG & CÔNG ===
    private const FIXED_SALARY_VET = 15000000;
    private const FIXED_SALARY_STAFF = 8000000;
    private const FIXED_SALARY_RECEPTIONIST = 7000000;
    private const HOURLY_RATE_DEFAULT = 60000;
    
    // Chuẩn công: 26 ngày * 8 tiếng = 208 giờ
    private const STANDARD_HOURS = 208; 
    private const OT_MULTIPLIER = 1.5; // Hệ số lương tăng ca
    
    // Hoa hồng & Thưởng phạt
    private const COMMISSION_RATE = 0.15; // 15%
    private const BONUS_5_STAR = 20000; 
    private const FINE_1_STAR = 50000; 

    // Hàm lấy danh sách bảng lương (Giữ nguyên logic cũ)
    public function getPayrollReport(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $startDate = Carbon::parse($request->start_date)->startOfDay();
        $endDate = Carbon::parse($request->end_date)->endOfDay(); 

        $staffUsers = User::whereIn('role', ['staff', 'vet', 'receptionist'])->get();
        $payrollData = [];

        foreach ($staffUsers as $staff) {
            // 1. TÍNH GIỜ LÀM THỰC TẾ
            $totalMinutes = StaffAttendance::where('user_id', $staff->id)
                ->whereBetween('date_worked', [$startDate, $endDate]) 
                ->sum('duration_minutes');
            $totalHours = round((float)$totalMinutes / 60, 2);

            // 2. XÁC ĐỊNH LƯƠNG CỨNG & ĐƠN GIÁ GIỜ
            $fixedSalary = $this->getFixedSalary($staff);
            $hourlyRate = (float)($staff->hourly_rate ?? self::HOURLY_RATE_DEFAULT);
            
            // 3. TÍNH LƯƠNG CƠ BẢN & OT
            $salaryBasic = 0;
            $otHours = 0;
            $otPay = 0;

            if ($fixedSalary > 0) {
                // Full-time
                $salaryBasic = $fixedSalary;
                if ($totalHours > self::STANDARD_HOURS) {
                    $otHours = $totalHours - self::STANDARD_HOURS;
                    $otPay = $otHours * $hourlyRate * self::OT_MULTIPLIER;
                }
            } else {
                // Part-time
                $salaryBasic = $totalHours * $hourlyRate;
            }

            // 4. DOANH THU & HOA HỒNG
            $completedBookings = Booking::where('stylist_id', $staff->id)
                ->whereIn('status', ['finished', 'completed'])
                ->whereBetween('updated_at', [$startDate, $endDate])
                ->get();

            $totalRevenue = $completedBookings->sum('final_price');
            $commissionRate = (float)($staff->commission_rate ?? self::COMMISSION_RATE);
            $commission = $totalRevenue * $commissionRate;

            // 5. THƯỞNG / PHẠT TỪ REVIEW
            $bookingIds = $completedBookings->pluck('id');
            $reviews = Review::whereIn('booking_id', $bookingIds)->get();

            $count5Star = $reviews->where('rating', 5)->count();
            $count1Star = $reviews->where('rating', 1)->count();

            $bonusReview = $count5Star * self::BONUS_5_STAR;
            $fineReview = $count1Star * self::FINE_1_STAR;

            // 6. TỔNG THỰC LĨNH
            $totalSalary = $salaryBasic + $otPay + $commission + $bonusReview - $fineReview;
            $totalSalary = max(0, $totalSalary);

            $payrollData[] = [
                'staff_id' => $staff->id,
                'staff_name' => $staff->name,
                'role' => $staff->role,
                'avatar' => $staff->avatar,
                
                'total_hours' => (string) $totalHours,
                'ot_hours' => (string) round($otHours, 2),
                
                'fixed_salary' => (int) round($salaryBasic),
                'ot_pay' => (int) round($otPay),
                'total_revenue' => (int) round($totalRevenue),
                'commission' => (int) round($commission),
                'bonus' => (int) $bonusReview,
                'fine' => (int) $fineReview,   
                
                'total_salary' => (int) round($totalSalary),

                'count_5_star' => $count5Star,
                'count_1_star' => $count1Star,
                'is_fulltime' => $fixedSalary > 0
            ];
        }

        usort($payrollData, fn($a, $b) => $b['total_salary'] <=> $a['total_salary']);

        return response()->json($payrollData);
    }
    

    // === HÀM XUẤT EXCEL MỚI (ĐÃ NÂNG CẤP GIAO DIỆN) ===
    public function exportPayrollReport(Request $request): StreamedResponse
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);
        
        // 1. Lấy dữ liệu (Tái sử dụng logic từ hàm getPayrollReport)
        // Lưu ý: getPayrollReport trả về JsonResponse, cần lấy content rồi decode
        $jsonData = $this->getPayrollReport($request)->content();
        $data = json_decode($jsonData, true);
        
        // 2. KHỞI TẠO EXCEL
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Bang Luong');

        // 3. HEADER (Dòng 1: Tiêu đề to)
        $sheet->mergeCells('A1:L1');
        $sheet->setCellValue('A1', 'BẢNG LƯƠNG NHÂN VIÊN PETSPA');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF4F46E5')); // Màu Indigo
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:L2');
        $startDateStr = Carbon::parse($request->start_date)->format('d/m/Y');
        $endDateStr = Carbon::parse($request->end_date)->format('d/m/Y');
        $sheet->setCellValue('A2', "Từ ngày: $startDateStr - Đến ngày: $endDateStr");
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // 4. HEADER TABLE (Dòng 4)
        $headers = [
            'ID', 'Tên nhân viên', 'Chức vụ', 
            'Tổng giờ', 'Giờ OT', 'Lương Cơ Bản', 'Tiền OT (x1.5)', 
            'Doanh thu', 'Hoa hồng', 'Thưởng', 'Phạt', 'THỰC LĨNH'
        ];
        $sheet->fromArray($headers, NULL, 'A4');

        // Style Header Table
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']], // Nền xanh Indigo
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ];
        $sheet->getStyle('A4:L4')->applyFromArray($headerStyle);
        $sheet->getRowDimension(4)->setRowHeight(30);

        // 5. ĐỔ DỮ LIỆU (Từ dòng 5)
        $row = 5;
        foreach ($data as $item) {
            $sheet->setCellValue('A' . $row, $item['staff_id']);
            $sheet->setCellValue('B' . $row, $item['staff_name']);
            $sheet->setCellValue('C' . $row, ucfirst($item['role']));
            $sheet->setCellValue('D' . $row, $item['total_hours']);
            $sheet->setCellValue('E' . $row, $item['ot_hours']);
            $sheet->setCellValue('F' . $row, $item['fixed_salary']);
            $sheet->setCellValue('G' . $row, $item['ot_pay']);
            $sheet->setCellValue('H' . $row, $item['total_revenue']);
            $sheet->setCellValue('I' . $row, $item['commission']);
            $sheet->setCellValue('J' . $row, $item['bonus']);
            $sheet->setCellValue('K' . $row, $item['fine']);
            $sheet->setCellValue('L' . $row, $item['total_salary']);

            // Style dòng chẵn/lẻ (Zebra striping)
            if ($row % 2 == 0) { 
                $sheet->getStyle('A' . $row . ':L' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF3F4F6');
            }
            $row++;
        }

        // 6. FORMAT CỘT TIỀN TỆ (F, G, H, I, J, K, L)
        $lastRow = $row - 1;
        // Định dạng số tiền: 1,000,000 đ
        $currencyFormat = '#,##0 "đ"'; 
        $sheet->getStyle('F5:L' . $lastRow)->getNumberFormat()->setFormatCode($currencyFormat);
        
        // In đậm cột Thực Lĩnh (Cột L)
        $sheet->getStyle('L5:L' . $lastRow)->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF059669')); // Màu xanh lá

        // 7. KẺ KHUNG VIỀN TOÀN BỘ BẢNG
        $sheet->getStyle('A4:L' . $lastRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        // 8. TỰ ĐỘNG CĂN CHỈNH ĐỘ RỘNG CỘT
        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        return new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment;filename="Bang_Luong_PetSpa.xlsx"',
        ]);
    }

    private function getFixedSalary($staff)
    {
        if ($staff->fixed_salary !== null) return (float)$staff->fixed_salary;
        
        if ($staff->role === 'vet') return self::FIXED_SALARY_VET;
        if ($staff->role === 'receptionist') return self::FIXED_SALARY_RECEPTIONIST;
        
        return self::FIXED_SALARY_STAFF;
    }

    // --- CÁC HÀM KHÁC (GIỮ NGUYÊN KHÔNG ĐỔI) ---

    public function getTopStaff(Request $request)
    {
        $month = (int)$request->input('month', Carbon::now()->month);
        $year = (int)$request->input('year', Carbon::now()->year);

        $currentMonth = Carbon::create($year, $month, 1);
        $lastMonth = $currentMonth->copy()->subMonth();

        $validStatuses = ['finished', 'completed'];

        $staffs = User::whereIn('role', ['staff', 'vet'])
            ->get()
            ->map(function ($staff) use ($currentMonth, $lastMonth, $validStatuses) {
                
                $currentRevenue = Booking::where('stylist_id', $staff->id)
                    ->whereIn('status', $validStatuses)
                    ->whereMonth('booking_time', $currentMonth->month)
                    ->whereYear('booking_time', $currentMonth->year)
                    ->sum('final_price');

                $prevRevenue = Booking::where('stylist_id', $staff->id)
                    ->whereIn('status', $validStatuses)
                    ->whereMonth('booking_time', $lastMonth->month)
                    ->whereYear('booking_time', $lastMonth->year)
                    ->sum('final_price');

                $growthRate = 0;
                if ($prevRevenue > 0) {
                    $growthRate = round((($currentRevenue - $prevRevenue) / $prevRevenue) * 100, 1);
                } elseif ($currentRevenue > 0) {
                    $growthRate = 100;
                }

                $reviewStats = DB::table('reviews')
                    ->join('bookings', 'reviews.booking_id', '=', 'bookings.id')
                    ->where('bookings.stylist_id', $staff->id)
                    ->select(
                        DB::raw('AVG(rating) as avg_rating'),
                        DB::raw('COUNT(reviews.id) as review_count')
                    )
                    ->first();

                $latestReview = DB::table('reviews')
                    ->join('bookings', 'reviews.booking_id', '=', 'bookings.id')
                    ->where('bookings.stylist_id', $staff->id)
                    ->select('reviews.comment')
                    ->orderBy('reviews.created_at', 'desc')
                    ->first();

                return [
                    'id' => $staff->id,
                    'name' => $staff->name,
                    'avatar' => $staff->avatar ? asset('storage/' . $staff->avatar) : null,
                    'role' => $staff->role,
                    'total_bookings' => Booking::where('stylist_id', $staff->id)
                        ->whereIn('status', $validStatuses)
                        ->whereMonth('booking_time', $currentMonth->month)
                        ->whereYear('booking_time', $currentMonth->year)
                        ->count(),
                    'total_revenue' => (int)$currentRevenue,
                    'growth_rate' => $growthRate,
                    'average_rating' => round($reviewStats->avg_rating, 1) ?: 5.0,
                    'total_reviews' => (int)$reviewStats->review_count ?: 0,
                    'latest_comment' => $latestReview ? $latestReview->comment : "Nhân viên tận tâm, chu đáo và rất yêu quý thú cưng."
                ];
            })
            ->sortByDesc('total_revenue')
            ->values();

        return response()->json([
            'month' => $month,
            'year' => $year,
            'data' => $staffs
        ]);
    }

    public function getOurTeam()
    {
        $staffs = User::whereIn('role', ['staff', 'vet'])
            ->where('is_active', 1)
            ->get()
            ->map(function ($staff) {
                $reviewStats = DB::table('reviews')
                    ->join('bookings', 'reviews.booking_id', '=', 'bookings.id')
                    ->where('bookings.stylist_id', $staff->id)
                    ->select(
                        DB::raw('AVG(rating) as avg_rating'),
                        DB::raw('COUNT(reviews.id) as review_count')
                    )
                    ->first();

                $latestReview = DB::table('reviews')
                    ->join('bookings', 'reviews.booking_id', '=', 'bookings.id')
                    ->where('bookings.stylist_id', $staff->id)
                    ->select('reviews.comment')
                    ->orderBy('reviews.created_at', 'desc')
                    ->first();

                return [
                    'id' => $staff->id,
                    'name' => $staff->name,
                    'role' => $staff->role,
                    'avatar' => $staff->avatar ? asset('storage/' . $staff->avatar) : null,
                    'average_rating' => round($reviewStats->avg_rating, 1) ?: 5.0,
                    'total_reviews' => (int)$reviewStats->review_count ?: 0,
                    'latest_comment' => $latestReview ? $latestReview->comment : "Nhân viên tận tâm, chu đáo và rất yêu quý thú cưng."
                ];
            });

        return response()->json($staffs);
    }

    public function getAttendanceHistory(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $query = StaffAttendance::with('user')
            ->whereDate('date_worked', '>=', $request->start_date)
            ->whereDate('date_worked', '<=', $request->end_date)
            ->whereNotNull('check_out_time');

        if ($request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        return response()->json($query->orderBy('date_worked', 'desc')->paginate(20));
    }
}