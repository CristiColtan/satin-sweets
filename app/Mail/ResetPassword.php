<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// se trimite direct, nu prin coadă: clientul așteaptă linkul
class ResetPassword extends Mailable
{
    public function __construct(public User $user, public string $resetUrl)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Resetează-ți parola');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reset-password',
            text: 'emails.reset-password-text',
            with: ['expireMinutes' => config('auth.passwords.' . config('auth.defaults.passwords') . '.expire')],
        );
    }
}
