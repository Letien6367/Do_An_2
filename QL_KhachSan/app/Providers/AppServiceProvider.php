<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (config('phan_quyen') as $permissions) {
            foreach ($permissions as $permission) {
                Gate::define($permission, fn (User $user) => $user->dang_hoat_dong
                    && in_array($permission, config('phan_quyen.'.$user->vai_tro, []), true));
            }
        }

        RateLimiter::for('password-email', fn (Request $request) => Limit::perMinute(6)->by($request->ip()));
        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        ResetPassword::toMailUsing(function (User $user, #[\SensitiveParameter] string $token) {
            // Fragment chỉ được trình duyệt đọc để mã không nằm trong URL gửi lên server.
            $url = rtrim(config('app.url'), '/').route('password.reset', absolute: false).'#'.http_build_query([
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], encoding_type: PHP_QUERY_RFC3986);

            $message = (new MailMessage)
                ->subject('Đặt lại mật khẩu')
                ->greeting('Xin chào!')
                ->line('Bạn nhận được email này vì có yêu cầu đặt lại mật khẩu cho tài khoản của bạn.')
                ->action('Đặt lại mật khẩu', $url)
                ->line('Liên kết có hiệu lực trong '.config('auth.passwords.users.expire').' phút.')
                ->line('Nếu bạn không gửi yêu cầu này, bạn có thể bỏ qua email.')
                ->salutation(config('app.name'));

            return config('mail.default') === 'log' ? $message->mailer('smtp') : $message;
        });
    }
}
