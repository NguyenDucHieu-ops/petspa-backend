<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

// Import các Class Mail
use App\Mail\BookingSuccessMail;
use App\Mail\BookingCancelledMail;

class Booking extends Model
{
    // ✅ GIỮ NGUYÊN FILLABLE ĐẦY ĐỦ
    protected $fillable = [
        'code', 'user_id', 'pet_id', 'service_id', 'stylist_id',
        'booking_time', 'status', 'final_price', 'customer_note',
        'is_loyalty_processed', 'points_used', 'discount_amount',
        'payment_method',
        'reminder_1h_sent', 'reminder_24h_sent'
    ];

    protected $casts = [
        'booking_time' => 'datetime',
        'is_loyalty_processed' => 'boolean',
    ];

    // Tự động thêm trường can_review khi trả về JSON cho Frontend
    protected $appends = ['can_review', 'review_status_text'];

    /* -------------------------------------------------------------------------- */
    /* RELATIONSHIPS (QUAN HỆ)                                                    */
    /* -------------------------------------------------------------------------- */

    public function user() { return $this->belongsTo(User::class); }
    public function pet() { return $this->belongsTo(Pet::class); }
    public function service() { return $this->belongsTo(Service::class); }
    public function stylist() { return $this->belongsTo(User::class, 'stylist_id'); }
    public function logs() { return $this->hasMany(BookingLog::class); }
    public function note() { return $this->hasOne(BookingNote::class); }

    /* -------------------------------------------------------------------------- */
    /* TỰ ĐỘNG HÓA - OBSERVER (CHẾ ĐỘ GỬI TRỰC TIẾP - SYNC)                       */
    /* -------------------------------------------------------------------------- */
    protected static function booted()
    {
        // 1. KHI TẠO ĐƠN MỚI
        static::created(function ($booking) {
            Log::info("🟢 [Booking Created] ID: " . $booking->code);
            
            // Logic: Nếu là VNPAY (pending_payment) thì KHOAN gửi mail, đợi trả tiền xong.
            // Nếu là COD (pending) thì gửi mail ngay.
            if ($booking->status === 'pending_payment') {
                return; 
            }

            try {
                // Load quan hệ để lấy email
                $booking->load(['user', 'pet', 'service']); 
                
                if ($booking->user && $booking->user->email) {
                    // 👇 ĐÃ ĐỔI THÀNH 'send' (GỬI NGAY LẬP TỨC)
                    if (class_exists(BookingSuccessMail::class)) {
                        Mail::to($booking->user->email)->send(new BookingSuccessMail($booking));
                    }
                }
            } catch (\Throwable $e) {
                // Lỗi mail không làm chết App, chỉ ghi log
                Log::error("❌ [MAIL ERROR]: " . $e->getMessage());
            }
        });

        // 2. KHI CẬP NHẬT TRẠNG THÁI (VNPAY GỌI VÀO ĐÂY)
        static::updated(function ($booking) {
            // Chỉ chạy khi cột 'status' bị thay đổi
            if ($booking->isDirty('status')) {
                $newStatus = $booking->status;
                Log::info("🔄 [Status Changed] ID: {$booking->code} | {$booking->getOriginal('status')} -> {$newStatus}");

                try {
                    // Load thông tin cần thiết
                    if (!$booking->relationLoaded('pet')) $booking->load('pet');
                    $petName = $booking->pet->name ?? 'Bé cưng';
                    
                    $title = "";
                    $message = "";
                    $type = "booking_status";

                    switch ($newStatus) {
                        case 'booked': 
                        case 'confirmed': 
                            $title = "✅ Đã xác nhận lịch";
                            $message = "Lịch hẹn cho {$petName} đã được thanh toán & xác nhận. Cảm ơn bạn!";
                            break;
                        case 'check_in':
                            $title = "🏠 Check-in thành công";
                            $message = "Spa đã đón bé {$petName}. Bé bắt đầu được phục vụ ngay đây!";
                            break;
                        case 'processing':
                            $title = "🛁 Đang làm đẹp";
                            $message = "Bé {$petName} đang được tắm rửa/cắt tỉa.";
                            break;
                        case 'finished':
                            $title = "🎉 Đã hoàn thành";
                            $message = "Bé {$petName} đã làm đẹp xong. Bạn đến đón bé nhé!";
                            break;
                        case 'cancelled':
                            $title = "❌ Lịch đã hủy";
                            $message = "Lịch hẹn #{$booking->code} đã bị hủy.";
                            $type = "cancelled_auto";
                            break;
                    }

                    // A. Tạo Notification (Lưu DB)
                    if ($title && $booking->user_id) {
                        self::createSystemNotification($booking->user_id, $title, $message, $type, $booking->id);
                    }

                    // B. Gửi Mail (GỬI TRỰC TIẾP - SEND)
                    if ($booking->user && $booking->user->email) {
                        // Nếu là Hủy -> Gửi mail Hủy
                        if ($newStatus === 'cancelled' && class_exists(BookingCancelledMail::class)) {
                            Mail::to($booking->user->email)->send(new BookingCancelledMail($booking));
                        } 
                        // Nếu là Confirm/Finished... -> Gửi mail Xác nhận
                        elseif (($newStatus === 'confirmed' || $newStatus === 'booked') && class_exists(BookingSuccessMail::class)) {
                            Mail::to($booking->user->email)->send(new BookingSuccessMail($booking));
                        }
                    }

                } catch (\Throwable $e) {
                    // Bắt lỗi để quy trình không bị dừng
                    Log::error("⚠️ Update Observer Error: " . $e->getMessage());
                }
            }
        });
    }

