<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Pet;
use App\Models\ServicePrice;
use App\Models\LoyaltyTransaction;
use App\Models\User;
use App\Models\Service;
use App\Models\UserVoucher;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Notifications\BookingStatusUpdated; 
use App\Notifications\BookingReminder; 
use Illuminate\Support\Facades\Notification; 

class BookingController extends Controller
{
    // --- [MỚI] HÀM KIỂM TRA VÀ NÂNG HẠNG ---
    private function checkAndUpgradeTier(User $user)
    {
        $tiers = [
            'Standard' => 0,
            'Bronze'   => 5000000,
            'Silver'   => 15000000,
            'Gold'     => 40000000,
            'Diamond'  => 100000000,
        ];

        $tierRewards = [
            'Bronze'   => ['name' => 'Voucher Mừng Lên Hạng Bronze', 'discount' => 50000, 'type' => 'fixed', 'min_order' => 100000],
            'Silver'   => ['name' => 'Voucher Mừng Lên Hạng Silver', 'discount' => 100000, 'type' => 'fixed', 'min_order' => 200000],
            'Gold'     => ['name' => 'Voucher Mừng Lên Hạng Gold', 'discount' => 200000, 'type' => 'fixed', 'min_order' => 500000],
            'Diamond'  => ['name' => 'Voucher VIP Diamond', 'discount' => 500000, 'type' => 'fixed', 'min_order' => 0],
        ];

        $currentRevenue = $user->lifetime_revenue;
        $currentLevel = $user->customer_level ?? 'Standard';
        $newLevel = 'Standard';

        foreach ($tiers as $tier => $minRevenue) {
            if ($currentRevenue >= $minRevenue) {
                $newLevel = $tier;
            }
        }

        if ($newLevel !== $currentLevel && $tiers[$newLevel] > $tiers[$currentLevel]) {
            $user->customer_level = $newLevel;
            $user->save();

            if (isset($tierRewards[$newLevel])) {
                $reward = $tierRewards[$newLevel];
                UserVoucher::create([
                    'user_id' => $user->id,
                    'code' => strtoupper($newLevel) . '-' . Str::random(5),
                    'name' => $reward['name'],
                    'discount_value' => $reward['discount'],
                    'min_order_value' => $reward['min_order'] ?? 0,
                    'discount_type' => $reward['type'],
                    'expires_at' => now()->addDays(60),
                    'is_used' => false
                ]);
            }
            
            Log::info("User {$user->id} upgraded from {$currentLevel} to {$newLevel}");
        }
    }

