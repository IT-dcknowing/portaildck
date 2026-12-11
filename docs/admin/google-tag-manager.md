# Google Tag Manager et suivi analytique

## Intégration

- Conteneur : `GTM-KR238HPC` (valeur par défaut dans `config/analytics.php`).
  Pour le changer ou le couper : variable `GTM_CONTAINER_ID` du `.env`
  (`GTM_CONTAINER_ID=` vide désactive GTM). Aucun réglage dans le back-office.
- Le code officiel est intégré une seule fois par page publique :
  `resources/views/partials/gtm/head.blade.php` en haut du `<head>`,
  `resources/views/partials/gtm/body.blade.php` (noscript) juste après `<body>`.
- L'administration (`/admin`, y compris les aperçus) n'est jamais suivie.

## Consentement (loi ivoirienne sur les données personnelles)

GTM se charge sur toutes les pages en **mode de consentement Google** :
tout est refusé par défaut (`analytics_storage`, `ad_storage`,
`ad_user_data`, `ad_personalization`). Le bandeau du site enregistre le
choix du visiteur (cookie `dck_consent`, 6 mois) et met à jour le
consentement. Les balises configurées dans GTM (GA4, pixel Meta…) doivent
respecter ce consentement : utiliser les paramètres de consentement intégrés
de GTM (« Consent Overview » activé dans les paramètres du conteneur).

Avec GTM, GA4 et le pixel Meta se configurent **dans GTM**. Les variables
`GA4_MEASUREMENT_ID` et `META_PIXEL_ID` du `.env` ne servent qu'en l'absence
de GTM : les laisser vides pour éviter un double comptage.

## Événements envoyés dans le dataLayer

| Événement | Déclenchement | Paramètres |
|---|---|---|
| `page_view` | Chaque page publique (dans le `<head>`) | `page_type`, `page_path` |
| `generate_lead` | Demande **enregistrée avec succès** (une fois) | `form_name`, éventuellement `offer_family` / `offer_id` |
| `whatsapp_click` | Clic sur un lien WhatsApp | `contact_method`, `cta_location` |
| `phone_click` | Clic sur un numéro de téléphone | `contact_method`, `cta_location` |
| `email_click` | Clic sur une adresse e-mail | `contact_method`, `cta_location` |
| `cta_click` | Clic sur un bouton d'action important | `cta_location`, `cta_label` |
| `article_view` | Consultation d'un article ou d'une actualité | `article_slug`, `content_type` |
| `demo_request` | Bouton de démonstration d'une solution Flow | `cta_location`, `solution` |
| `request_quote` | Devis enregistré | `offer_family` |
| `view_solution` | Clic vers une solution Flow | `solution` |

Tous les événements portent aussi `page_type` et `page_path`.
Valeurs de `form_name` : `contact`, `devis`, `formation`, `creation`,
`modification`, `radiation`, `adhesion_cga`, `inscription_evenement`,
`rappel_assistant`.

Jamais transmis : nom, e-mail, téléphone, entreprise ni aucune réponse de
formulaire (liste blanche dans `public/js/analytics.js`, vérifiée par les tests).

## Réglage conseillé dans GTM

1. Balise **Google : balise Google** (GA4) avec l'ID de mesure `G-…`,
   déclencheur « Initialisation, toutes les pages ». Dans ses paramètres,
   mettre `send_page_view` à `false` : la page vue est envoyée par
   l'événement `page_view` ci-dessous (évite un double comptage).
2. Variables de couche de données : `page_type`, `page_path`, `form_name`,
   `offer_family`, `offer_id`, `contact_method`, `cta_location`,
   `cta_label`, `article_slug`, `content_type`, `solution`.
3. Pour chaque événement du tableau : un déclencheur « Événement
   personnalisé » portant ce nom, et une balise « Google Analytics :
   événement GA4 » du même nom qui transmet les paramètres utiles.
4. Dans GA4, marquer `generate_lead` (et si besoin `demo_request`,
   `whatsapp_click`, `phone_click`) comme **événements clés**.
5. Publier le conteneur, puis vérifier avec l'aperçu GTM (Tag Assistant)
   sur https://portaildck.dc-knowing.com/.

Le test « Tester votre site Web » de GTM doit viser l'adresse du portail
(https://portaildck.dc-knowing.com/), une fois la nouvelle version déployée.
