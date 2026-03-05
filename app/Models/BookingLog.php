<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingLog extends Model
{
    use HasFactory;

    public $timestamps = false; 

    // TẮT BẢO VỆ MASS ASSIGNMENT
    protected $guarded = []; 

    protected $fillable = [
        'booking_id', 
        'status', 
        'message',
        'created_at' 
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
}