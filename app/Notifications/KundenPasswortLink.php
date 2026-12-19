<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/** „Passwort vergessen“ für Kunden: deutsche Mail im Habaneando-Layout, Link mit Kundennummer statt E-Mail-Adresse. */
class KundenPasswortLink extends ResetPassword
{
    public function toMail($notifiable)
    {
        $link = $this->resetUrl($notifiable);

        return (new MailMessage)
            ->subject('Neues Passwort für dein Habaneando-Konto')
            ->action('Passwort festlegen', $link)
            ->view('emails.konto.passwort-link', [
                'vorname' => $notifiable->first_name,
                'link' => $link,
                'minuten' => config('auth.passwords.customers.expire'),
            ]);
    }

    protected function resetUrl($notifiable)
    {
        return $notifiable->passwortLink($this->token);
    }
}
