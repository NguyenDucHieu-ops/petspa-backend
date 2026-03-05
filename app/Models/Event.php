<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    // Cho phép nhập liệu tất cả các trường (name, start_date...)
    protected $guarded = [];

    // Khai báo mối quan hệ: Một sự kiện có NHIỀU phần quà
    public function rewards()
    {
        return $this->hasMany(EventReward::class);
    }
}