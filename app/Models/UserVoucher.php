<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserVoucher extends Model
{
    use HasFactory;
    
    protected $guarded = [];

    // 👇 THÊM ĐOẠN NÀY
    protected $casts = [
        'expires_at' => 'datetime', // Để dùng hàm so sánh ngày (>, <)
        'is_used' => 'boolean',     // Để dùng true/false
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}