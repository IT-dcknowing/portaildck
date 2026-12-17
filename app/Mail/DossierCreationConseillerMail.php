<?php

namespace App\Mail;

use App\Models\DossierCreation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Notification au conseiller (nouvelle demande, preuve de paiement, pièce déposée, alerte J+7). */
class DossierCreationConseillerMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public DossierCreation $dossier, public string $sujet, public string $texte) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->sujet.' : '.$this->dossier->reference);
    }

    public function content(): Content
    {
        $lien = \Illuminate\Support\Facades\Route::has('admin.creations.show')
            ? route('admin.creations.show', $this->dossier)
            : url('/admin');

        return new Content(view: 'emails.creation.conseiller', with: ['dossier' => $this->dossier, 'texte' => $this->texte, 'lien' => $lien]);
    }
}