    public function calculatePrice(Request $request)
    {
        $request->validate([
            'pet_id' => 'required|exists:pets,id',
            'service_ids' => 'required|array|min:1',
            'service_ids.*' => 'exists:services,id',
            'points_to_redeem' => 'nullable|integer|min:0',
            'voucher_code' => 'nullable|string|exists:user_vouchers,code', 
            'user_id_for_pos' => 'nullable|exists:users,id',
        ]);

        $pet = Pet::findOrFail($request->pet_id);
        
        $totalBasePrice = 0;
        $totalSurcharge = 0;
        $servicesDetails = [];

        foreach ($request->service_ids as $serviceId) {
            $priceRecord = ServicePrice::where('service_id', $serviceId)
                ->where('min_weight', '<=', $pet->weight)
                ->where('max_weight', '>=', $pet->weight)
                ->first();

            $currentServicePrice = 0;

            if ($priceRecord) {
                $currentServicePrice = $priceRecord->price;
            } else {
                $maxPriceRecord = ServicePrice::where('service_id', $serviceId)
                    ->orderBy('max_weight', 'desc')
                    ->first();

                if ($maxPriceRecord) {
                    $currentServicePrice = $maxPriceRecord->price;
                    if ($pet->weight > $maxPriceRecord->max_weight) {
                        $excessWeight = $pet->weight - $maxPriceRecord->max_weight;
                        $pricePerExtraKg = 20000; 
                        $currentSurcharge = $excessWeight * $pricePerExtraKg;
                        $currentServicePrice += $currentSurcharge;
                        $totalSurcharge += $currentSurcharge;
                    }
                }
            }
            
            $totalBasePrice += $currentServicePrice;
            $servicesDetails[] = [
                'service_id' => $serviceId,
                'price' => $currentServicePrice
            ];
        }

        /** @var User $user */
        $user = Auth::user();
        if ($request->filled('user_id_for_pos') && ($user->isAdmin() || $user->isStaff() || $user->role === 'receptionist')) {
            $user = User::find($request->user_id_for_pos);
        }

        // --- 1. 🔥 CRM LOGIC: GIẢM GIÁ TRỌN ĐỜI THEO HẠNG THÀNH VIÊN ---
        $tierDiscountAmount = 0;
        if ($user) {
            $tierRates = [
                'Standard' => 0,
                'Bronze'   => 0,    
                'Silver'   => 0.05, // Giảm 5% trọn đời (Hạng Bạc)
                'Gold'     => 0.10, // Giảm 10% trọn đời
                'Diamond'  => 0.20, // Giảm 20% trọn đời
            ];
            $rate = $tierRates[$user->customer_level] ?? 0;
            $tierDiscountAmount = (int) ($totalBasePrice * $rate);
        }

        // Giá sau khi giảm hạng thành viên
        $priceAfterTier = max(0, $totalBasePrice - $tierDiscountAmount);

        // --- 2. VOUCHER DISCOUNT ---
        $voucherDiscount = 0;
        $voucherCode = $request->input('voucher_code');
        if ($voucherCode && $user) {
            $voucher = UserVoucher::where('code', $voucherCode)
                ->where('user_id', $user->id)
                ->where('is_used', false)
                ->where('expires_at', '>', now())
                ->first();

            if ($voucher) {
                if ($voucher->discount_type == 'percent') {
                    $voucherDiscount = ($priceAfterTier * $voucher->discount_value) / 100;
                } else {
                    $voucherDiscount = $voucher->discount_value;
                }
                $voucherDiscount = min($voucherDiscount, $priceAfterTier);
            }
        }

        $remainingPrice = max(0, $priceAfterTier - $voucherDiscount);

        // --- 3. LOYALTY POINTS DISCOUNT ---
        $pointsDiscountAmount = 0;
        $pointsUsed = 0;
        $pointsToRedeem = $request->points_to_redeem ?? 0;
        if ($user && $user->role === 'customer' && $pointsToRedeem > 0 && $remainingPrice > 0) {
            $userAvailablePoints = $user->loyalty_points;
            $maxPointsCanUse = floor($remainingPrice / 1000); 
            $pointsUsed = min($pointsToRedeem, $userAvailablePoints, $maxPointsCanUse);
            $pointsDiscountAmount = $pointsUsed * 1000;
        }

        $remainingPriceAfterPoints = max(0, $remainingPrice - $pointsDiscountAmount);

        // --- 4. CRM LOGIC: BIRTHDAY DISCOUNT (GIẢM 5% TỰ ĐỘNG) ---
        $birthdayDiscountAmount = 0;
        if ($user && $user->birthday && $remainingPriceAfterPoints > 0) {
            // Lấy đúng múi giờ Việt Nam
            $today = Carbon::now(new \DateTimeZone('Asia/Ho_Chi_Minh'))->format('m-d');
            $userBirthday = Carbon::parse($user->birthday)->format('m-d');

            if ($today === $userBirthday) {
                $birthdayDiscountAmount = (int) ($remainingPriceAfterPoints * 0.05);
            }
        }

        // 🔥 TỔNG CỘNG TIỀN GIẢM (Gồm cả Hạng Thành Viên)
        $totalDiscount = $tierDiscountAmount + $voucherDiscount + $pointsDiscountAmount + $birthdayDiscountAmount;
        $finalPrice = max(0, $totalBasePrice - $totalDiscount);

        // Tạo thông báo chi tiết
        $msg = $totalBasePrice > 0 ? 'Đã tính tổng giá' : 'Chưa có bảng giá';
        if ($tierDiscountAmount > 0) $msg .= " (Ưu đãi {$user->customer_level}: -" . number_format($tierDiscountAmount) . "đ)";
        if ($birthdayDiscountAmount > 0) $msg .= " (Quà sinh nhật: -5%)";

        return response()->json([
            'base_price' => $totalBasePrice,
            'discount_amount' => $totalDiscount,
            'tier_discount' => (int) $tierDiscountAmount,      // Thêm để FE hiển thị
            'voucher_discount' => (int) $voucherDiscount,    // Thêm để FE hiển thị
            'birthday_discount' => (int) $birthdayDiscountAmount, // Thêm để FE hiển thị
            'points_used_for_discount' => $pointsUsed,
            'final_price' => (int) $finalPrice,
            'message' => $msg,
            'services_details' => $servicesDetails
        ]);
    }

