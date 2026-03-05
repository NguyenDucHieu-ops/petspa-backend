<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Những trường được phép gán dữ liệu hàng loạt (Mass Assignment)
     */
    protected $fillable = [
        'name',
        'email',
        'phone',            // 👈 Quan trọng: SĐT
        'birthday',         // 👈 Quan trọng: Ngày sinh (Mới thêm)
        'address',          // 👈 Quan trọng: Địa chỉ (Mới thêm)
        'password',
        'role',
        'avatar',
        'is_active',
        'is_receptionist',  // Cờ đánh dấu lễ tân
        
        // Thông tin lương & Thưởng
        'hourly_rate',
        'commission_rate',
        'fixed_salary',
        
        // Thông tin khách hàng (Loyalty)
        'loyalty_points',   // Điểm thưởng
        'lifetime_revenue', // Tổng chi tiêu
        'customer_level',   // Hạng thành viên
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Ép kiểu dữ liệu tự động
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
            'is_receptionist'   => 'boolean',
            'birthday'          => 'date:Y-m-d', // 👈 Ép kiểu ngày sinh chuẩn format
        ];
    }

    // =================================================================
    // RELATIONSHIPS (Mối quan hệ)
    // =================================================================

    // 1. Khách có nhiều thú cưng
    public function pets()
    {
        return $this->hasMany(Pet::class);
    }

    // 2. Khách có nhiều lịch đặt
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    // 3. Nhân viên (Stylist/Vet) có nhiều lịch làm việc (Tasks)
    public function tasks()
    {
        return $this->hasMany(Booking::class, 'stylist_id');
    }

    // 4. Nhân viên nhận được nhiều đánh giá
    public function reviews()
    {
        // 'staff_id' là khóa ngoại trong bảng reviews
        return $this->hasMany(Review::class, 'staff_id');
    }
    
    // 5. User nhận thông báo (Hệ thống Notification Laravel)
    public function notifications()
    {
        return $this->morphMany(\Illuminate\Notifications\DatabaseNotification::class, 'notifiable')->orderBy('created_at', 'desc');
    }

    // =================================================================
    // ROLE HELPERS (Kiểm tra quyền)
    // =================================================================

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isStaff()
    {
        return $this->role === 'staff';
    }

    public function isReceptionist()
    {
        return $this->role === 'receptionist' || $this->is_receptionist;
    }

    public function isVet()
    {
        return $this->role === 'vet';
    }

    // =================================================================
    // BUSINESS LOGIC (Logic nghiệp vụ)
    // =================================================================

    /**
     * Tự động cập nhật cấp độ dựa trên tổng chi tiêu
     */
    public function updateLevel()
    {
        $revenue = $this->lifetime_revenue;

        if ($revenue >= 100000000) { // 100tr -> Diamond
            $this->customer_level = 'Diamond';
        } elseif ($revenue >= 40000000) { // 40tr -> Gold
            $this->customer_level = 'Gold';
        } elseif ($revenue >= 15000000) { // 15tr -> Silver
            $this->customer_level = 'Silver';
        } elseif ($revenue >= 5000000) { // 5tr -> Bronze
            $this->customer_level = 'Bronze';
        } else {
            $this->customer_level = 'Standard';
        }

        $this->save();
    }
}