<?php

namespace App\Events;

use App\Models\Booking;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BookingStatusUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $booking;
    public $petName;

    public function __construct(Booking $booking)
    {
        $this->booking = $booking;
        $this->petName = $booking->pet->name ?? 'Thú cưng';
    }

    public function broadcastOn(): array
    {
        // Gửi vào kênh riêng của user đó
        return [
            new PrivateChannel('bookings.' . $this->booking->user_id),
        ];
    }

    public function broadcastAs()
    {
        return 'status.updated'; // Tên sự kiện để Frontend bắt
    }
}