<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory;

    /**
     * Các trường được phép gán dữ liệu (Mass Assignment)
     */
    protected $fillable = [
        'user_id',      // ID khách hàng đánh giá
        'booking_id',   // ID đơn hàng được đánh giá
        'staff_id',     // ID nhân viên thực hiện đơn đó
        'pet_id',       // Thêm pet_id để lưu thông tin thú cưng
        'rating',       // Số sao (1-5)
        'comment',      // Lời nhận xét
        'image',        // 🔥 QUAN TRỌNG: Phải thêm dòng này mới lưu được ảnh!
        'admin_reply'   // Thêm cái này luôn để Admin trả lời được
    ];

    // --- CÁC MỐI QUAN HỆ (RELATIONSHIPS) ---

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function pet()
    {
        return $this->belongsTo(Pet::class);
    }
}