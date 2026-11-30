<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetKosPassword extends ResetPassword
{
    public function toMail($notifiable)
    {
        return (new MailMessage())
            ->subject('Atur ulang kata sandi akun kos')
            ->greeting('Halo, ' . $notifiable->name)
            ->line(
                'Kami menerima permintaan untuk mengatur ulang kata sandi akun kos Anda.',
            )
            ->action('Atur ulang kata sandi', $this->resetUrl($notifiable))
            ->line(
                'Tautan berlaku selama ' .
                    config(
                        'auth.passwords.' .
                            config('auth.defaults.passwords') .
                            '.expire',
                    ) .
                    ' menit.',
            )
            ->line('Abaikan pesan ini jika Anda tidak mengajukan permintaan.')
            ->salutation('Pengelola Kos');
    }
}
