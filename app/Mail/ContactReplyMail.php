<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ContactReplyMail extends Mailable
{
    use Queueable, SerializesModels;

    public $contact;
    public $replyContent;
    public $replyImage; // Thêm biến chứa đường dẫn ảnh

    public function __construct($contact, $replyContent, $replyImage = null)
    {
        $this->contact = $contact;
        $this->replyContent = $replyContent;
        $this->replyImage = $replyImage;
    }

    public function build()
    {
        $email = $this->subject('Phản hồi từ PetSpa: ' . $this->contact->topic)
                      ->view('emails.contact_reply');

        // Nếu admin có gửi kèm ảnh -> Đính kèm vào mail
        if ($this->replyImage) {
            // public_path('storage/...') trỏ đến file thực tế trong máy
            $email->attach(public_path('storage/' . $this->replyImage));
        }

        return $email;
    }
}