    public function checkAvailability(Request $request)
    {
        $date = $request->input('date');
        $staffId = $request->input('staff_id');

        $bookedTimes = Booking::whereDate('booking_time', $date)
            ->where('status', '!=', 'cancelled')
            ->when($staffId, fn($q) => $q->where('stylist_id', $staffId))
            ->pluck('booking_time')
            ->map(fn($time) => $time->format('H:i'))
            ->toArray();

        $allSlots = [
            '06:00','07:00','08:00','09:00','10:00','11:00','13:00','14:00','15:00','16:00',
            '17:00','18:00','19:00','20:00','21:00'
        ];

        $availableSlots = array_values(array_diff($allSlots, $bookedTimes));

        return response()->json(['available_slots' => $availableSlots]);
    }

    public function indexAll()
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user->isAdmin() && !$user->isStaff() && $user->role !== 'receptionist') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $bookings = Booking::with(['pet', 'services', 'stylist', 'user'])
            ->orderBy('booking_time', 'desc')
            ->get();

        return response()->json($bookings);
    }

    public function store(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $request->validate([
            'pet_id' => 'required|exists:pets,id,user_id,' . $user->id,
            'service_ids' => 'required|array|min:1',
            'service_ids.*' => 'exists:services,id',
            'booking_time' => 'required|date',
            'note' => 'nullable|string|max:1000',
            'points_to_redeem' => 'nullable|integer|min:0',
            'voucher_code' => 'nullable|string|exists:user_vouchers,code',
            'staff_id' => 'nullable|exists:users,id',
            'payment_method' => 'required|in:cash,vnpay',
            'final_price' => 'required|numeric|min:0|max:999999999999',
        ]);

        $hasVetService = Service::whereIn('id', $request->service_ids)->where('type', 'vet_exam')->exists();
        $selectedStaffId = $request->staff_id;

        if ($selectedStaffId) {
            $selectedStaff = User::find($selectedStaffId);
            if ($hasVetService && $selectedStaff->role !== 'vet') {
                return response()->json(['message' => 'Lỗi: Dịch vụ khám bệnh phải được đặt với Bác sĩ Thú y.'], 400);
            }
        }

        if ($hasVetService && !$selectedStaffId) {
            return response()->json(['message' => 'Lỗi: Dịch vụ khám bệnh yêu cầu phải chọn Bác sĩ.'], 400);
        }

        $priceCalculation = $this->calculatePrice(new Request([
            'pet_id' => $request->pet_id,
            'service_ids' => $request->service_ids,
            'points_to_redeem' => $request->points_to_redeem,
            'voucher_code' => $request->voucher_code,
            'user_id_for_pos' => $user->id,
        ]));
        $calculatedData = $priceCalculation->getData(true);

        $finalPrice = $calculatedData['final_price'];
        $discountAmount = $calculatedData['discount_amount'];
        $pointsUsed = $calculatedData['points_used_for_discount'];
        $servicesDetails = $calculatedData['services_details'];

        $sentFinalRaw = $request->final_price;
        $sentFinalInt = (int) round(floatval($sentFinalRaw));
        $calculatedFinalInt = (int) round(floatval($finalPrice));

        if ($calculatedFinalInt !== $sentFinalInt) {
            Log::warning("Price mismatch. Sent: {$sentFinalInt}, Calc: {$calculatedFinalInt}");
            return response()->json(['message' => 'Lỗi xác thực giá. Vui lòng tải lại trang.'], 400);
        }

        $isBusy = Booking::where('booking_time', $request->booking_time)
            ->where('status', '!=', 'cancelled')
            ->when($request->staff_id, fn($q) => $q->where('stylist_id', $request->staff_id))
            ->exists();

        if ($isBusy) {
            return response()->json(['message' => 'Giờ này vừa có người đặt mất rồi!'], 409);
        }

        $initialStatus = 'booked';
        if ($request->payment_method === 'vnpay' && $finalPrice > 0) {
            $initialStatus = 'pending_payment';
        }

        DB::beginTransaction();
        try {
            $booking = Booking::create([
                'code' => 'BK-' . strtoupper(Str::random(5)),
                'user_id' => $user->id,
                'pet_id' => $request->pet_id,
                'service_id' => $request->service_ids[0], 
                'stylist_id' => $selectedStaffId,
                'booking_time' => $request->booking_time,
                'status' => $initialStatus,
                'final_price' => $finalPrice,
                'customer_note' => $request->note,
                'discount_amount' => $discountAmount,
                'points_used' => $pointsUsed,
                'is_loyalty_processed' => false,
                'payment_method' => $request->payment_method,
            ]);

            foreach ($servicesDetails as $detail) {
                $booking->services()->attach($detail['service_id'], ['price' => $detail['price']]);
            }

            if ($pointsUsed > 0) {
                $booking->redeemLoyaltyPoints($pointsUsed);
            }

            if ($request->voucher_code) {
                UserVoucher::where('code', $request->voucher_code)
                    ->where('user_id', $user->id)
                    ->update(['is_used' => true]);
            }

            BookingLog::create([
                'booking_id' => $booking->id,
                'status' => $initialStatus,
                'message' => 'Đơn hàng mới. ' . ($request->voucher_code ? "Dùng Voucher: {$request->voucher_code}. " : "") . 'Phương thức: ' . strtoupper($request->payment_method),
                'created_at' => now()
            ]);

            DB::commit();

            if ($request->payment_method === 'vnpay' && $finalPrice > 0) {
                $vnpayUrl = $this->createVnPayUrl($booking->code, $finalPrice);
                return response()->json([
                    'message' => 'Vui lòng thanh toán qua VNPAY.', 
                    'booking' => $booking,
                    'vnpay_url' => $vnpayUrl
                ], 200);
            }

            return response()->json(['message' => 'Đặt lịch thành công!', 'booking' => $booking], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Booking store failed: " . $e->getMessage());
            return response()->json(['message' => 'Đặt lịch thất bại. Vui lòng thử lại.'], 500);
        }
    }

    protected function createVnPayUrl($txnRef, $amount)
    {
        $vnpUrl = config('vnpay.vnp_Url');
        $vnpTmnCode = config('vnpay.vnp_TmnCode');
        $vnpHashSecret = config('vnpay.vnp_HashSecret');

        $vnp_Amount = (int) $amount * 100;
        $orderInfo = "Thanh toan don hang " . $txnRef;

        $inputData = [
            "vnp_Version"   => "2.1.0",
            "vnp_TmnCode"   => $vnpTmnCode,
            "vnp_Amount"    => $vnp_Amount,
            "vnp_Command"   => "pay",
            "vnp_CreateDate"=> date('YmdHis'),
            "vnp_CurrCode"  => "VND",
            "vnp_IpAddr"    => request()->ip() ?? '127.0.0.1',
            "vnp_Locale"    => 'vn',
            "vnp_OrderInfo" => $orderInfo,
            "vnp_OrderType" => "other",
            "vnp_ReturnUrl" => config('vnpay.vnp_Returnurl'),
            "vnp_TxnRef"    => $txnRef,
        ];

        ksort($inputData);
        $hashData = [];
        $query = [];
        foreach ($inputData as $key => $value) {
            $hashData[] = urlencode($key) . '=' . urlencode($value);
            $query[] = urlencode($key) . '=' . urlencode($value);
        }

        $vnp_Url_final = $vnpUrl . '?' . implode('&', $query);
        $secureHash = hash_hmac('sha512', implode('&', $hashData), $vnpHashSecret);
        $vnp_Url_final .= '&vnp_SecureHash=' . $secureHash;

        return $vnp_Url_final;
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,booked,check_in,waiting_for_vet,examining,vet_prescribed,processing,drying,finishing,finished,completed,cancelled,no_show',
            'final_price' => 'nullable|numeric|min:0|max:999999999999', 
        ]);

        $booking = Booking::findOrFail($id);
        $booking->status = $request->status;

        if ($request->has('final_price') && $request->final_price !== null) {
            $booking->final_price = $request->final_price;
        }

        $booking->save();

        if ($request->status === 'finished' || $request->status === 'completed') {
            
            $user = $booking->user;
            if ($user) {
                if (!$booking->is_loyalty_processed) {
                    $user->increment('lifetime_revenue', $booking->final_price);
                    $this->checkAndUpgradeTier($user);
                }
            }

            if (!$booking->is_loyalty_processed) {
                $booking->processLoyaltyPoints();
                $booking->processCommission();
            }
        }

        return response()->json(['message' => 'Cập nhật trạng thái thành công', 'booking' => $booking]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'final_price' => 'nullable|numeric|min:0|max:999999999999',
            'note' => 'nullable|string',
            'customer_note' => 'nullable|string',
        ]);

        $booking = Booking::findOrFail($id);

        if ($request->has('final_price')) {
            $booking->final_price = $request->final_price;
        }
        if ($request->has('customer_note')) {
            $booking->customer_note = $request->customer_note;
        }

        $booking->save();

        return response()->json([
            'message' => 'Cập nhật thông tin thành công',
            'booking' => $booking
        ]);
    }

    public function storePos(Request $request)
    {
        if ($request->has('service_id') && !$request->has('service_ids')) {
            $request->merge(['service_ids' => [$request->service_id]]);
        }

        $request->validate([
            'user_id' => 'required|exists:users,id',
            'pet_id' => 'required|exists:pets,id',
            'service_ids' => 'required|array|min:1', 
            'service_ids.*' => 'exists:services,id', 
            'stylist_id' => 'required|exists:users,id',
            'points_to_redeem' => 'nullable|integer|min:0',
            'note' => 'nullable|string|max:1000',
            'payment_method' => 'required|in:cash,vnpay',
            'final_price' => 'required|numeric|min:0|max:999999999999',
        ]);

        $customer = User::find($request->user_id);
        $finalPrice = $request->final_price;
        $paymentMethod = $request->payment_method;

        if (!$customer || $customer->role !== 'customer') {
            return response()->json(['message' => 'User ID không hợp lệ hoặc không phải Khách hàng.'], 400);
        }

        $bookingTime = Carbon::now();

        $isBusy = Booking::where('stylist_id', $request->stylist_id)
            ->whereIn('status', ['checked_in', 'processing'])
            ->exists();

        if ($isBusy) {
            return response()->json([
                'message' => 'Stylist này hiện đang bận task khác. Vui lòng chọn Stylist khác.'
            ], 409);
        }

        $priceCalculation = $this->calculatePrice(new Request([
            'pet_id' => $request->pet_id,
            'service_ids' => $request->service_ids, 
            'points_to_redeem' => $request->points_to_redeem,
            'user_id_for_pos' => $request->user_id,
            'voucher_code' => null 
        ]));
        $calculatedData = $priceCalculation->getData(true);

        $discountAmount = $calculatedData['discount_amount'];
        $pointsUsed = $calculatedData['points_used_for_discount'];
        $servicesDetails = $calculatedData['services_details'];

        DB::beginTransaction();
        try {
            $initialStatus = 'booked';
            
            if ($paymentMethod === 'vnpay' && $finalPrice > 0) {
                $initialStatus = 'pending_payment';
            } elseif ($paymentMethod === 'cash') {
                $initialStatus = 'confirmed'; 
            }

            $booking = Booking::create([
                'code' => 'POS-' . strtoupper(Str::random(5)),
                'user_id' => $request->user_id,
                'pet_id' => $request->pet_id,
                'service_id' => $request->service_ids[0], 
                'stylist_id' => $request->stylist_id,
                'booking_time' => $bookingTime,
                'status' => $initialStatus,
                'final_price' => $finalPrice,
                'customer_note' => $request->note ?? 'Walk-in (POS)',
                'discount_amount' => $discountAmount,
                'points_used' => $pointsUsed,
                'is_loyalty_processed' => false,
                'payment_method' => $paymentMethod,
            ]);

            foreach ($servicesDetails as $detail) {
                $booking->services()->attach($detail['service_id'], ['price' => $detail['price']]);
            }

            if ($pointsUsed > 0) {
                $booking->redeemLoyaltyPoints($pointsUsed);
            }

            BookingLog::create([
                'booking_id' => $booking->id,
                'status' => $initialStatus,
                'message' => 'Đơn hàng tạo qua POS. Phương thức: ' . strtoupper($paymentMethod),
                'created_at' => now(),
            ]);

            DB::commit();

            if ($paymentMethod === 'vnpay' && $finalPrice > 0) {
                $vnpayUrl = $this->createVnPayUrl($booking->code, $finalPrice);
                return response()->json([
                    'message' => 'Vui lòng thanh toán qua VNPAY.',
                    'booking' => $booking,
                    'vnpay_url' => $vnpayUrl
                ], 200);
            }

            return response()->json([
                'message' => 'Thanh toán thành công bằng Tiền mặt!',
                'booking' => $booking,
                'final_price' => $finalPrice
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("POS Checkout failed: " . $e->getMessage());
            return response()->json(['message' => 'Thanh toán POS thất bại.'], 500);
        }
    }
    
    public function processOldFinishedBookings()
    {
        $bookings = Booking::where('status', 'finished')
            ->where('is_loyalty_processed', false)
            ->get();

        foreach ($bookings as $booking) {
            $booking->processLoyaltyPoints();
        }

        return response()->json([
            'message' => 'Đã xử lý xong loyalty cho tất cả booking finished cũ chưa có điểm',
            'total' => $bookings->count()
        ]);
    }

    public function index(Request $request)
    {
        try {
            /** @var User $user */
            $user = $request->user();

            $query = Booking::query()->orderBy('booking_time', 'desc');

            if ($user->role === 'customer') {
                $query->where('user_id', $user->id)
                      ->with(['pet', 'services', 'stylist', 'note', 'review']); 
            } else {
                $query->with(['user', 'pet', 'services', 'stylist', 'note']);
            }

            $bookings = $query->get();

            $bookings->transform(function ($booking) {
                $booking->can_review = false;
                $booking->review_status_text = '';

                if ($booking->status === 'finished' || $booking->status === 'completed') {
                    if ($booking->review) {
                        $booking->can_review = false;
                        $booking->review_status_text = 'Đã đánh giá';
                    } else {
                        $limitDays = 4;
                        $completionTime = Carbon::parse($booking->updated_at);
                        $daysPassed = now()->diffInDays($completionTime);

                        if ($daysPassed > $limitDays) {
                            $booking->can_review = false;
                            $booking->review_status_text = 'Hết hạn đánh giá';
                        } else {
                            $booking->can_review = true;
                            $booking->review_status_text = 'Đánh giá ngay';
                        }
                    }
                } elseif ($booking->status === 'cancelled') {
                    $booking->review_status_text = 'Đã hủy';
                } else {
                    $booking->review_status_text = 'Chưa hoàn thành';
                }

                return $booking;
            });

            return response()->json($bookings);
        } catch (\Exception $e) {
            return response()->json([], 200);
        }
    }

    public function show($id)
    {
        $booking = Booking::with(['pet', 'services', 'stylist', 'logs', 'note'])->findOrFail($id);
        return response()->json($booking);
    }

    public function indexUnassignedBookings(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        if (!$user->isAdmin() && $user->role !== 'receptionist') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $bookings = Booking::whereNull('stylist_id')
            ->with(['pet', 'services', 'user'])
            ->whereNotIn('status', ['cancelled', 'finished', 'completed'])
            ->orderBy('booking_time', 'asc')
            ->paginate(20);

        return response()->json($bookings);
    }

    public function assignStaff(Request $request, $id)
    {
        /** @var User $user */
        $user = $request->user();
        $booking = Booking::findOrFail($id);

        if (!$user->isAdmin() && $user->role !== 'receptionist') {
            return response()->json(['message' => 'Bạn không có quyền phân công công việc.'], 403);
        }

        $request->validate([
            'stylist_id' => 'required|exists:users,id',
            'new_status' => 'nullable|string|in:pending,confirmed,checked_in',
        ]);

        $newStylistId = $request->stylist_id;
        $newStatus = $request->new_status ?? 'confirmed';

        DB::beginTransaction();
        try {
            $booking->stylist_id = $newStylistId;

            if ($booking->status === 'booked' || $booking->status === 'pending_payment' || $booking->status === 'pending') {
                $booking->status = $newStatus;
            }

            $booking->save();

            BookingLog::create([
                'booking_id' => $booking->id,
                'status' => $booking->status,
                'message' => 'Đơn hàng đã được phân công cho nhân viên ID: ' . $newStylistId . ' bởi ' . $user->name,
                'created_at' => now(),
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Phân công nhân viên thành công. Đơn hàng đã được xác nhận.',
                'booking' => $booking->load(['pet', 'services', 'stylist'])
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Staff assignment failed for booking {$booking->id}: " . $e->getMessage());
            return response()->json(['message' => 'Lỗi hệ thống khi phân công nhân viên.'], 500);
        }
    }
}