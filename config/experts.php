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
 * ─── Équipes de rédaction citées dans le recueil d'articles piliers ───────────
 * Chaque entrée porte le nom d'équipe tel qu'il figure dans le recueil. Elles
 * restent NON PUBLIÉES (biographie vide) : un article n'est donc pas visible
 * tant que la direction n'a pas rédigé une présentation réelle de l'équipe
 * (composition, missions) ET, pour le fond, désigné un relecteur nommé.
 * Ne rien inventer : ni nom de personne, ni diplôme, ni agrément.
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

    // Relecteur métier des articles : à renseigner avec le nom réel, la fonction
    // et les qualifications vérifiables de la personne qui relit réellement.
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

    'pole-ingenierie-comptable' => [
        'nom'            => "Équipe d'Ingénierie Comptable DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['comptabilite-ohada'],
        'mis_a_jour'     => null,
    ],

    'pole-conseil-audit' => [
        'nom'            => "Pôle Conseil & Audit DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['comptabilite-ohada'],
        'mis_a_jour'     => null,
    ],

    'pole-transformation-digitale' => [
        'nom'            => "Pôle Transformation Digitale DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['facturation-digitalisation'],
        'mis_a_jour'     => null,
    ],

    'pole-fiscalite-contentieux' => [
        'nom'            => "Pôle Fiscalité & Contentieux DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['fiscalite'],
        'mis_a_jour'     => null,
    ],

    'pole-conseil-fiscal' => [
        'nom'            => "Pôle Conseil Fiscal DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['fiscalite'],
        'mis_a_jour'     => null,
    ],

    'pole-veille-reglementaire' => [
        'nom'            => "Pôle Veille Réglementaire DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['fiscalite'],
        'mis_a_jour'     => null,
    ],

    'pole-audit-social-paie' => [
        'nom'            => "Pôle Audit Social & Paie DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['paie-rh'],
        'mis_a_jour'     => null,
    ],

    'pole-droit-social-paie' => [
        'nom'            => "Pôle Droit Social & Paie DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['paie-rh'],
        'mis_a_jour'     => null,
    ],

    'pole-droit-du-travail' => [
        'nom'            => "Pôle Droit du Travail DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['paie-rh'],
        'mis_a_jour'     => null,
    ],

    'pole-droit-du-travail-contentieux' => [
        'nom'            => "Pôle Droit du Travail & Contentieux DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['juridique'],
        'mis_a_jour'     => null,
    ],

    'pole-droit-fiscal-numerique' => [
        'nom'            => "Pôle Droit Fiscal Numérique DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['facturation-digitalisation'],
        'mis_a_jour'     => null,
    ],

    'pole-architecture-logicielle' => [
        'nom'            => "Pôle Architecture Logicielle DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['facturation-digitalisation'],
        'mis_a_jour'     => null,
    ],

    'pole-cybersecurite-donnees' => [
        'nom'            => "Pôle Cybersécurité & Données Personnelles DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['facturation-digitalisation'],
        'mis_a_jour'     => null,
    ],

    'pole-droit-des-societes' => [
        'nom'            => "Pôle Droit des Sociétés DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['juridique'],
        'mis_a_jour'     => null,
    ],

    'pole-conformite-lcb' => [
        'nom'            => "Pôle Conformité & Lutte contre le Blanchiment DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['juridique'],
        'mis_a_jour'     => null,
    ],

    'pole-finance-entreprise' => [
        'nom'            => "Pôle Finance d'Entreprise & Ingénierie DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['pilotage-financement'],
        'mis_a_jour'     => null,
    ],

    'comite-check-up-360' => [
        'nom'            => "Comité d'Organisation CHECK-UP 360 & DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['pilotage-financement'],
        'mis_a_jour'     => null,
    ],

    'pole-organisation-management' => [
        'nom'            => "Pôle Organisation & Management DC-KNOWING",
        'fonction'       => 'Équipe de rédaction du cabinet',
        'qualifications' => [],
        'biographie'     => '', // à rédiger : composition et missions réelles de l'équipe
        'photo'          => null,
        'linkedin'       => null,
        'domaines'       => ['pilotage-financement'],
        'mis_a_jour'     => null,
    ],
];
