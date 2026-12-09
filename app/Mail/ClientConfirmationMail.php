<?php

namespace App\Mail;

use App\Services\FormSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Accusé de réception envoyé au client après chaque formulaire du portail.
 */
class ClientConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    /** Texte d'introduction et prochaines étapes, par type de demande. */
    private const COPY = [
        'cga' => [
            'intro' => "Nous avons bien reçu votre demande d'adhésion au Centre de Gestion Agréé DC-KNOWING.",
            'next'  => "Un conseiller vous contacte sous 48 h ouvrées pour valider votre dossier et vous indiquer les pièces à fournir (RCCM, statuts, pièce d'identité du dirigeant, DFE).",
        ],
        'creation' => [
            'intro' => "Nous avons bien reçu votre demande de création d'entreprise.",
            'next'  => "Un juriste vous contacte sous 48 h ouvrées pour préparer vos statuts et lancer les formalités.",
        ],
        'modification' => [
            'intro' => "Nous avons bien reçu votre demande de modification d'entreprise.",
            'next'  => "Un juriste vous contacte sous 48 h ouvrées pour étudier la modification et la liste des pièces nécessaires.",
        ],
        'radiation' => [
            'intro' => "Nous avons bien reçu votre demande de radiation d'entreprise.",
            'next'  => "Un juriste vous contacte sous 48 h ouvrées pour vous accompagner dans la clôture de votre entreprise.",
        ],
        'contact' => [
            'intro' => 'Nous avons bien reçu votre message.',
            'next'  => 'Un conseiller vous répond sous 48 h ouvrées.',
        ],
        'formation' => [
            'intro' => 'Nous avons bien reçu votre pré-inscription à la formation.',
            'next'  => 'Notre équipe formation vous contacte sous 48 h ouvrées pour confirmer les dates et les modalités.',
        ],
        'evenement' => [
            'intro' => 'Votre inscription est bien enregistrée : nous vous attendons au siège du cabinet.',
            'next'  => 'Un conseiller vous appelle la veille pour confirmer votre venue. Pensez à apporter vos derniers états financiers si vous souhaitez un diagnostic.',
        ],
        'devis' => [
            'intro' => 'Nous avons bien reçu votre demande de devis.',
            'next'  => 'Un conseiller vous envoie une proposition détaillée sous 48 h ouvrées.',
        ],
    ];

    public function __construct(
        public string $type,
        public ?string $clientName,
        public array $summary = []
    ) {
    }

    public function envelope(): Envelope
    {
        $label = FormSubmission::TYPES[$this->type] ?? 'Votre demande';

        return new Envelope(
            subject: "{$label} : demande bien reçue (DC-KNOWING)",
            replyTo: [new Address(config('dck.reply_to'), 'DC-KNOWING')],
        );
    }

    public function content(): Content
    {
        $copy = self::COPY[$this->type] ?? self::COPY['contact'];

        return new Content(
            view: 'emails.client_confirmation',
            with: [
                'label'   => FormSubmission::TYPES[$this->type] ?? 'Votre demande',
                'name'    => $this->clientName,
                'intro'   => $copy['intro'],
                'next'    => $copy['next'],
                'summary' => $this->summary,
                'phone'   => config('dck.contact_phone'),
                'email'   => config('dck.contact_email'),
            ],
        );
    }
}
