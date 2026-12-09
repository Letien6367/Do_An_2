<?php

namespace App\Notifications;

use App\Services\KhoiPhucMatKhau;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MaDatLaiMatKhau extends Notification
{
    public function __construct(#[\SensitiveParameter] public readonly string $otp) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->mailer(config('mail.otp_mailer'))
            ->subject('Mã OTP đặt lại mật khẩu – Khách sạn An Nhiên')
            ->greeting('Xin chào!')
            ->line('Mã OTP của bạn là '.$this->otp)
            ->line('Nhập mã này trên trang quên mật khẩu trong '.KhoiPhucMatKhau::PHUT_HIEU_LUC.' phút.')
            ->line('Nếu bạn không yêu cầu đổi mật khẩu, hãy bỏ qua thư này.');
    }
}
