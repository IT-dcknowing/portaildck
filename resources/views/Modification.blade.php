<!DOCTYPE html>
<html lang="fr-CI">
<head>
  <meta charset="UTF-8">
  @include('partials.gtm.head')
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  @include('partials.seo.head', ['seo' => $seo ?? []])

  @include('partials.dk-head')
  
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="{{ asset('css/main.css') }}">

  <style>
    .gradient-text {
      background: var(--dck-accent-text-gradient);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }
    .advantage-card {
      background: var(--gris);
      border: 1px solid var(--ligne);
      padding: 24px;
      transition: transform 0.3s ease, border-color 0.3s ease;
    }
    .advantage-card:hover {
      transform: translateY(-5px);
      border-color: var(--or-base);
    }
  </style>
  <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
  <link rel="stylesheet" href="{{ asset('css/dk-components.css') }}?v={{ filemtime(public_path('css/dk-components.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/dk-pages.css') }}">
</head>
<body class="dk-page dk-inner">
  @include('partials.gtm.body')

  @include('partials.icon-sprite')


  <!-- Navigation -->
  @include('partials.dk-header')

  <main class="dk-main">
  @include('partials.fil-ariane', ['route' => 'services.modification'])
    
    <div class="container mx-auto px-4 py-12">
        
        @include('partials.form-feedback')

        <div class="text-center mb-16">
            <h1 class="text-4xl md:text-6xl font-bold mb-6 text-black">
                Modifiez votre <span class="gradient-text">entreprise</span>
            </h1>
            <p class="text-xl text-neutral-600 mb-8 max-w-3xl mx-auto">
                Accompagnement personnalisé pour toutes vos démarches de modification statutaire en Côte d'Ivoire.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-start">
            <!-- Form -->
            <form method="POST" action="{{ route('storeModification') }}" data-dck-form data-dck-lead="modification">
                @csrf
                <div class="bg-white border border-[#E0E0E0] rounded-none shadow-sm p-8">
                    <h2 class="text-2xl font-bold text-black mb-8">Détails de la modification</h2>
                    
                    <div class="space-y-6">
                        <div>
                            <label class="block text-neutral-600 text-sm font-medium mb-2">Type de modification *</label>
                            <select name="type_modification" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" required>
                                <option value="">Sélectionner</option>
                                @foreach($types as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-neutral-600 text-sm font-medium mb-2">Forme juridique *</label>
                            <select name="forme_juridique" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" required>
                                <option value="">Sélectionner</option>
                                <option value="sasu">SASU</option>
                                <option value="sas">SAS</option>
                                <option value="sarl">SARL</option>
                                <option value="sa">SA</option>
                                <option value="autre">Autre</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-neutral-600 text-sm font-medium mb-2">Dénomination actuelle *</label>
                            <input name="denomination" type="text" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" placeholder="Nom de l'entreprise" required>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-neutral-600 text-sm font-medium mb-2">Capital actuel (FCFA) *</label>
                                <input name="capital" type="number" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" required>
                            </div>
                            <div>
                                <label class="block text-neutral-600 text-sm font-medium mb-2">Nombre d'associés *</label>
                                <input name="nb_associes" type="number" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" required>
                            </div>
                        </div>
                        <div>
                            <label class="block text-neutral-600 text-sm font-medium mb-2">Description de la modification *</label>
                            <textarea name="objet" rows="3" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" placeholder="Ex: Changement de gérant, transfert de siège..." required></textarea>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-neutral-600 text-sm font-medium mb-2">Ville *</label>
                                <input name="ville" type="text" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" placeholder="Abidjan" required>
                            </div>
                            <div>
                                <label class="block text-neutral-600 text-sm font-medium mb-2">Siège social *</label>
                                <input name="siege" type="text" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" required>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-[#E0E0E0]">
                            <p class="text-sm font-semibold text-[#785C03] uppercase tracking-widest pt-4">Vos coordonnées</p>
                        </div>
                        <div>
                            <label class="block text-neutral-600 text-sm font-medium mb-2">Nom &amp; prénoms *</label>
                            <input name="nom" type="text" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" required>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-neutral-600 text-sm font-medium mb-2">E-mail *</label>
                                <input name="email" type="email" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" placeholder="vous@entreprise.com" required>
                            </div>
                            <div>
                                <label class="block text-neutral-600 text-sm font-medium mb-2">Téléphone *</label>
                                <input name="telephone" type="tel" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" placeholder="+225 XX XX XX XX XX" required>
                            </div>
                        </div>

                        <div class="pt-4">
                            <button type="submit" class="w-full bg-[#FFD700] text-black font-bold py-3 rounded-none hover:bg-[#F2C200] transition">
                                Enregistrer ma demande
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Sidebar -->
            <div class="space-y-8">
                <div class="advantage-card rounded-none">
                    <h3 class="text-lg font-semibold text-black mb-4">Modifications courantes</h3>
                    <ul class="space-y-3 text-sm text-neutral-600">
                        <li class="flex items-center"><span class="text-[#785C03] mr-2"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg></span> Changement de dénomination</li>
                        <li class="flex items-center"><span class="text-[#785C03] mr-2"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg></span> Transfert de siège social</li>
                        <li class="flex items-center"><span class="text-[#785C03] mr-2"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg></span> Augmentation / Réduction de capital</li>
                        <li class="flex items-center"><span class="text-[#785C03] mr-2"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg></span> Cession de parts sociales</li>
                        <li class="flex items-center"><span class="text-[#785C03] mr-2"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg></span> Changement de dirigeant</li>
                    </ul>
                </div>

                <div class="bg-gradient-to-br from-[#FEF9E7] to-transparent border border-[#E0E0E0] rounded-none p-8">
                    <h4 class="text-black font-bold mb-4">Délai moyen</h4>
                    <p class="text-neutral-600 text-sm">Les modifications au RCCM prennent généralement entre 5 et 10 jours ouvrables après dépôt du dossier complet.</p>
                </div>
            </div>
        </div>
    </div>

  </main>

  @include('partials.dk-footer')

  <script src="{{ asset('js/dk-home.js') }}?v={{ filemtime(public_path('js/dk-home.js')) }}" defer></script>
  <script src="{{ asset('js/notifications.js') }}"></script>
  <script src="{{ asset('js/forms.js') }}"></script>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      if (typeof initCursor === 'function') initCursor();
      if (typeof initNavbar === 'function') initNavbar();
    });
  </script>
  @include('partials.analytics')
</body>
</html>
