<?php

namespace App\Mail;

use App\Models\DossierCreation;
use App\Services\CreationDossiers;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Message au client à chaque étape du parcours de création (spécification §5).
 * Un seul gabarit (emails/creation/client) ; le contenu dépend de l'événement.
 */
class DossierCreationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public DossierCreation $dossier, public string $evenement, public array $donnees = []) {}

    /** [objet, titre, paragraphes] par événement. */
    public function contenu(): array
    {
        $ref = $this->dossier->reference;
        $d = $this->donnees;

        return match ($this->evenement) {
            'nouvelle' => ["Votre demande de création {$ref} : pièces et paiement", 'Votre demande est bien reçue', [
                "Votre dossier porte la référence {$ref}. Votre conseiller le suit à chaque étape.",
                "Vous trouverez ci-dessous la liste des pièces à fournir pour votre forme juridique et les moyens de paiement. Vous pouvez déposer vos pièces dans votre espace de suivi, les envoyer par e-mail en indiquant la référence, ou les apporter au cabinet.",
                "Dans votre espace de suivi, répondez aux 4 questions (associés, activité, local, nom souhaité) : votre conseiller pourra alors établir votre devis.",
            ]],
            'code' => ["Votre code d'accès au suivi du dossier {$ref}", "Votre code d'accès", [
                "Voici votre code pour ouvrir l'espace de suivi du dossier {$ref}. Ne le communiquez à personne.",
            ]],
            'infos_completees' => ["Dossier {$ref} : merci, votre devis arrive", 'Merci, votre devis arrive', [
                'Vos informations sont bien enregistrées. Votre conseiller prépare votre devis et vous le transmet dans votre espace de suivi.',
            ]],
            'devis_envoye' => ["Dossier {$ref} : votre devis est disponible", 'Votre devis est disponible', [
                'Votre conseiller a publié votre devis. Ouvrez votre espace de suivi pour le consulter et cliquer sur « Accepter le devis ».',
            ]],
            'paiement_prevu_cabinet' => ["Dossier {$ref} : paiement au cabinet", 'Paiement prévu au cabinet', [
                'Vous avez choisi de régler au cabinet. Un reçu vous sera envoyé dès l\'encaissement. Les démarches commencent après le paiement.',
            ]],
            'paiement_en_verification' => ["Dossier {$ref} : paiement reçu, en cours de vérification", 'Paiement reçu, en cours de vérification', [
                'Nous avons bien reçu votre preuve de paiement. Votre conseiller la vérifie et vous confirme sa validation par e-mail.',
            ]],
            'paye' => ["Dossier {$ref} : paiement validé, reçu et prochaines étapes", 'Paiement validé', array_values(array_filter([
                'Votre paiement est validé. Ce message vaut reçu.',
                isset($d['montant']) ? 'Montant reçu : '.number_format((int) $d['montant'], 0, ',', ' ').' F CFA ('.($d['mode_libelle'] ?? '').').' : null,
                'Prochaine étape : transmettre toutes les pièces demandées. Dès qu\'elles sont validées, votre conseiller vous propose un rendez-vous de signature.',
            ]))],
            'paiement_refuse' => ["Dossier {$ref} : paiement non confirmé", 'Paiement non confirmé', [
                'Votre conseiller n\'a pas pu confirmer votre paiement.',
                'Motif : '.($d['motif'] ?? 'non précisé').'.',
                'Vous pouvez déposer une nouvelle preuve dans votre espace de suivi ou contacter votre conseiller.',
            ]],
            'piece_a_refaire' => ["Dossier {$ref} : une pièce est à refaire", 'Une pièce est à refaire', [
                'Pièce : '.($d['piece'] ?? '').'.',
                'Commentaire de votre conseiller : '.($d['commentaire'] ?? '').'.',
                'Déposez la nouvelle version dans votre espace de suivi.',
            ]],
            'pieces_completes' => ["Dossier {$ref} : dossier complet", 'Dossier complet, rendez-vous de signature', [
                'Toutes vos pièces sont validées. Votre conseiller vous contacte pour fixer le rendez-vous de signature des actes.',
            ]],
            'depose_cepici' => ["Dossier {$ref} : déposé au CEPICI", 'Votre dossier est déposé', [
                'Votre dossier est déposé au CEPICI (n° '.($this->dossier->cepici_numero ?: 'en attente').').',
            ]],
            'rccm_obtenu', 'dfe_obtenue', 'document_disponible' => ["Dossier {$ref} : un document est disponible", 'Un document est disponible', [
                ($d['document'] ?? 'Un nouveau document').' est disponible dans « Mes documents », dans votre espace de suivi.',
            ]],
            'cloture' => ["Dossier {$ref} : votre entreprise est créée", 'Merci pour votre confiance', [
                'Votre dossier de création est clôturé. Tous vos documents restent disponibles dans votre espace de suivi.',
                'Pour la suite (comptabilité, déclarations, paie), votre conseiller peut vous proposer un accompagnement adapté à votre nouvelle entreprise.',
            ]],
            'relance' => ["Dossier {$ref} : il manque encore quelques éléments", 'Il manque encore quelques éléments', [
                'Pour avancer, votre dossier attend : '.($d['manque'] ?? 'des éléments').'.',
                'Ouvrez votre espace de suivi ou répondez à cet e-mail en indiquant la référence.',
            ]],
            'relance_casier' => ["Dossier {$ref} : casier judiciaire à transmettre", 'Casier judiciaire à transmettre', [
                'Votre entreprise a été immatriculée avec une déclaration sur l\'honneur. L\'extrait de casier judiciaire doit être transmis dans les 75 jours suivant l\'immatriculation.',
            ]],
            default => ["Dossier {$ref} : mise à jour", 'Votre dossier a avancé', [
                'Nouveau statut : '.$this->dossier->libelleStatut().'.',
            ]],
        };
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->contenu()[0].' (DC-KNOWING)',
            replyTo: [new Address((string) config('dck.reply_to', 'infos@dc-knowing.com'), 'DC-KNOWING')],
        );
    }

    public function content(): Content
    {
        [, $titre, $paragraphes] = $this->contenu();

        return new Content(view: 'emails.creation.client', with: [
            'titre' => $titre,
            'paragraphes' => $paragraphes,
            'dossier' => $this->dossier,
            'evenement' => $this->evenement,
            'code' => $this->donnees['code'] ?? null,
            'lien' => CreationDossiers::lienSuivi($this->dossier),
            'avecPieces' => in_array($this->evenement, ['nouvelle', 'relance', 'paye'], true),
            'avecPaiement' => in_array($this->evenement, ['nouvelle', 'devis_envoye', 'paiement_refuse'], true),
            'moyens' => config('creation.paiement', []),
        ]);
    }
}
