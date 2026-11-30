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
 * Il n'y a pas d'équipe de rédaction distincte : les articles sont signés
 * « Rédigé par le Pôle Conseil — DC-KNOWING CGA », sans validation nominative.
 * L'auteur est le cabinet lui-même (`organisation` => true : balisage
 * Organization). Informations fournies par la direction du cabinet.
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
        'nom'            => 'Pôle Conseil — DC-KNOWING CGA',
        'fonction'       => 'Cabinet de conseil en gestion, comptabilité, fiscalité, droit des affaires, RH et transformation digitale',
        'qualifications' => [
            'Société à responsabilité limitée au capital de 1 000 000 F CFA, immatriculée au RCCM sous le n° CI-ABJ-2018-B-31734',
            'Centre de gestion agréé (CGA), agrément n° 296',
            'Structure de formation et d’accompagnement professionnelle habilitée et agréée par le FDFP',
        ],
        'biographie'     => <<<'TXT'
DC-KNOWING (DC Knowing) est un cabinet spécialisé dans le conseil en gestion, l'assistance comptable, juridique et fiscale et la transformation digitale. Constitué sous la forme d'une société à responsabilité limitée (SARL), il est immatriculé au Registre du commerce et du crédit mobilier sous le n° CI-ABJ-2018-B-31734, avec le compte contribuable n° 1864699 A. Son siège est à Abidjan (Cocody, Riviera Bonoumin, Riviera 2). Il déploie ses prestations sous la signature « The bespoke partner », le partenaire sur mesure.

Sa mission est d'offrir des services de haute technicité en comptabilité (SYSCOHADA révisé), en droit des affaires (droit OHADA), en fiscalité ivoirienne et en gestion sociale, afin de libérer les dirigeants des contraintes administratives et de les accompagner dans leur mise en conformité réglementaire. Son approche repose sur l'écoute des enjeux du client, la conformité au Code général des impôts, au Code du travail et aux règles comptables SYSCOHADA, et la proximité, avec des outils digitaux connectés.

Le cabinet intervient dans six domaines : comptabilité et audit ; fiscalité et déclarations ; droit des affaires et secrétariat juridique ; ressources humaines et paie ; ingénierie financière et levée de fonds ; formation professionnelle. Il combine l'expertise d'un cabinet de conseil et l'édition de ses propres logiciels interconnectés, La Suite Flow (Compta Flow, RH Flow, Sell Flow, GP Flow, Legal Flow, Task Flow, ATS Flow).

La direction générale est assurée par Monsieur Keyman-Bi Irie Constant, Directeur Général et Directeur Associé. Une équipe permanente d'environ 13 collaborateurs (experts-comptables, contrôleurs de gestion, juristes, fiscalistes, développeurs et assistants) intervient auprès des TPE, PME et grands comptes.

Contact : infos@dc-knowing.com · +225 27 22 42 14 43 · +225 07 67 13 19 93.
TXT,
        'photo'          => null,
        'linkedin'       => null,
        'organisation'   => true,
        'domaines'       => ['comptabilite-ohada', 'fiscalite', 'paie-rh', 'facturation-digitalisation', 'juridique', 'pilotage-financement'],
        'mis_a_jour'     => '2026-11-30',
    ],

];
