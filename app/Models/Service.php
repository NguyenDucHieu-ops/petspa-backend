<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model {
    // Thêm 'type' để định danh loại dịch vụ (grooming, vet_exam, boarding, etc.)
    protected $fillable = ['name', 'description', 'image', 'duration_minutes', 'type']; 

    public function prices() { return $this->hasMany(ServicePrice::class); }
    
    public function getPriceForWeight($weight) {
        return $this->prices()
            ->where('min_weight', '<=', $weight)
            ->where('max_weight', '>=', $weight)
            ->first()?->price ?? 0;
    }
}