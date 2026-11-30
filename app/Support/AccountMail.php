<?php

namespace App\Support;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class AccountMail
{
    public static function ready(): bool
    {
        $name = config('mail.default');
        return !in_array(
            config("mail.mailers.$name.transport"),
            [null, 'log', 'array'],
            true,
        ) || app()->runningUnitTests();
    }

    public static function deliver(
        string $email,
        string $subject,
        string $text,
    ): void {
        Mail::raw(
            $text,
            fn($message) => $message->to($email)->subject($subject),
        );
    }

    public static function useConfiguredHost(): void
    {
        URL::forceRootUrl(config('app.url'));
        if (str_starts_with(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
