<?php

namespace App\Services;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class RedefinirSenhaDoadorNotification extends ResetPassword
{
    /**
     * @param  mixed  $notifiable
     */
    public function toMail($notifiable): MailMessage
    {
        $base = rtrim((string) config('app.url'), '/');
        $url = $base.route('usuario.nova-senha', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false);

        return (new MailMessage)
            ->subject('Redefina sua senha — Hemoglovida')
            ->line('Recebemos um pedido para redefinir a senha da sua conta Hemoglovida.')
            ->action('Redefinir senha', $url)
            ->line('Este link expira em '.config('auth.passwords.doadores.expire').' minutos.')
            ->line('Se você não fez esse pedido, ignore esta mensagem.');
    }
}
