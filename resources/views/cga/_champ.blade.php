{{--
  Champ du formulaire d'adhésion.
  Paramètres : name, label, type (text, email, tel, date, number, textarea, select, montant),
  required (bool), value, options ([valeur => libellé]), hint, attrs (attributs HTML bruts).
--}}
@php
  $type = $type ?? 'text';
  $required = $required ?? false;
  $id = 'f-' . $name;
  $val = old($name, $value ?? null);
  $err = $errors->first($name);
  $describedby = trim(($hint ?? null ? 'h-' . $name : '') . ' e-' . $name);
@endphp
<div class="cga-field" data-champ="{{ $name }}">
  <label for="{{ $id }}">{{ $label }}@if($required) <span class="cga-req" aria-hidden="true">*</span>@endif</label>
  @if($type === 'select')
    <select id="{{ $id }}" name="{{ $name }}" @if($required) required @endif aria-describedby="{{ $describedby }}" @if($err) aria-invalid="true" @endif {!! $attrs ?? '' !!}>
      <option value="">Choisir</option>
      @foreach($options as $k => $l)
        <option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ $l }}</option>
      @endforeach
    </select>
  @elseif($type === 'textarea')
    <textarea id="{{ $id }}" name="{{ $name }}" @if($required) required @endif aria-describedby="{{ $describedby }}" @if($err) aria-invalid="true" @endif {!! $attrs ?? '' !!}>{{ $val }}</textarea>
  @elseif($type === 'montant')
    <input id="{{ $id }}" name="{{ $name }}" type="text" inputmode="numeric" autocomplete="off" data-cga-montant pattern="[0-9\s  ]+" title="Chiffres uniquement" value="{{ $val }}" @if($required) required @endif aria-describedby="{{ $describedby }}" @if($err) aria-invalid="true" @endif {!! $attrs ?? '' !!}>
  @else
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $val }}" @if($required) required @endif aria-describedby="{{ $describedby }}" @if($err) aria-invalid="true" @endif {!! $attrs ?? '' !!}>
  @endif
  @isset($hint)<span class="cga-hint" id="h-{{ $name }}">{{ $hint }}</span>@endisset
  <span class="cga-err" id="e-{{ $name }}" data-err="{{ $name }}" role="alert">{{ $err }}</span>
</div>
