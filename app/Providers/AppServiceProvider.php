<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        if ($this->app->isProduction() && str_starts_with(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
        ResetPassword::toMailUsing(function (User $user, string $token): MailMessage {
            return (new MailMessage)
                ->subject('Redefina sua senha - Pet Donation')
                ->greeting('Olá, '.$user->name.'!')
                ->line('Recebemos um pedido para redefinir a senha da sua conta no Pet Donation.')
                ->action('Redefinir minha senha', route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]))
                ->line('Este link é válido por '.config('auth.passwords.users.expire').' minutos.')
                ->line('Se você não pediu essa alteração, ignore este e-mail. Sua senha não foi alterada.')
                ->salutation('Equipe Pet Donation');
        });
    }
}
