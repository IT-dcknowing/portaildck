{{--
  Contenu HTML d'une publication du back-office : HTML assaini dans un
  conteneur propre (.dk-pub-{id}) et CSS isolé (préfixé par ce conteneur).
  Le <style> est placé juste avant le contenu, après les feuilles du gabarit.
  Paramètres : $p (Publication), $html (HTML affiché), $classe (classes en plus).
--}}
@php($__css = $p->cssAffiche())
@if($__css !== '')
<style data-publication="{{ $p->classeConteneur() }}">{!! $__css !!}</style>
@endif
<div class="dk-pub {{ $p->classeConteneur() }} {{ $classe ?? '' }}">
{!! $html !!}
</div>
