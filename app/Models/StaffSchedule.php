<?php

// app/Models/StaffSchedule.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffSchedule extends Model
{
    protected $fillable = ['user_id', 'work_date', 'start_time', 'end_time', 'status', 'note'];

    public function user() {
        return $this->belongsTo(User::class);
    }
}
