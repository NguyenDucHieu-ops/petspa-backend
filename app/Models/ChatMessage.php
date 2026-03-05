<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 
        'receiver_id', 
        'message', 
        'is_read'
    ];

    // 👇 ĐÃ XÓA ĐOẠN $casts ĐỂ TRẢ VỀ GIỜ CHUẨN ISO 8601 (CÓ 'Z')
    // Giúp Frontend tự động chuyển đổi sang giờ Việt Nam chính xác.

    public function sender()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}