<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServicePrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id', 
        'min_weight', 
        'max_weight', 
        'price'
    ];

    // Quan hệ: Giá này thuộc về Dịch vụ nào
    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}