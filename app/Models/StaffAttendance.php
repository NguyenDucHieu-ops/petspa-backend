<?php
// app/Models/StaffAttendance.php

// app/Models/StaffAttendance.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffAttendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'check_in_time',
        'check_out_time',
        'duration_minutes', 
        'date_worked', 
        'status', 
    ];

    protected $casts = [
        'check_in_time' => 'datetime',
        'check_out_time' => 'datetime',
        'date_worked' => 'date',
        'status' => 'string',
        'duration_minutes' => 'integer', 
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}