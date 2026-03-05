<?php

namespace App\Events;
use Illuminate\Support\Facades\Log; // Nhớ thêm dòng này ở trên cùng
use App\Models\ChatMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;

    public function __construct(ChatMessage $message)
    {
        $this->message = $message;
    }

    public function broadcastOn(): array
    {
        Log::info('Dang ban tin nhan len kenh: ' . $this->message->id); // <--- Thêm dòng này
        $channels = [
            new PrivateChannel('chat.admin'), // Admin/Lễ tân luôn nhận để cập nhật danh sách chat
        ];

        // Gửi vào channel của người nhận (để cái chuông của họ nhảy số)
        if ($this->message->receiver_id) {
            $channels[] = new PrivateChannel('chat.' . $this->message->receiver_id);
        }

        // Gửi vào channel của người gửi (để đồng bộ nếu họ mở nhiều tab)
        $channels[] = new PrivateChannel('chat.' . $this->message->user_id);

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }
}