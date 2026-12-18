<?php

namespace App\Mail;

use App\Models\DossierCreation;
use App\Services\CreationDossiers;
use App\Support\ContenuFormalisation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Symfony\Component\Mime\Email;

/**
 * E-mail au prospect d'une demande de formalisation :
 *  - « confirmation » : envoyé 5 minutes après la demande (documents selon la forme, questions) ;
 *  - « pieces_manquantes » : demande du cabinet (éléments cochés et message libre).
 * La référence du dossier figure entre crochets dans l'objet ; le prospect répond
 * directement (Reply-To = adresse de réception). Aucun prix, aucun devis.
 */
class DossierCreationMail extends Mailable
{
    use Queueable, SerializesModels;

    public const OBJET_CONFIRMATION = 'Nous avons bien reçu votre demande de formalisation – DC-KNOWING';

    public const OBJET_PIECES = 'Éléments complémentaires pour votre demande de formalisation – DC-KNOWING';

    /**
     * @param  array{pieces?:string[], message?:?string}  $donnees  pour « pieces_manquantes »
     * @param  string|null  $messageId  Message-ID imposé (sans chevrons), enregistré pour rattacher les réponses
     * @param  string[]  $references  Message-ID du fil (le dernier sert d'In-Reply-To)
     */
    public function __construct(
        public DossierCreation $dossier,
        public string $type = 'confirmation',
        public array $donnees = [],
        public ?string $messageId = null,
        public array $references = [],
    ) {}

    public function objet(): string
    {
        $base = $this->type === 'pieces_manquantes' ? self::OBJET_PIECES : self::OBJET_CONFIRMATION;

        return $base.' ['.$this->dossier->reference.']';
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->objet(),
            replyTo: [new Address(CreationDossiers::adresseReception(), 'DC-KNOWING')],
            using: [function (Email $email) {
                $entetes = $email->getHeaders();
                if ($this->messageId) {
                    $entetes->addIdHeader('Message-ID', $this->messageId);
                }
                if ($this->references) {
                    $entetes->addIdHeader('In-Reply-To', end($this->references));
                    $entetes->addIdHeader('References', $this->references);
                }
            }],
        );
    }

    public function content(): Content
    {
        $contenu = ContenuFormalisation::pour($this->dossier);
        $confirmation = $this->type === 'confirmation';

        return new Content(
            view: 'emails.creation.client',
            text: 'emails.creation.client-texte',
            with: [
                'dossier' => $this->dossier,
                'confirmation' => $confirmation,
                'recapitulatif' => $confirmation ? $contenu->recapitulatif() : [],
                'pieces' => $confirmation ? $contenu->pieces() : [],
                'questions' => $confirmation ? $contenu->questions() : [],
                'piecesDemandees' => $confirmation ? [] : array_values($this->donnees['pieces'] ?? []),
                'messageCabinet' => $confirmation ? null : ($this->donnees['message'] ?? null),
                'adresseReception' => CreationDossiers::adresseReception(),
                'extensions' => config('creation.pieces_jointes.extensions', []),
                'tailleMaxMo' => max(1, (int) round(config('creation.pieces_jointes.taille_max_ko', 10240) / 1024)),
                'conseiller' => $this->dossier->conseiller,
            ],
        );
    }
}
