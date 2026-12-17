@php
$classe = match ($statut) {
  'paiement_en_verification', 'nouvelle', 'infos_completees' => 'a-badge-jaune',
  'cloture', 'dfe_obtenue', 'rccm_obtenu', 'pieces_completes', 'paye' => 'a-badge-vert',
  'annule' => 'a-badge-rouge',
  'depose_cepici', 'actes_signes' => 'a-badge-noir',
  default => '',
};
@endphp
<span class="a-badge {{ $classe }}">{{ config('creation.statuts.'.$statut, $statut) }}</span>
