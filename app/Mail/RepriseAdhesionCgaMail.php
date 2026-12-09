<?php

namespace App\Mail;

use App\Models\AdhesionRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Lien de reprise du brouillon d'adhésion au CGA (URL signée, 30 jours).
 */
class RepriseAdhesionCgaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public AdhesionRequest $demande)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Votre demande d\'adhésion au CGA : lien pour la reprendre (DC-KNOWING)',
            replyTo: [new Address(config('dck.reply_to'), 'DC-KNOWING')],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.cga-reprise',
            with: [
                'demande' => $this->demande,
                'lien' => $this->demande->lienReprise(),
                'phone' => config('dck.contact_phone'),
                'email' => config('dck.contact_email'),
            ],
        );
    }
}
