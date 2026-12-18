<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Notification interne du suivi des demandes de formalisation : réponse du
 * prospect, e-mail non rattaché, échec d'envoi, prospect sans réponse.
 */
class AlerteCabinetMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param  array<string,string>  $lignes  [libellé => valeur] */
    public function __construct(
        public string $sujet,
        public string $texte,
        public array $lignes = [],
        public ?string $lien = null,
        public string $bouton = 'Ouvrir dans l\'administration',
        public ?string $extrait = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->sujet);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.creation.alerte');
    }
}
