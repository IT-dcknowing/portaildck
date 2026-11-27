{{-- Lien de pied de page pour rouvrir les préférences cookies (seulement si un traceur est configuré). --}}
@if(config('analytics.ga4_measurement_id') || config('analytics.meta_pixel_id'))
<a href="#dck-consent" data-dck-consent-open>Gestion des cookies</a>
@endif
