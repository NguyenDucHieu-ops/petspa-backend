<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PetTag extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'color_code'];

    // Quan hệ Nhiều-Nhiều: 1 Tag gắn cho nhiều Pet
    // Cần chỉ định rõ tên bảng trung gian là 'pet_tag_rel' như trong Migration
    public function pets()
    {
        return $this->belongsToMany(Pet::class, 'pet_tag_rel', 'tag_id', 'pet_id');
    }
}