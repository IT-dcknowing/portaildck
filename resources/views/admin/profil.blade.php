@extends('admin.layout')
@section('title', 'Mon profil')
@push('head')
  <link rel="stylesheet" href="{{ asset('css/admin-creations.css') }}?v={{ @filemtime(public_path('css/admin-creations.css')) }}">
@endpush
@section('content')
  <div class="a-top">
    <div>
      <h1>Mon profil</h1>
      <p>Votre nom et votre WhatsApp figurent en signature des e-mails envoyés aux prospects dont vous suivez la demande de formalisation.</p>
    </div>
  </div>

  @if($errors->any())
    <div class="a-flash a-flash-err" role="alert">@foreach($errors->all() as $e){{ $e }}@if(! $loop->last)<br>@endif @endforeach</div>
  @endif

  <section class="a-carte ac-profil">
    <form method="POST" action="{{ route('admin.profil.update') }}" enctype="multipart/form-data" class="ac-form">
      @csrf
      <div class="ac-photo">
        @if($user->photo)
          <img src="{{ $user->photo }}" alt="Photo de {{ $user->name }}" width="96" height="96">
        @else
          <span class="ac-photo-vide" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name ?: $user->email, 0, 1)) }}</span>
        @endif
        <div class="a-champ">
          <label for="photo">Photo (JPG, PNG ou WebP, 8 Mo max)</label>
          <input class="a-input" type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp">
          <small>Recadrée en carré et optimisée automatiquement. Choisissez une photo où le visage est centré.</small>
          @if($user->photo)<label class="a-check"><input type="checkbox" name="retirer_photo" value="1"> Retirer la photo</label>@endif
        </div>
      </div>
      <div class="a-champ">
        <label for="name">Nom affiché</label>
        <input class="a-input" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="120">
      </div>
      <div class="a-champ">
        <label for="whatsapp">WhatsApp</label>
        <input class="a-input" id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $user->whatsapp) }}" maxlength="30" placeholder="+225 07 00 00 00 00" inputmode="tel">
        <small>Le prospect voit ce numéro dans les e-mails de suivi de sa demande.</small>
      </div>
      <div class="a-champ">
        <label>E-mail de connexion</label>
        <input class="a-input" value="{{ $user->email }}" disabled>
      </div>
      <div><button class="a-btn a-btn-primaire">Enregistrer</button></div>
    </form>
  </section>
@endsection
