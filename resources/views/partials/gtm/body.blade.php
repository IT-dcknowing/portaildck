{{-- Google Tag Manager (noscript), juste après l'ouverture de <body>. --}}
@if(\App\Support\Suivi::actif())
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ \App\Support\Suivi::conteneur() }}"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
@endif
