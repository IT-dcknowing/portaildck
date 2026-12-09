<?php

/*
|--------------------------------------------------------------------------
| SEO / GEO du portail DC-KNOWING
|--------------------------------------------------------------------------
| Source unique des métadonnées publiques : URL canonique, registre des
| pages (title, description, image, lastmod), entité Organisation (JSON-LD),
| politique des robots (moteurs, IA) et IndexNow.
|
| Règle : aucune donnée inventée. Un champ « à fournir » reste vide / null
| et n'est ni affiché ni balisé tant que le cabinet ne l'a pas validé.
*/

return [

    // Hôte canonique, sans slash final. Toutes les URL absolues (canonical,
    // og:url, sitemaps, robots.txt, llms.txt, JSON-LD) en dépendent.
    'base_url' => rtrim((string) env('DCK_CANONICAL_URL', 'https://portaildck.dc-knowing.com'), '/'),

    'site_name'      => 'DC-KNOWING',
    'title_suffix'   => ' | DC-KNOWING',
    'locale'         => 'fr_CI',  // Open Graph
    'language'       => 'fr-CI',  // <html lang>, JSON-LD inLanguage
    'default_robots' => 'index,follow,max-image-preview:large',

    // Image sociale par défaut (1200 × 630), chemin relatif à public/.
    'default_image' => 'images/og/dc-knowing-partage.png',

    // Valeurs de repli pour une page absente du registre.
    'default_title'       => 'Cabinet de gestion et de conseil | DC-KNOWING',
    'default_description' => "DC-KNOWING accompagne les entreprises en Côte d'Ivoire : formalités juridiques, comptabilité, fiscalité, CGA, paie, formation et solutions digitales Flow.",

    /*
    | Entité Organisation (JSON-LD, @id {base_url}/#organization).
    | Type ProfessionalService (sous-type de LocalBusiness / Organization) :
    | cabinet de services professionnels avec un siège qui reçoit ses clients.
    */
    'organization' => [
        'type'        => 'ProfessionalService',
        'name'        => 'DC-KNOWING',
        'legal_name'  => 'DC-KNOWING SARL',
        'description' => "Cabinet d'accompagnement et de conseil aux entreprises en Côte d'Ivoire : juridique, comptabilité, fiscalité, CGA, paie et RH, formation et solutions digitales Flow.",
        'logo'        => 'images/logo-dc-knowing-noir.png',
        'email'       => 'infos@dc-knowing.com',
        'telephones'  => ['+225 27 22 42 14 43', '+225 07 67 13 19 93'],
        'address'     => [
            'streetAddress'   => 'Cocody Riviera 2, Collège André Malraux',
            'addressLocality' => 'Abidjan',
            'addressCountry'  => 'CI',
        ],
        // Profils sociaux OFFICIELS contrôlés par le cabinet (LinkedIn, Facebook…).
        // À fournir : tant que la liste est vide, aucun sameAs n'est émis.
        'same_as' => [],
    ],

    /*
    | Registre des pages publiques indexables, par nom de route.
    | nom : libellé court (llms.txt) · lastmod : date du dernier changement
    | substantiel du contenu (Y-m-d) : à mettre à jour avec le contenu.
    */
    'pages' => [
        'landingpage.index' => [
            'nom'         => 'Accueil',
            'title'       => 'Cabinet de conseil aux entreprises à Abidjan | DC-KNOWING',
            'description' => "DC-KNOWING accompagne les entreprises en Côte d'Ivoire : création et formalités juridiques, comptabilité OHADA, fiscalité, CGA, paie, formation et outils Flow.",
            'lastmod'     => '2026-11-27',
        ],
        'services.offres' => [
            'nom'         => 'Nos offres',
            'title'       => 'Offres annuelles comptables et fiscales | DC-KNOWING',
            'description' => "Comparez les offres annuelles DC-KNOWING selon votre chiffre d'affaires : déclarations TEE, supervision comptable, CNPS et DISA, paie et veille fiscale.",
            'lastmod'     => '2026-11-27',
        ],
        'services.cga' => [
            'nom'         => 'Centre de Gestion Agréé (CGA)',
            'title'       => 'Adhésion au Centre de Gestion Agréé (CGA) | DC-KNOWING',
            'description' => "Centre de Gestion Agréé DC-KNOWING : prise en charge, prix, cotisation selon votre chiffre d'affaires, avantages fiscaux et adhésion en ligne.",
            'lastmod'     => '2026-12-09',
        ],
        // Pages de l'adhésion en ligne : jamais indexées ni listées (sitemaps, llms.txt).
        'cga.inscription' => [
            'nom'         => 'Inscription au CGA',
            'title'       => 'Inscription au CGA en ligne | DC-KNOWING',
            'description' => "Formulaire d'adhésion au Centre de Gestion Agréé DC-KNOWING en cinq étapes : entreprise, activité, signataire, pièces et récapitulatif des montants.",
            'lastmod'     => '2026-12-09',
            'robots'      => 'noindex,nofollow',
        ],
        'cga.ticket' => [
            'nom'         => "Ticket d'adhésion au CGA",
            'title'       => "Ticket d'adhésion au CGA | DC-KNOWING",
            'description' => "Ticket d'adhésion au Centre de Gestion Agréé DC-KNOWING : référence, détail des montants, total à régler, date limite et moyens de paiement.",
            'lastmod'     => '2026-12-09',
            'robots'      => 'noindex,nofollow',
        ],
        'services.formation' => [
            'nom'         => 'Formation professionnelle',
            'title'       => 'Formations comptabilité, fiscalité et paie | DC-KNOWING',
            'description' => 'DC-KNOWING Academy : Pack Forfaitaire de 2 mois (CAPG) et formations courtes FNE, e-impôts, SYSCOHADA révisé et paie CNPS/CMU. Pré-inscription en ligne.',
            'lastmod'     => '2026-11-27',
        ],
        'services.creation' => [
            'nom'         => "Création d'entreprise",
            'title'       => "Créer son entreprise en Côte d'Ivoire | DC-KNOWING",
            'description' => "Créez votre entreprise en Côte d'Ivoire avec DC-KNOWING : choix de la forme juridique (SARL, SAS, SA…), rédaction des statuts et immatriculation au CEPICI.",
            'lastmod'     => '2026-11-27',
        ],
        'services.modification' => [
            'nom'         => "Modification d'entreprise",
            'title'       => 'Modifier les statuts de son entreprise | DC-KNOWING',
            'description' => 'Demandez la modification de votre entreprise : dénomination, transfert de siège, capital, changement de dirigeant, cession de parts ou objet social.',
            'lastmod'     => '2026-11-27',
        ],
        'services.radiation' => [
            'nom'         => "Radiation d'entreprise",
            'title'       => "Radiation d'entreprise au RCCM | DC-KNOWING",
            'description' => 'Fermez votre entreprise en conformité légale et fiscale : demande de radiation au RCCM en ligne, motifs courants et apurement préalable des dettes.',
            'lastmod'     => '2026-11-27',
        ],
        'actualites.index' => [
            'nom'         => 'Actualités et événements',
            'title'       => 'Actualités et événements du cabinet | DC-KNOWING',
            'description' => 'Événements, ateliers et nouvelles du cabinet DC-KNOWING et de La Suite Flow : dates, lieux et inscriptions aux prochains rendez-vous à Abidjan.',
            'lastmod'     => '2026-11-27',
        ],
    ],

    // Solutions Flow à domaine CONNU (llms.txt). Les autres domaines sont à fournir.
    'flow' => [
        ['nom' => 'RH Flow', 'url' => 'https://rhflow.dc-knowing.com/', 'description' => 'paie, CNPS/CMU, contrats et congés.'],
    ],

    /*
    | Robots (robots.txt dynamique).
    | Les robots de recherche / citation sont explicitement autorisés.
    | Robots d'entraînement IA : décision de direction en attente →
    | DCK_AI_TRAINING=allow (statu quo : autorisés) ou disallow (Disallow: /).
    */
    'robots' => [
        'search_bots'   => ['Googlebot', 'Bingbot', 'OAI-SearchBot', 'PerplexityBot', 'Claude-SearchBot', 'Claude-User'],
        'training_bots' => ['GPTBot', 'ClaudeBot', 'Google-Extended', 'CCBot'],
        'ai_training'   => strtolower((string) env('DCK_AI_TRAINING', 'allow')) === 'disallow' ? 'disallow' : 'allow',
        'disallow'      => ['/api/'],
    ],

    // IndexNow (Bing, Yandex…) : rien n'est publié ni envoyé si la clé est vide.
    'indexnow' => [
        'key'      => env('INDEXNOW_KEY'),
        'endpoint' => 'https://api.indexnow.org/indexnow',
    ],

];
