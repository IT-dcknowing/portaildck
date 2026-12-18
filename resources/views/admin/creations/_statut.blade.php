@php
$classe = match ($statut) {
  'nouvelle', 'confirmation_envoyee', 'attente_reponse' => '',
  'reponse_recue', 'documents_recus' => 'a-badge-jaune',
  'a_examiner', 'offre_a_preparer' => 'a-badge-noir',
  'offre_envoyee', 'clos' => 'a-badge-vert',
  'annule' => 'a-badge-rouge',
  default => '',
};
@endphp
<span class="a-badge {{ $classe }}">{{ config('creation.statuts.'.$statut, $statut) }}</span>
