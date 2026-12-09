{{--
  Sprite d'icônes SVG partagé : DC-KNOWING
  ----------------------------------------
  Remplace les émojis du site par des icônes vectorielles conformes à la charte
  (tracé 24x24, stroke currentColor, épaisseur 1.8 : identique au sprite de la
  page d'accueil).

  Usage :   <svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg>
  Taille :  héritée du font-size du parent (.icon fait 1em).
  Couleur : héritée de la couleur du texte (currentColor).

  À inclure une seule fois par page, juste après <body> : @include('partials.icon-sprite')
  Les styles .svg-sprite et .icon vivent dans public/css/main.css.
--}}
<svg class="svg-sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
  {{-- Interface --}}
  <symbol id="icon-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></symbol>
  <symbol id="icon-close" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></symbol>
  <symbol id="icon-arrow-left" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></symbol>
  <symbol id="icon-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
  <symbol id="icon-warning" viewBox="0 0 24 24"><path d="M12 3 2.8 20h18.4L12 3Z"/><path d="M12 9v5M12 17h0"/></symbol>

  {{-- Entreprise & juridique --}}
  <symbol id="icon-building" viewBox="0 0 24 24"><path d="M4 21V4a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v17M14 9h5a1 1 0 0 1 1 1v11M3 21h18M7.5 7h3M7.5 11h3M7.5 15h3M17 13h0M17 17h0"/></symbol>
  <symbol id="icon-briefcase" viewBox="0 0 24 24"><path d="M4 8h16v11H4V8ZM9 8V5h6v3M4 12h16M10 12v2h4v-2"/></symbol>
  <symbol id="icon-scales" viewBox="0 0 24 24"><path d="M12 3v18M5 7h14M4 18h6L7 11l-3 7ZM14 18h6l-3-7-3 7ZM8 21h8"/></symbol>
  <symbol id="icon-bank" viewBox="0 0 24 24"><path d="M3 10h18L12 4 3 10ZM5 10v8M9.5 10v8M14.5 10v8M19 10v8M3 21h18M3 18h18"/></symbol>
  <symbol id="icon-pencil" viewBox="0 0 24 24"><path d="M4 20h4L18.5 9.5a2.1 2.1 0 0 0-3-3L5 17v3ZM14.5 6.5l3 3"/></symbol>
  <symbol id="icon-lock" viewBox="0 0 24 24"><path d="M6 11h12v9H6v-9ZM8.5 11V7.5a3.5 3.5 0 0 1 7 0V11M12 14.5v2"/></symbol>
  <symbol id="icon-document" viewBox="0 0 24 24"><path d="M6 3h8l4 4v14H6V3Z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></symbol>

  {{-- Gestion & finance --}}
  <symbol id="icon-chart" viewBox="0 0 24 24"><path d="M4 19V5M4 19h16M8 16v-4M12 16V8M16 16v-7M8 9l4-3 4 2 4-4"/></symbol>
  <symbol id="icon-book" viewBox="0 0 24 24"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5V5.5ZM4 20.5A2.5 2.5 0 0 0 6.5 21H20v-3M8 7.5h8M8 11h8"/></symbol>
  <symbol id="icon-calculator" viewBox="0 0 24 24"><path d="M6 3h12v18H6V3ZM8.5 6.5h7v3h-7v-3M9 13h0M12 13h0M15 13h0M9 16.5h0M12 16.5h0M15 16.5h0"/></symbol>
  <symbol id="icon-shield" viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5-3.4 8.5-8 10-4.6-1.5-8-5-8-10V6l8-3Z"/><path d="m8.5 12 2.2 2.2 4.8-5"/></symbol>

  {{-- Personnes & formation --}}
  <symbol id="icon-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3.5 20c.5-3.5 2.4-5.5 5.5-5.5s5 2 5.5 5.5M16 5.5a3 3 0 0 1 0 5M17 14.5c2.2.4 3.4 2.2 3.8 5.5"/></symbol>
  <symbol id="icon-graduation" viewBox="0 0 24 24"><path d="m3 9 9-5 9 5-9 5-9-5Z"/><path d="M7 12v4c2.8 2.7 7.2 2.7 10 0v-4M21 9v6"/></symbol>

  {{-- Digital & performance --}}
  <symbol id="icon-rocket" viewBox="0 0 24 24"><path d="M12 2.5c2.8 2.3 4.3 5.5 4.3 9.2L12 16l-4.3-4.3C7.7 8 9.2 4.8 12 2.5Z"/><circle cx="12" cy="9.5" r="1.8"/><path d="M9.2 14.6 6 17l1 4 3.2-2.2M14.8 14.6 18 17l-1 4-3.2-2.2"/></symbol>
  <symbol id="icon-laptop" viewBox="0 0 24 24"><path d="M5 5h14v10H5V5ZM3.5 17h17l1.5 2H2l1.5-2Z"/></symbol>
  <symbol id="icon-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></symbol>
</svg>
