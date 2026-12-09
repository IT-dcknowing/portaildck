{{--
  Entrées du menu déroulant « Solutions digitales » (config/dck.php → flow) :
  lien vers la solution si son URL est connue, sinon demande de démo (#contact).
--}}
@foreach(config('dck.flow', []) as $cle => $flow)
  @if(!empty($flow['url']))
          <li style="padding: 5px 20px;"><a href="{{ $flow['url'] }}" target="_blank" rel="noopener" data-dck-solution="{{ $flow['nom'] }}" style="text-transform: none; color: var(--dck-text); font-size: 13px;">{{ $flow['nom'] }}</a></li>
  @else
          <li style="padding: 5px 20px;"><a href="{{ url('/') }}#contact" data-dck-demo="menu-flow-{{ $cle }}" data-dck-solution="{{ $flow['nom'] }}" style="text-transform: none; color: var(--dck-text); font-size: 13px;">{{ $flow['nom'] }} <span class="dropdown-demo">(demander une démo)</span></a></li>
  @endif
@endforeach
