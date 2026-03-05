<?php
// app/Models/LoyaltyTransaction.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoyaltyTransaction extends Model
{
    use HasFactory;
    
    // 💡 Thêm các trường được phép gán giá trị khi dùng LoyaltyTransaction::create()
    protected $fillable = [
        'user_id',
        'points_change',
        'reason',
        
        // 'transaction_date' không cần vì dùng useCurrent() trong migration
    ];
    protected $casts = [
        'transaction_date' => 'datetime',
    ];
    // Đảm bảo quan hệ với User Model tồn tại
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}