    // Hàm phụ insert thông báo vào bảng notifications
    private static function createSystemNotification($userId, $title, $message, $type, $bookingId)
    {
        try {
            DB::table('notifications')->insert([
                'id' => Str::uuid()->toString(),
                'type' => 'App\Notifications\SystemNotification',
                'notifiable_type' => 'App\Models\User',
                'notifiable_id' => $userId,
                'data' => json_encode([
                    'title' => $title,
                    'message' => $message,
                    'type' => $type,
                    'booking_id' => $bookingId,
                    'link' => '/my-history/' . $bookingId
                ]),
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::error("Create Notification Error: " . $e->getMessage());
        }
    }

    /**
     * Quan hệ để hiển thị đánh giá từ khách hàng
     */
    public function review() { 
        return $this->hasOne(Review::class, 'booking_id'); 
    }

    /* -------------------------------------------------------------------------- */
    /* LOGIC HẠN ĐÁNH GIÁ 4 NGÀY (ACCESSORS)                                      */
    /* -------------------------------------------------------------------------- */

    public function getCanReviewAttribute(): bool
    {
        if (!in_array($this->status, ['finished', 'completed'])) return false;
        if ($this->review()->exists()) return false;
        $limitDays = 4;
        $completionTime = $this->updated_at;
        return now()->lte($completionTime->copy()->addDays($limitDays));
    }

    public function getReviewStatusTextAttribute(): string
    {
        if ($this->review()->exists()) return 'Đã đánh giá';
        if (!in_array($this->status, ['finished', 'completed'])) return 'Chưa hoàn thành';
        if (!$this->can_review) return 'Hết hạn đánh giá';
        return 'Đánh giá ngay';
    }

    /* -------------------------------------------------------------------------- */
    /* HELPERS & CÁC LOGIC KHÁC                                                   */
    /* -------------------------------------------------------------------------- */

    public function needsVetExam()
    {
        return $this->service && $this->service->type === 'vet_exam';
    }

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    /**
     * Cộng điểm thưởng và cập nhật hạng sau khi hoàn thành đơn
     */
    public function processLoyaltyPoints()
    {
        if ($this->is_loyalty_processed) return;

        $user = User::find($this->user_id);
        if (!$user || $user->role !== 'customer') return;

        $finalPrice = $this->final_price;
        $pointsEarned = floor($finalPrice / 100000); 
        
        if ($pointsEarned < 1) {
            $this->is_loyalty_processed = true;
            $this->save();
            return;
        }

        DB::beginTransaction();
        try {
            $user->loyalty_points += $pointsEarned;
            $user->lifetime_revenue += $finalPrice;
            $user->updateLevel();
            $user->save();

            DB::table('loyalty_transactions')->insert([
                'user_id' => $user->id,
                'points_change' => $pointsEarned,
                'reason' => 'Booking ID: ' . $this->code,
                'transaction_date' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->is_loyalty_processed = true;
            $this->save();
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Loyalty processing failed for Booking {$this->id}: {$e->getMessage()}");
        }
    }

    /**
     * Trừ điểm thưởng khi khách dùng điểm giảm giá
     */
    public function redeemLoyaltyPoints(int $pointsUsed)
    {
        $user = User::find($this->user_id);
        if (!$user || $pointsUsed <= 0) return;

        DB::beginTransaction();
        try {
            DB::table('users')->where('id', $user->id)->update([
                'loyalty_points' => DB::raw("loyalty_points - {$pointsUsed}"),
                'updated_at' => now(),
            ]);

            DB::table('loyalty_transactions')->insert([
                'user_id' => $user->id,
                'points_change' => -$pointsUsed,
                'reason' => 'Redeem for Booking: ' . $this->code,
                'transaction_date' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Loyalty redeem failed for Booking {$this->id}: {$e->getMessage()}");
        }
    }

    /**
     * Tính hoa hồng cho nhân viên
     */
    public function processCommission()
    {
        $stylist = User::find($this->stylist_id);
        if (!$stylist || $stylist->role !== 'staff') return;

        $commissionRate = $stylist->commission_rate ?? 0; 
        $bookingRevenue = $this->final_price;
        $commissionEarned = $bookingRevenue * $commissionRate;
        Log::info("Commission: Stylist {$stylist->name} earned {$commissionEarned} from Booking {$this->code}");
    }
    // app/Models/Booking.php

public function services()
{
    return $this->belongsToMany(Service::class, 'booking_services')
                ->withPivot('price')
                ->withTimestamps();
}
}