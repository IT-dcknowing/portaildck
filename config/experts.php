<?php

/*
|--------------------------------------------------------------------------
| Auteurs et experts du centre de ressources (/experts/{slug})
|--------------------------------------------------------------------------
| Un expert n'est PUBLIÉ (page /experts/{slug}, lien depuis ses articles,
| balisage Person) que si `nom`, `fonction` ET `biographie` sont renseignés.
| Tant qu'un de ces champs est vide, sa page répond 404 et ses articles ne
| sont pas publiés (voir resources/content/ressources/README.md).
|
| N'indiquer que des informations RÉELLES et VÉRIFIÉES :
| - slug          : identifiant d'URL (minuscules, tirets), référencé par le
|                   champ `auteur` / `relecteur` des articles ;
| - nom           : nom complet tel qu'il doit apparaître publiquement ;
| - fonction      : fonction exacte au sein du cabinet ;
| - qualifications: diplômes, inscriptions à un ordre, agréments… exacts et
|                   vérifiés (liste de chaînes) ; laisser [] si aucun ;
| - biographie    : texte public (un ou plusieurs paragraphes séparés par
|                   une ligne vide) ;
| - photo         : chemin dans public/ (ex. images/experts/nom.webp) ou null ;
| - linkedin      : URL du profil LinkedIn OFFICIEL de la personne, ou null ;
| - domaines      : axes d'expertise (slugs de config/ressources.php) ;
| - mis_a_jour    : date (AAAA-MM-JJ) de la dernière modification du profil.
|
| L'entrée ci-dessous est un modèle vide, à dupliquer et compléter.
*/

/*
 * ─── Auteur des articles du recueil ───────────────────────────────────────────
 * Il n'y a pas d'équipe de rédaction distincte : les articles sont rédigés par
 * le cabinet DC-KNOWING (ingénierie comptable, fiscale, sociale et digitale).
 * L'entrée reste NON PUBLIÉE tant que `biographie` est vide : à rédiger avec
 * des informations réelles et vérifiables (activité, agréments en vigueur,
 * date de création). Ne rien inventer.
 */
return [
    'exemple-auteur' => [
        'nom'            => '',
        'fonction'       => '',
        'qualifications' => [],
        'biographie'     => '',
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => [],
        'mis_a_jour'     => null,
    ],

    'dc-knowing' => [
        'nom'            => 'DC-KNOWING',
        'fonction'       => 'Cabinet d\'ingénierie comptable, fiscale, sociale et digitale',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : présentation réelle du cabinet
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['comptabilite-ohada', 'fiscalite', 'paie-rh', 'facturation-digitalisation', 'juridique', 'pilotage-financement'],
        'mis_a_jour'     => null,
    ],

    // Relecteur métier : à renseigner avec le nom réel, la fonction et les
    // qualifications vérifiables de la personne qui relit réellement.
    'directeur-general' => [
        'nom'            => '',
        'fonction'       => 'Directeur Général, Expert-Comptable Agréé',
        'qualifications' => [],
        'biographie'     => '',
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => [],
        'mis_a_jour'     => null,
    ],
];
