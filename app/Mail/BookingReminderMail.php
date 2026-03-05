<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\Booking;

class BookingReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public $booking;
    public $type; // '1h' hoặc '24h'

    public function __construct(Booking $booking, $type = '1h')
    {
        $this->booking = $booking;
        $this->type = $type;
    }

    public function build()
    {
        $subject = ($this->type == '1h') 
            ? '⏰ GẤP: Sắp đến giờ hẹn làm đẹp cho bé!' 
            : '📅 NHẮC HẸN: Ngày mai bạn có lịch tại PetSpa';

        return $this->subject($subject)
                    ->view('emails.booking-reminder');
    }
}