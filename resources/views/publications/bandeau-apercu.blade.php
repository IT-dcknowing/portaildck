{{-- Bandeau des aperçus du back-office : jamais affiché sur une page publique. --}}
<div class="res-banner pub-apercu" role="note">
  Aperçu non publié
  <p>Rendu identique à la page publique. {{ $p->exists ? 'Statut : '.$p->libelleEtat().'.' : 'Contenu non enregistré.' }} Cette page n'est pas indexée.</p>
</div>
