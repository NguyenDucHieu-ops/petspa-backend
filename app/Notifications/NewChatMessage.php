<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewChatMessage extends Notification
{
    use Queueable;

    protected $chatMessage;

    public function __construct($chatMessage)
    {
        $this->chatMessage = $chatMessage;
    }

    // ⭐ QUAN TRỌNG: Khai báo lưu vào database
    public function via($notifiable)
    {
        return ['database']; 
    }

    // Cấu trúc dữ liệu sẽ chui vào cột 'data' trong bảng notifications
    public function toArray($notifiable)
    {
        return [
            'type' => 'chat',
            'title' => '💬 Tin nhắn mới từ Luna',
            'message' => $this->chatMessage->message,
            'link' => '/chat',
            'sender_id' => $this->chatMessage->user_id,
        ];
    }
}