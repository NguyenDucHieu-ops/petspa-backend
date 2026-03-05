<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingNote extends Model
{
    use HasFactory;

    protected $guarded = []; 

    protected $fillable = [
        'booking_id',
        'staff_id', 
'note',// Ghi chú sức khỏe/chẩn đoán (từ BS)
        'medicine',// Đơn thuốc kê (Prescription Text)
        'health_status',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}