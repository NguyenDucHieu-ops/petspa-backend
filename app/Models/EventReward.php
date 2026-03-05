<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventReward extends Model
{
    use HasFactory;

    // Cho phép nhập liệu tất cả các trường
    protected $guarded = [];

    // Khai báo mối quan hệ: Một món quà thuộc về MỘT sự kiện
    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}