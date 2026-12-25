<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BoasVindas extends Mailable
{
    public function __construct(public User $usuario) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Bem-vindo(a), '.$this->usuario->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.boas-vindas',
            text: 'emails.boas-vindas-texto',
        );
    }
}
