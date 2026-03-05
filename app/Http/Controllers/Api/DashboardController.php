<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    // =========================================================================
    // API LẤY SỐ LIỆU DASHBOARD (CÓ THÊM TOP 3 DỊCH VỤ)
    // =========================================================================
    public function index(Request $request)
    {
        // 1. Lấy khung thời gian
        $range = $this->getDateRange($request);
        $startDate = $range['start'];
        $endDate = $range['end'];
        $periodLabel = $range['label'];
        $groupBy = $range['group_by'];

        // 2. Tính doanh thu kỳ này
        $currentRevenue = Booking::whereBetween('booking_time', [$startDate, $endDate])
            ->whereIn('status', ['finished', 'completed'])
            ->sum('final_price');

        // 3. Tính % Tăng trưởng (So với kỳ trước)
        $previousStartDate = $startDate->copy()->subDays($startDate->diffInDays($endDate) + 1);
        $previousEndDate = $startDate->copy()->subSecond();
        
        $previousRevenue = Booking::whereBetween('booking_time', [$previousStartDate, $previousEndDate])
            ->whereIn('status', ['finished', 'completed'])
            ->sum('final_price');

        $growthPercent = 0;
        if ($previousRevenue > 0) {
            $growthPercent = (($currentRevenue - $previousRevenue) / $previousRevenue) * 100;
        } else if ($currentRevenue > 0) {
            $growthPercent = 100;
        }

        // 4. Các chỉ số thời gian thực
        $pendingCount = Booking::where('status', 'pending')->count();
        $staffBusy = Booking::whereIn('status', ['check_in', 'examining', 'processing', 'drying', 'finishing'])
            ->distinct('stylist_id')
            ->count();
        $staffTotal = User::whereIn('role', ['staff', 'vet'])->count();

        // 5. Biểu đồ & Top khách
        $chartData = $this->getChartData($startDate, $endDate, $groupBy);
        $topCustomers = $this->getTopCustomers($startDate, $endDate);

        // 6. 🔥 [MỚI] TÍNH TOP 3 DỊCH VỤ HOT NHẤT 🔥
        $topServices = Booking::whereBetween('booking_time', [$startDate, $endDate])
            ->whereIn('status', ['finished', 'completed'])
            ->select('service_id', DB::raw('count(*) as count'), DB::raw('sum(final_price) as revenue'))
            ->with('service') // Load tên dịch vụ
            ->groupBy('service_id')
            ->orderByDesc('count') // Sắp xếp theo số lượng đặt nhiều nhất
            ->take(3) // Lấy top 3
            ->get()
            ->map(function($item) {
                return [
                    'id' => $item->service_id,
                    'name' => $item->service->name ?? 'Dịch vụ đã xóa',
                    'count' => $item->count,
                    'revenue' => (int)$item->revenue
                ];
            });

        return response()->json([
            'revenue' => (int)$currentRevenue,
            'growth_percent' => round($growthPercent, 1),
            'pending_count' => $pendingCount,
            'staff_busy' => $staffBusy,
            'staff_total' => $staffTotal > 0 ? $staffTotal : 1,
            'revenue_chart' => $chartData,
            'top_customers' => $topCustomers,
            'top_services' => $topServices, // Trả về frontend
            'period_label' => $periodLabel
        ]);
    }

    // =========================================================================
    // API XUẤT BÁO CÁO CƠ BẢN (1 SHEET)
    // =========================================================================
    public function exportReport(Request $request)
    {
        $range = $this->getDateRange($request);
        $startDate = $range['start'];
        $endDate = $range['end'];

        $bookings = Booking::with(['user', 'pet', 'service', 'stylist'])
            ->whereBetween('booking_time', [$startDate, $endDate])
            ->whereIn('status', ['finished', 'completed'])
            ->orderBy('booking_time', 'desc')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Bao Cao Doanh Thu');

        // Header
        $sheet->mergeCells('A1:G1');
        $sheet->setCellValue('A1', 'BÁO CÁO DOANH THU PETSPA');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:G2');
        $sheet->setCellValue('A2', "Thời gian: " . $startDate->format('d/m/Y') . " - " . $endDate->format('d/m/Y'));
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // Tổng kết
        $sheet->setCellValue('A4', 'Tổng Doanh Thu:');
        $sheet->setCellValue('B4', $bookings->sum('final_price'));
        $sheet->getStyle('B4')->getNumberFormat()->setFormatCode('#,##0 "đ"');
        $sheet->getStyle('A4:B4')->getFont()->setBold(true);

        // Bảng chi tiết
        $headers = ['Mã Đơn', 'Ngày Giờ', 'Khách Hàng', 'Thú Cưng', 'Dịch Vụ', 'Nhân Viên', 'Doanh Thu'];
        $sheet->fromArray($headers, NULL, 'A6');
        $sheet->getStyle('A6:G6')->getFont()->setBold(true);

        $row = 7;
        foreach ($bookings as $bk) {
            $sheet->setCellValue('A' . $row, $bk->code ?? $bk->id);
            $sheet->setCellValue('B' . $row, Carbon::parse($bk->booking_time)->format('d/m/Y H:i'));
            $sheet->setCellValue('C' . $row, $bk->user->name ?? 'Khách lẻ');
            $sheet->setCellValue('D' . $row, $bk->pet->name ?? '-');
            $sheet->setCellValue('E' . $row, $bk->service->name ?? '-');
            $sheet->setCellValue('F' . $row, $bk->stylist->name ?? '-');
            $sheet->setCellValue('G' . $row, $bk->final_price);
            $row++;
        }

        $sheet->getStyle('G7:G' . ($row - 1))->getNumberFormat()->setFormatCode('#,##0 "đ"');
        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        return new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment;filename="BaoCao_DoanhThu.xlsx"',
        ]);
    }

    // =========================================================================
    // CÁC HÀM PHỤ TRỢ (PRIVATE)
    // =========================================================================
    private function getDateRange(Request $request)
    {
        $period = $request->query('period', 'today');
        $customStart = $request->query('start_date');
        $customEnd = $request->query('end_date');
        
        $now = Carbon::now();
        $groupBy = 'day';
        $label = 'Hôm nay';

        if ($period === 'custom' && $customStart && $customEnd) {
            $startDate = Carbon::parse($customStart)->startOfDay();
            $endDate = Carbon::parse($customEnd)->endOfDay();
            $groupBy = $startDate->diffInDays($endDate) > 60 ? 'month' : 'day';
            $label = $startDate->format('d/m') . ' - ' . $endDate->format('d/m');
        } else {
            switch ($period) {
                case 'week':
                    $startDate = $now->copy()->startOfWeek();
                    $endDate = $now->copy()->endOfWeek();
                    $label = 'Tuần này';
                    break;
                case 'month':
                    $startDate = $now->copy()->startOfMonth();
                    $endDate = $now->copy()->endOfMonth();
                    $label = 'Tháng ' . $now->month;
                    break;
                case 'year':
                    $startDate = $now->copy()->startOfYear();
                    $endDate = $now->copy()->endOfYear();
                    $groupBy = 'month';
                    $label = 'Năm ' . $now->year;
                    break;
                case 'today':
                default:
                    $startDate = $now->copy()->startOfDay();
                    $endDate = $now->copy()->endOfDay();
                    $label = 'Hôm nay (' . $now->format('d/m') . ')';
                    break;
            }
        }

        return ['start' => $startDate, 'end' => $endDate, 'group_by' => $groupBy, 'label' => $label];
    }

    private function getChartData($startDate, $endDate, $groupBy)
    {
        $dateFormat = $groupBy === 'month' ? '%Y-%m' : '%Y-%m-%d';
        $rawData = Booking::select(
                DB::raw("DATE_FORMAT(booking_time, '$dateFormat') as date"),
                DB::raw('SUM(final_price) as revenue'),
                DB::raw('COUNT(id) as bookings')
            )
            ->whereBetween('booking_time', [$startDate, $endDate])
            ->whereIn('status', ['finished', 'completed'])
            ->groupBy('date')->orderBy('date', 'asc')->get()->keyBy('date');

        $chartData = [];
        $current = $startDate->copy();
        while ($current <= $endDate) {
            $key = $current->format($groupBy === 'month' ? 'Y-m' : 'Y-m-d');
            $label = $groupBy === 'month' ? 'T' . $current->format('m') : $current->format('d/m');
            $chartData[] = [
                'date' => $label,
                'revenue' => (int)($rawData[$key]->revenue ?? 0),
                'bookings' => (int)($rawData[$key]->bookings ?? 0),
            ];
            $groupBy === 'month' ? $current->addMonth() : $current->addDay();
        }
        return $chartData;
    }

    private function getTopCustomers($startDate, $endDate)
    {
        return User::where('role', 'customer')
            ->withSum(['bookings' => function($q) use ($startDate, $endDate) {
                $q->whereBetween('booking_time', [$startDate, $endDate])
                  ->whereIn('status', ['finished', 'completed']);
            }], 'final_price')
            ->withCount(['bookings' => function($q) use ($startDate, $endDate) {
                $q->whereBetween('booking_time', [$startDate, $endDate])
                  ->whereIn('status', ['finished', 'completed']);
            }])
            ->orderByDesc('bookings_sum_final_price')
            ->take(5)
            ->get()
            ->map(function($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'total_spent' => (int)($user->bookings_sum_final_price ?? 0),
                    'bookings' => $user->bookings_count ?? 0,
                ];
            });
    }
}