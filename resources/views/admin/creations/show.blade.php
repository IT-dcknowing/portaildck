@extends('admin.layout')
@section('title', 'Dossier '.$dossier->reference)
@push('head')
  <link rel="stylesheet" href="{{ asset('css/admin-demandes.css') }}?v={{ @filemtime(public_path('css/admin-demandes.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/admin-creations.css') }}?v={{ @filemtime(public_path('css/admin-creations.css')) }}">
@endpush
@section('content')
  @php
    $tz = 'Africa/Abidjan';
    $ordre = array_keys(config('creation.statuts'));
    $rang = array_search($dossier->statut, $ordre, true);
    $etapes = array_diff($ordre, ['annule', 'paiement_prevu_cabinet']);
    $statutsPaiement = ['prevu' => ['Prévu au cabinet', 'a-badge-jaune'], 'en_verification' => ['En vérification', 'a-badge-jaune'], 'valide' => ['Validé', 'a-badge-vert'], 'refuse' => ['Refusé', 'a-badge-rouge']];
    $classesPiece = ['manquante' => '', 'recue' => 'a-badge-jaune', 'validee' => 'a-badge-vert', 'a_refaire' => 'a-badge-rouge', 'non_concernee' => ''];
    $montantDefaut = $dossier->acompte_montant ?: $dossier->devis_montant;
    $f = fn ($dt) => $dt ? \Illuminate\Support\Carbon::parse($dt)->timezone($tz)->format('d/m/Y à H:i') : '';
  @endphp

  <div class="a-top">
    <div>
      <h1>{{ $dossier->reference }}</h1>
      <p>{{ $dossier->client_nom }}@if($dossier->denomination) · {{ $dossier->denomination }}@endif · {{ $dossier->libelleForme() }} · @include('admin.creations._statut', ['statut' => $dossier->statut])</p>
    </div>
    <div class="a-actions">
      <a class="a-btn" href="{{ route('admin.creations.index') }}">Retour à la liste</a>
    </div>
  </div>

  @if($errors->any())
    <div class="a-flash a-flash-err" role="alert">@foreach($errors->all() as $e){{ $e }}@if(! $loop->last)<br>@endif @endforeach</div>
  @endif

  <ol class="ac-etapes" aria-label="Avancement">
    @foreach($etapes as $cle)
      @php($r = array_search($cle, $ordre, true))
      <li class="{{ $dossier->statut === $cle ? 'courant' : ($dossier->statut !== 'annule' && $r < $rang ? 'fait' : '') }}" @if($dossier->statut === $cle) aria-current="step" @endif>{{ config('creation.statuts.'.$cle) }}</li>
    @endforeach
  </ol>

  <div class="ac-fiche">
    <div class="ac-col">

      {{-- ── Devis ─────────────────────────────────────────── --}}
      <section class="a-carte" id="devis" aria-labelledby="t-devis">
        <h2 id="t-devis">Devis</h2>
        @if($dossier->devis_envoye_le)
          <p class="ac-note">Publié le {{ $f($dossier->devis_envoye_le) }}@if($dossier->devis_accepte_le) · accepté par le client le {{ $f($dossier->devis_accepte_le) }}@endif.</p>
        @else
          <p class="ac-note">Pas encore publié : le client ne le voit pas.</p>
        @endif
        @if($estPaye || $termine)
          <dl class="a-dl">
            <dt>Montant</dt><dd>{{ $dossier->devis_montant ? \App\Services\CreationBackOffice::montant((int) $dossier->devis_montant) : '' }}</dd>
            <dt>Acompte</dt><dd>{{ $dossier->acompte_montant ? \App\Services\CreationBackOffice::montant((int) $dossier->acompte_montant) : 'Aucun' }}</dd>
            <dt>Détail</dt><dd>{{ $dossier->devis_detail }}</dd>
          </dl>
        @else
          <form method="POST" action="{{ route('admin.creations.devis', $dossier) }}" class="ac-form">
            @csrf
            <div class="ac-ligne">
              <div class="a-champ"><label for="devis_montant">Montant (F CFA)</label>
                <input class="a-input" type="number" min="1" step="1" id="devis_montant" name="devis_montant" value="{{ old('devis_montant', $dossier->devis_montant) }}" required></div>
              <div class="a-champ"><label for="acompte_montant">Acompte pour démarrer (F CFA)</label>
                <input class="a-input" type="number" min="0" step="1" id="acompte_montant" name="acompte_montant" value="{{ old('acompte_montant', $dossier->acompte_montant) }}"></div>
            </div>
            <div class="a-champ"><label for="devis_detail">Détail (honoraires, frais officiels, notaire)</label>
              <textarea class="a-textarea" id="devis_detail" name="devis_detail" rows="4">{{ old('devis_detail', $dossier->devis_detail) }}</textarea>
              <small>Frais officiels à rappeler : {{ implode(' ; ', array_slice(config('creation.frais_officiels', []), 0, 3)) }}…</small></div>
            <div class="a-actions">
              <button class="a-btn a-btn-primaire" name="action" value="publier">Publier le devis</button>
              <button class="a-btn" name="action" value="enregistrer">Enregistrer sans publier</button>
            </div>
          </form>
        @endif
      </section>

      {{-- ── Paiements ─────────────────────────────────────── --}}
      <section class="a-carte" id="paiements" aria-labelledby="t-paiements">
        <h2 id="t-paiements">Paiements</h2>
        @if(! $estPaye)<p class="ac-note"><strong>Aucune démarche ne commence tant que le paiement (ou l'acompte) n'est pas validé.</strong></p>@endif
        @forelse($dossier->paiements as $p)
          @php($libP = ($statutsPaiement[$p->statut] ?? [$p->statut])[0])
          @php($classeP = ($statutsPaiement[$p->statut] ?? [1 => ''])[1])
          <div class="ac-paiement">
            <dl class="a-dl">
              <dt>Moyen</dt><dd>{{ \App\Services\CreationBackOffice::libelleMode($p->mode) }} <span class="a-badge {{ $classeP }}">{{ $libP }}</span></dd>
              <dt>Montant</dt><dd>{{ $p->montant ? \App\Services\CreationBackOffice::montant((int) $p->montant) : 'Non indiqué' }}</dd>
              @if($p->transaction_id)<dt>Transaction</dt><dd>{{ $p->transaction_id }}</dd>@endif
              @if($p->preuve_chemin)<dt>Preuve</dt><dd><a href="{{ route('admin.creations.paiement.preuve', [$dossier, $p]) }}" target="_blank" rel="noopener">Voir</a> · <a href="{{ route('admin.creations.paiement.preuve', [$dossier, $p, 'telecharger' => 1]) }}">Télécharger</a> <span class="a-muted">{{ $p->preuve_nom }}</span></dd>@endif
              <dt>Reçu le</dt><dd>{{ $f($p->created_at) }}</dd>
              @if($p->traite_le)<dt>Traité</dt><dd>{{ $f($p->traite_le) }}@if($traitePar[$p->traite_par] ?? null) par {{ $traitePar[$p->traite_par]->name ?: $traitePar[$p->traite_par]->email }}@endif</dd>@endif
              @if($p->motif_refus)<dt>Motif du refus</dt><dd>{{ $p->motif_refus }}</dd>@endif
            </dl>
            @if(! $termine && in_array($p->statut, ['prevu', 'en_verification'], true))
              <p class="ac-note">Vérifiez la transaction sur le compte {{ \App\Services\CreationBackOffice::libelleMode($p->mode) }} du cabinet avant de valider.</p>
              <div class="ac-actions-piece">
                <form method="POST" action="{{ route('admin.creations.paiement.valider', [$dossier, $p]) }}" class="ac-ligne">
                  @csrf
                  <div class="a-champ"><label for="montant-{{ $p->id }}">Montant confirmé (F CFA)</label>
                    <input class="a-input" type="number" min="1" id="montant-{{ $p->id }}" name="montant" value="{{ $p->montant ?: $montantDefaut }}" required></div>
                  <button class="a-btn a-btn-primaire">Valider</button>
                </form>
                <details>
                  <summary class="a-btn a-btn-danger">Refuser</summary>
                  <form method="POST" action="{{ route('admin.creations.paiement.refuser', [$dossier, $p]) }}">
                    @csrf
                    <label class="a-champ"><span>Motif (envoyé au client)</span>
                      <textarea class="a-textarea" name="motif" required maxlength="1000" placeholder="Ex. : aucune transaction reçue à ce montant"></textarea></label>
                    <button class="a-btn a-btn-danger">Confirmer le refus</button>
                  </form>
                </details>
              </div>
            @endif
          </div>
        @empty
          <p class="a-muted">Aucun paiement déclaré pour l'instant.</p>
        @endforelse
        @unless($termine)
          <h3 class="ac-sous">Encaissement au cabinet</h3>
          <form method="POST" action="{{ route('admin.creations.encaissement', $dossier) }}" class="ac-ligne">
            @csrf
            <div class="a-champ"><label for="encaisse">Montant encaissé (F CFA)</label>
              <input class="a-input" type="number" min="1" id="encaisse" name="montant" value="{{ $montantDefaut }}" required></div>
            <button class="a-btn a-btn-noir">Enregistrer l'encaissement</button>
          </form>
          <p class="ac-note">Le dossier passe en « Payé » et le reçu part par e-mail.</p>
        @endunless
      </section>

      {{-- ── Pièces ────────────────────────────────────────── --}}
      <section class="a-carte" id="pieces" aria-labelledby="t-pieces">
        <h2 id="t-pieces">Pièces</h2>
        @php($client = $dossier->pieces->where('par', 'client'))
        <p class="ac-note">{{ $client->where('statut', 'validee')->count() }} / {{ $client->where('statut', '!=', 'non_concernee')->count() }} pièces du client validées. Quand toutes sont validées (ou non concernées) et le paiement validé, le dossier passe seul en « Pièces complètes ».</p>
        @foreach(['client' => 'Fournies par le client', 'cabinet' => 'Préparées par le cabinet (à faire signer)'] as $par => $titrePar)
          @php($liste = $dossier->pieces->where('par', $par))
          @continue($liste->isEmpty())
          <h3 class="ac-sous">{{ $titrePar }}</h3>
          <ul class="ac-pieces">
            @foreach($liste as $piece)
              <li class="ac-piece" id="piece-{{ $piece->id }}">
                <div class="ac-piece-tete">
                  <strong>{{ $piece->libelle }}@if($piece->condition)<small>{{ ucfirst($piece->condition) }}</small>@endif</strong>
                  <span class="a-badge {{ $classesPiece[$piece->statut] ?? '' }}">{{ $par === 'cabinet' && $piece->statut === 'validee' ? 'Prête' : config('creation.statuts_pieces.'.$piece->statut, $piece->statut) }}</span>
                </div>
                @if($piece->fichiers)
                  <ul class="ac-fichiers">
                    @foreach($piece->fichiers as $i => $fi)
                      <li><span>{{ $fi['nom'] ?? 'Fichier' }}</span>
                        <span class="a-muted">{{ isset($fi['depose_le']) ? $f($fi['depose_le']) : '' }}@if(($fi['par'] ?? 'client') === 'conseiller') · ajouté par le cabinet @endif</span>
                        <a href="{{ route('admin.creations.piece.telecharger', [$dossier, $piece, $i]) }}" target="_blank" rel="noopener">Voir</a>
                        <a href="{{ route('admin.creations.piece.telecharger', [$dossier, $piece, $i, 'telecharger' => 1]) }}">Télécharger</a></li>
                    @endforeach
                  </ul>
                @endif
                @if($piece->statut === 'a_refaire' && $piece->commentaire)<p class="ac-commentaire">À refaire : {{ $piece->commentaire }}</p>@endif
                @unless($termine)
                  <div class="ac-actions-piece">
                    @if($piece->statut !== 'validee')
                      <form method="POST" action="{{ route('admin.creations.piece', [$dossier, $piece]) }}">@csrf<input type="hidden" name="statut" value="validee"><button class="a-btn a-btn-petit a-btn-primaire">{{ $par === 'cabinet' ? 'Prête' : 'Valider' }}</button></form>
                    @endif
                    @if($par === 'client')
                      <details>
                        <summary class="a-btn a-btn-petit a-btn-danger">À refaire</summary>
                        <form method="POST" action="{{ route('admin.creations.piece', [$dossier, $piece]) }}">
                          @csrf<input type="hidden" name="statut" value="a_refaire">
                          <textarea class="a-textarea" name="commentaire" required maxlength="2000" aria-label="Commentaire pour le client" placeholder="Ce qui ne va pas (envoyé au client)"></textarea>
                          <button class="a-btn a-btn-petit a-btn-danger">Demander à refaire</button>
                        </form>
                      </details>
                    @endif
                    @if($piece->condition && $piece->statut !== 'non_concernee')
                      <form method="POST" action="{{ route('admin.creations.piece', [$dossier, $piece]) }}">@csrf<input type="hidden" name="statut" value="non_concernee"><button class="a-btn a-btn-petit">Non concernée</button></form>
                    @endif
                    @if($piece->statut !== 'manquante')
                      <form method="POST" action="{{ route('admin.creations.piece', [$dossier, $piece]) }}">@csrf<input type="hidden" name="statut" value="manquante"><button class="a-btn a-btn-petit">Remettre à « Manquante »</button></form>
                    @endif
                    @if($par === 'client')
                      <details>
                        <summary class="a-btn a-btn-petit">Ajouter un fichier</summary>
                        <form method="POST" action="{{ route('admin.creations.piece.fichier', [$dossier, $piece]) }}" enctype="multipart/form-data">
                          @csrf
                          <input class="a-input" type="file" name="fichier" accept=".pdf,.jpg,.jpeg,.png" required aria-label="Fichier reçu par e-mail ou au cabinet">
                          <button class="a-btn a-btn-petit">Ajouter (reçu par e-mail ou au cabinet)</button>
                        </form>
                      </details>
                    @endif
                  </div>
                @endunless
              </li>
            @endforeach
          </ul>
        @endforeach
      </section>

      {{-- ── Étapes suivantes ──────────────────────────────── --}}
      <section class="a-carte" id="etapes" aria-labelledby="t-etapes">
        <h2 id="t-etapes">Démarches</h2>
        @if($dossier->cepici_numero)<p>N° de dossier CEPICI : <strong>{{ $dossier->cepici_numero }}</strong>@if($dossier->immatricule_le) · immatriculé le {{ $dossier->immatricule_le->timezone($tz)->format('d/m/Y') }}@endif</p>@endif
        @if($termine)
          <p class="a-muted">Dossier {{ \Illuminate\Support\Str::lower($dossier->libelleStatut()) }} : aucune démarche possible.</p>
        @else
          @unless($estPaye)<p class="ac-note">Ces étapes seront refusées tant qu'aucun paiement n'est validé.</p>@endunless
          <div class="ac-actions-piece">
            <form method="POST" action="{{ route('admin.creations.actes', $dossier) }}">@csrf<button class="a-btn">Actes signés</button></form>
          </div>
          <h3 class="ac-sous">Dépôt au CEPICI</h3>
          <form method="POST" action="{{ route('admin.creations.cepici', $dossier) }}" class="ac-ligne">
            @csrf
            <div class="a-champ"><label for="cepici_numero">N° de dossier CEPICI</label>
              <input class="a-input" id="cepici_numero" name="cepici_numero" maxlength="60" value="{{ old('cepici_numero', $dossier->cepici_numero) }}" required></div>
            <button class="a-btn a-btn-noir">Déposé au CEPICI</button>
          </form>
        @endif

        <h3 class="ac-sous" id="documents">Documents finaux</h3>
        @forelse($dossier->documents as $doc)
          <p>{{ $doc->libelle ?: config('creation.documents_finaux.'.$doc->type) }} <span class="a-muted">{{ $f($doc->created_at) }}</span>
            <a href="{{ route('admin.creations.document.telecharger', [$dossier, $doc]) }}" target="_blank" rel="noopener">Voir</a> ·
            <a href="{{ route('admin.creations.document.telecharger', [$dossier, $doc, 'telecharger' => 1]) }}">Télécharger</a></p>
        @empty
          <p class="a-muted">Aucun document déposé.</p>
        @endforelse
        @unless($termine)
          <form method="POST" action="{{ route('admin.creations.document', $dossier) }}" enctype="multipart/form-data" class="ac-form">
            @csrf
            <div class="ac-ligne">
              <div class="a-champ"><label for="doc-type">Type</label>
                <select class="a-select" id="doc-type" name="type">
                  @foreach(config('creation.documents_finaux') as $cle => $lib)<option value="{{ $cle }}">{{ $lib }}</option>@endforeach
                </select></div>
              <div class="a-champ"><label for="doc-libelle">Libellé (facultatif)</label>
                <input class="a-input" id="doc-libelle" name="libelle" maxlength="150"></div>
            </div>
            <div class="a-champ"><label for="doc-fichier">Fichier (PDF, JPG ou PNG, 10 Mo max)</label>
              <input class="a-input" type="file" id="doc-fichier" name="fichier" accept=".pdf,.jpg,.jpeg,.png" required></div>
            <div><button class="a-btn a-btn-primaire">Déposer le document</button></div>
            <p class="ac-note">Un RCCM fait passer le dossier en « RCCM obtenu » (date d'immatriculation enregistrée), une DFE en « DFE obtenue » ; le client est prévenu par e-mail.</p>
          </form>

          <h3 class="ac-sous">Fin du dossier</h3>
          <div class="ac-actions-piece">
            <form method="POST" action="{{ route('admin.creations.cloturer', $dossier) }}" onsubmit="return confirm('Clôturer ce dossier ? Le client reçoit le message de remerciement.')">@csrf<button class="a-btn a-btn-noir">Clôturer</button></form>
            <details>
              <summary class="a-btn a-btn-danger">Annuler le dossier</summary>
              <form method="POST" action="{{ route('admin.creations.annuler', $dossier) }}">
                @csrf
                <textarea class="a-textarea" name="motif" required maxlength="1000" aria-label="Motif de l'annulation" placeholder="Motif de l'annulation"></textarea>
                <label class="a-check"><input type="checkbox" name="prevenir" value="1" checked> Prévenir le client par e-mail</label>
                <button class="a-btn a-btn-danger">Confirmer l'annulation</button>
              </form>
            </details>
          </div>
        @endunless
      </section>
    </div>

    <div class="ac-col">
      <section class="a-carte ad-cote" aria-labelledby="t-client">
        <h2 id="t-client">Client</h2>
        <dl class="a-dl">
          <dt>Nom</dt><dd>{{ $dossier->client_nom }}</dd>
          <dt>E-mail</dt><dd><a href="mailto:{{ $dossier->client_email }}?subject={{ rawurlencode('Dossier '.$dossier->reference) }}">{{ $dossier->client_email }}</a></dd>
          <dt>Téléphone</dt><dd>@if($dossier->client_telephone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $dossier->client_telephone) }}">{{ $dossier->client_telephone }}</a> · <a href="https://wa.me/{{ preg_replace('/\D/', '', $dossier->client_telephone) }}" target="_blank" rel="noopener">WhatsApp</a>@else<span class="a-muted">Non indiqué</span>@endif</dd>
          <dt>Forme juridique</dt><dd>{{ $dossier->libelleForme() }} <span class="a-muted">(notaire : {{ config('creation.notaire.'.(config('creation.alias_formes.'.$dossier->forme, $dossier->forme)), 'à préciser') }})</span></dd>
          @if($dossier->denomination)<dt>Dénomination</dt><dd>{{ $dossier->denomination }}</dd>@endif
          <dt>Reçu le</dt><dd>{{ $f($dossier->created_at) }} <span class="a-muted">({{ $dossier->source === 'devis' ? 'depuis « Mes devis »' : 'formulaire' }}@if($dossier->devis_reference), {{ $dossier->devis_reference }}@endif)</span></dd>
          <dt>Dernier changement de statut</dt><dd>{{ $f($derniereActivite) }}</dd>
          @if($dossier->nb_relances || $dossier->alerte_conseiller_le)
            <dt>Relances</dt><dd>{{ $dossier->nb_relances }} relance(s)@if($dossier->derniere_relance_le), dernière le {{ $f($dossier->derniere_relance_le) }}@endif @if($dossier->alerte_conseiller_le)· alerte conseiller le {{ $f($dossier->alerte_conseiller_le) }}@endif</dd>
          @endif
        </dl>
      </section>

      <section class="a-carte" aria-labelledby="t-conseiller">
        <h2 id="t-conseiller">Conseiller</h2>
        <form method="POST" action="{{ route('admin.creations.conseiller', $dossier) }}" class="ac-ligne">
          @csrf
          <div class="a-champ"><label for="conseiller_id">Conseiller attribué</label>
            <select class="a-select" id="conseiller_id" name="conseiller_id">
              <option value="">Aucun</option>
              @foreach($conseillers as $c)<option value="{{ $c->id }}" @selected($dossier->conseiller_id === $c->id)>{{ $c->name ?: $c->email }}</option>@endforeach
            </select></div>
          <button class="a-btn">Attribuer</button>
        </form>
        @if($dossier->conseiller && ! $dossier->conseiller->whatsapp)<p class="ac-note">Ce conseiller n'a pas renseigné son WhatsApp (page « Mon profil ») : le client ne peut pas le joindre directement.</p>@endif
      </section>

      <section class="a-carte ad-cote ad-reponses" aria-labelledby="t-infos">
        <h2 id="t-infos">Informations du client</h2>
        @if(empty($dossier->infos))
          <p class="a-muted">Le client n'a pas encore répondu aux 4 questions (associés, activité, local, nom souhaité).</p>
        @else
          <dl class="a-dl">
            @foreach($dossier->infos as $cle => $valeur)
              <dt>{{ $libellesFormulaire[$cle] ?? \Illuminate\Support\Str::ucfirst(str_replace('_', ' ', (string) $cle)) }}</dt><dd>@include('admin.creations._valeur', ['valeur' => $valeur])</dd>
            @endforeach
          </dl>
        @endif
      </section>

      <section class="a-carte ad-cote ad-reponses" aria-labelledby="t-formulaire">
        <h2 id="t-formulaire">Formulaire d'origine</h2>
        @if(empty($dossier->formulaire))
          <p class="a-muted">Aucune réponse enregistrée.</p>
        @else
          @php($libellesFormulaire = (array) config('demandes.libelles_par_type.'.($dossier->source === 'devis' ? 'devis' : 'creation'), []) + (array) config('demandes.libelles', []) + ['ville' => 'Ville', 'email' => 'E-mail', 'telephone' => 'Téléphone'])
          <dl class="a-dl">
            @foreach($dossier->formulaire as $cle => $valeur)
              <dt>{{ $libellesFormulaire[$cle] ?? \Illuminate\Support\Str::ucfirst(str_replace('_', ' ', (string) $cle)) }}</dt><dd>@include('admin.creations._valeur', ['valeur' => $valeur])</dd>
            @endforeach
          </dl>
        @endif
      </section>

      <section class="a-carte" aria-labelledby="t-historique">
        <h2 id="t-historique">Historique</h2>
        <ul class="ac-historique">
          @foreach($dossier->evenements as $ev)
            <li><time datetime="{{ $ev->created_at?->toIso8601String() }}">{{ $f($ev->created_at) }} · {{ $ev->user ? ($ev->user->name ?: $ev->user->email) : ['client' => 'Client', 'conseiller' => 'Conseiller', 'systeme' => 'Système'][$ev->acteur] ?? $ev->acteur }}</time>
              {{ $ev->message }}@if($ev->statut_apres && $ev->statut_avant) <span class="a-muted">({{ config('creation.statuts.'.$ev->statut_avant, $ev->statut_avant) }} vers {{ config('creation.statuts.'.$ev->statut_apres, $ev->statut_apres) }})</span>@endif</li>
          @endforeach
        </ul>
      </section>
    </div>
  </div>
@endsection
