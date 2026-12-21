<?php

namespace App\Providers;

use App\Models\Episode;
use App\Models\Movie;
use App\Models\Series;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\DevCommands;
use Illuminate\Notifications\Messages\MailMessage;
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
        // `composer dev` also runs the scheduler, so promos:sync picks up new episode promos every hour.
        DevCommands::artisan('schedule:work', 'schedule');

        // Short, stable type names in the database (plays, favorites, tokens) instead of class names.
        Relation::enforceMorphMap([
            'episode' => Episode::class,
            'movie' => Movie::class,
            'series' => Series::class,
            'user' => User::class,
        ]);

        // Password-reset emails, in Arabic, link to the web app's reset screen.
        ResetPassword::createUrlUsing(fn (CanResetPassword $user, string $token) => self::resetPasswordUrl($user, $token));
        ResetPassword::toMailUsing(function (CanResetPassword $user, string $token) {
            $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            return (new MailMessage)
                ->subject(__('إعادة تعيين كلمة المرور — سِراج'))
                ->greeting(__('مرحباً،'))
                ->line(__('وصلنا طلب لإعادة تعيين كلمة المرور لحسابك في سِراج.'))
                ->action(__('تعيين كلمة مرور جديدة'), self::resetPasswordUrl($user, $token))
                ->line(__('ينتهي هذا الرابط خلال :minutes دقيقة.', ['minutes' => $minutes]))
                ->line(__('إن لم تطلب ذلك، فتجاهل هذه الرسالة ولن يتغير شيء.'))
                ->salutation(__('فريق سِراج'));
        });
    }

    private static function resetPasswordUrl(CanResetPassword $user, string $token): string
    {
        return rtrim(config('app.frontend_url'), '/').'/reset-password?'.http_build_query([
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
        ]);
    }
}
