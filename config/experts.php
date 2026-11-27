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
];
