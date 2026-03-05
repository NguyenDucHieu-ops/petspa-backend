<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    protected $fillable = [
        'name', 'email', 'phone', 'topic', 'message', 'image', 
        'admin_reply', 'reply_image', 'replied_by', 'status'
    ];
}