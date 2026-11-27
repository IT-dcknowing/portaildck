{{-- Liens « Solutions digitales » des pieds de page (config/dck.php → flow). --}}
@foreach(config('dck.flow', []) as $cle => $flow)
  @if(!empty($flow['url']))
        <a href="{{ $flow['url'] }}" target="_blank" rel="noopener" data-dck-solution="{{ $flow['nom'] }}">{{ $flow['nom'] }}</a>
  @else
        <a href="{{ url('/') }}#digital">{{ $flow['nom'] }}</a>
  @endif
@endforeach
