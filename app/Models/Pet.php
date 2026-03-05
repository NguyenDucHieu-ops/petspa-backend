<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pet extends Model
{
    use HasFactory;

    protected $table = 'pets';

    protected $fillable = [
        'user_id', 'name', 'species', 'breed', 'weight', 'age_month', 'photo', 'medical_note'
    ];

    public function user() 
    { 
        return $this->belongsTo(User::class, 'user_id'); 
    }

    // 🔥 THÊM QUAN HỆ NÀY ĐỂ FIX LỖI 500
    public function bookings()
    {
        return $this->hasMany(Booking::class, 'pet_id');
    }
    
    public function tags() 
    { 
        return $this->belongsToMany(PetTag::class, 'pet_tag_rel', 'pet_id', 'tag_id'); 
    }

    public function healthRecords()
    {
        return $this->hasMany(HealthRecord::class);
    }
}