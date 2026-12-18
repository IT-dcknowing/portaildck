<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Libellés lisibles des actions du journal des activités (affichage seulement).
 * Une action inconnue est reconstituée à partir de ses mots (ex. « article.publication »
 * devient « Article : publication »).
 */
class JournalAffichage
{
    private const ACTIONS = [
        'connexion' => 'Connexion',
        'connexion.echec' => 'Connexion refusée',
        'connexion.bloquee' => 'Connexion bloquée (trop de tentatives)',
        'deconnexion' => 'Déconnexion',
        'administrateur.creation' => 'Compte administrateur créé',
        'administrateur.retrait' => 'Accès administrateur retiré',
        'demande.consultation' => 'Demande consultée',
        'demande.non_lue' => 'Demande marquée non lue',
        'demandes.export' => 'Export des demandes (CSV)',
        'demandes.import' => 'Import des anciennes demandes',
        'demande.enregistrement' => "Échec d'enregistrement d'une demande",
        'formulaire.enregistrement' => "Échec d'enregistrement d'un formulaire",
        'formulaire.notification' => "Échec d'envoi de la notification à l'équipe",
        'erreur.serveur' => 'Erreur serveur',
        'creation.statut' => 'Formalisation : changement de statut',
        'creation.conseiller' => 'Formalisation : conseiller attribué',
        'creation.consultation' => 'Formalisation : réponses lues',
        'creation.pieces' => 'Formalisation : documents reçus cochés',
        'creation.pieces_manquantes' => 'Formalisation : pièces manquantes demandées',
        'creation.piece_consultee' => 'Formalisation : pièce jointe consultée',
        'creation.confirmation' => "Formalisation : échec d'envoi de la confirmation",
        'creation.confirmations' => 'Formalisation : envoi des confirmations',
        'creation.confirmation_renvoyee' => 'Formalisation : confirmation renvoyée',
        'creation.email_rattache' => 'Formalisation : e-mail rattaché à la main',
        'creation.email_ecarte' => 'Formalisation : e-mail non rattaché écarté',
        'creation.email_non_rattache' => 'Formalisation : e-mail reçu non rattaché',
        'creation.email_ignore' => 'Formalisation : e-mail reçu ignoré',
        'creation.releve' => 'Formalisation : relève de la boîte de réception',
        'creation.webhook' => 'Formalisation : webhook e-mail',
        'creation.sans_reponse' => 'Formalisation : prospects sans réponse signalés',
        'creation.dossier' => "Formalisation : échec d'ouverture du dossier",
        'creation.notification' => 'Formalisation : échec de notification du cabinet',
        'creation.refus' => 'Formalisation : opération refusée',
        'profil.modification' => 'Profil du conseiller modifié',
    ];

    private const MOTS = [
        'article' => 'Article', 'actualite' => 'Actualité', 'media' => 'Média', 'medias' => 'Médias',
        'parametres' => 'Paramètres', 'parametre' => 'Paramètre', 'version' => 'Version', 'publication' => 'publication',
        'creation' => 'création', 'modification' => 'modification', 'depublication' => 'dépublication',
        'suppression' => 'suppression', 'archivage' => 'archivage', 'programmation' => 'programmation',
        'import' => 'import', 'restauration' => 'restauration', 'erreur' => 'erreur', 'echec' => 'échec',
    ];

    public static function action(string $action): string
    {
        if (isset(self::ACTIONS[$action])) {
            return self::ACTIONS[$action];
        }
        if (str_starts_with($action, 'formulaire.')) {
            $type = substr($action, strlen('formulaire.'));

            return 'Formulaire : '.(config('demandes.types.'.$type) ?? $type);
        }

        $mots = array_map(
            fn ($m) => self::MOTS[$m] ?? str_replace('_', ' ', $m),
            explode('.', $action)
        );
        $premier = Str::ucfirst(array_shift($mots));

        return $mots ? $premier.' : '.implode(', ', $mots) : $premier;
    }

    public static function classeResultat(string $resultat): string
    {
        return match ($resultat) {
            'succes' => 'a-badge-vert',
            'echec' => 'a-badge-jaune',
            default => 'a-badge-rouge',
        };
    }
}
