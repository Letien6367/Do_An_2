<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ThongBaoLenHang extends Mailable
{
    public function __construct(public array $thongTin) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'An Nhiên chúc mừng bạn trở thành thành viên VIP');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.len-hang-html', text: 'emails.len-hang');
    }
}
