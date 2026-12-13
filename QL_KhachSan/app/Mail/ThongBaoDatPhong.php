<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ThongBaoDatPhong extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $thongTin) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->thongTin['loai'] === 'huy' ? 'Xác nhận hủy đặt phòng ' : 'Xác nhận đặt phòng ').$this->thongTin['ma']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.dat-phong-html', text: 'emails.dat-phong');
    }
}
