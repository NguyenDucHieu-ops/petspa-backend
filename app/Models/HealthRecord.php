<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class HealthRecord extends Model
{
    use HasFactory;
    protected $fillable = [
        'pet_id', 'booking_id', 'weight', 'condition', 
        'vaccine_name', 'vaccine_date', 'next_vaccine_date', 'notes'
    ];

    public function pet() {
        return $this->belongsTo(Pet::class);
    }
}
