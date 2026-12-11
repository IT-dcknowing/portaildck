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
