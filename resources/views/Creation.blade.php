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
    /* Custom Styles for Creation Page */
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
    [x-cloak] { display: none !important; }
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
  @include('partials.fil-ariane', ['route' => 'services.creation'])
    
    <div class="container mx-auto px-4 py-12">
        
        @include('partials.form-feedback')

        <!-- Hero Section -->
        <div class="text-center mb-16">
            <h1 class="text-4xl md:text-6xl font-bold mb-6 text-black">
                Créez votre <span class="gradient-text">entreprise</span> en 
                <span class="gradient-text">Côte d'Ivoire</span>
            </h1>
            <p class="text-xl text-neutral-600 mb-8 max-w-3xl mx-auto">
                Accompagnement personnalisé par nos experts juridiques jusqu'à l'obtention de votre certificat de création
            </p>
            <p class="text-base text-neutral-600" data-formalites-liees>
                Autres formalités :
                <a href="{{ route('services.modification') }}" class="font-semibold underline">modifier une société</a>
                ·
                <a href="{{ route('services.radiation') }}" class="font-semibold underline">radier une société</a>
                ·
                <a href="{{ route('services.offres') }}" class="font-semibold underline">voir toutes les offres</a>
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-start">
            <!-- Multi-step Form -->
            <form method="POST" action="{{ route('storeSociete') }}" id="creationForm" data-dck-form data-dck-lead="creation">
                @csrf

                <div x-data="{ step: 1, forme: '' }" id="creationSteps" class="bg-white border border-[#E0E0E0] rounded-none shadow-sm p-8">
                    
                    <!-- Étape 1 -->
                    <div x-show="step === 1" x-transition data-step="1">
                        <div class="flex items-center justify-between mb-6">
                            <span class="text-sm font-semibold text-neutral-600">Étape 1 sur 3</span>
                            <div class="flex space-x-2">
                                <span class="w-3 h-3 rounded-full bg-[#FFD700]"></span>
                                <span class="w-3 h-3 rounded-full bg-neutral-200"></span>
                                <span class="w-3 h-3 rounded-full bg-neutral-200"></span>
                            </div>
                        </div>
                        <h2 class="text-2xl font-bold text-black mb-8">Informations générales de l'entreprise</h2>
                        
                        <div class="space-y-6">
                            <div>
                                <label class="block text-neutral-600 text-sm font-medium mb-2">Forme juridique *</label>
                                <select name="formejuridique" x-model="forme" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" required>
                                    <option value="">Sélectionner</option>
                                    @foreach(config('creation.formes', []) as $cle => $libelle)
                                        <option value="{{ $cle }}">{{ $libelle }}</option>
                                    @endforeach
                                </select>
                                <p class="text-xs text-neutral-600 mt-2">Après l'envoi, vous voyez aussitôt la liste des pièces à fournir pour cette forme et les moyens de paiement.</p>
                            </div>
                            <div>
                                <label class="block text-neutral-600 text-sm font-medium mb-2"><span x-text="forme === 'ei' ? 'Nom commercial' : 'Dénomination sociale'">Dénomination sociale</span> *</label>
                                <input name="denomination" type="text" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" placeholder="Ex: MON ENTREPRISE SARL" required>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4" x-show="forme !== 'ei'">
                                <div>
                                    <label class="block text-neutral-600 text-sm font-medium mb-2">Capital social (FCFA) *</label>
                                    <input name="capital" type="number" min="0" :required="forme !== 'ei'" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" placeholder="1 000 000">
                                </div>
                                <div>
                                    <label class="block text-neutral-600 text-sm font-medium mb-2">Associés *</label>
                                    <input name="nombre_associes" type="number" min="1" :max="['sarlu', 'sasu'].includes(forme) ? 1 : 500" :required="forme !== 'ei'" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" placeholder="Nombre">
                                    <p class="text-xs text-neutral-600 mt-1" x-show="['sarlu', 'sasu'].includes(forme)">Associé unique : indiquez 1.</p>
                                </div>
                            </div>
                            <div>
                                <label class="block text-neutral-600 text-sm font-medium mb-2">Objet social (Activités) *</label>
                                <textarea name="objet_social" rows="3" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" placeholder="Décrivez l'activité..." required></textarea>
                            </div>
                            
                            <div class="pt-4">
                                <button type="button" @click="if (DckForms.validateStep($el.closest('[data-step]'))) step = 2" class="w-full bg-[#FFD700] text-black font-bold py-3 rounded-none hover:bg-[#F2C200] transition flex items-center justify-center">
                                    Continuer vers l'étape 2
                                    <svg class="ml-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Étape 2 -->
                    <div x-show="step === 2" x-transition x-cloak data-step="2">
                        <div class="flex items-center justify-between mb-6">
                            <span class="text-sm font-semibold text-neutral-600">Étape 2 sur 3</span>
                            <div class="flex space-x-2">
                                <span class="w-3 h-3 rounded-full bg-[#FFD700]"></span>
                                <span class="w-3 h-3 rounded-full bg-[#FFD700]"></span>
                                <span class="w-3 h-3 rounded-full bg-neutral-200"></span>
                            </div>
                        </div>
                        <h2 class="text-2xl font-bold text-black mb-8">Représentation & Localisation</h2>
                        
                        <div class="space-y-6">
                            <div>
                                <label class="block text-neutral-600 text-sm font-medium mb-2">Nom du représentant légal *</label>
                                <input name="nom" type="text" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" placeholder="Nom et prénoms" required>
                            </div>
                            <div>
                                <label class="block text-neutral-600 text-sm font-medium mb-2"><span x-text="forme === 'ei' ? 'Adresse du local' : 'Siège social'">Siège social</span> *</label>
                                <input name="siege_social" type="text" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" placeholder="Adresse complète" required>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-neutral-600 text-sm font-medium mb-2">Ville *</label>
                                    <input name="ville" type="text" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" placeholder="Abidjan" required>
                                </div>
                                <div x-show="forme !== 'ei'">
                                    <label class="block text-neutral-600 text-sm font-medium mb-2">Durée (Années) *</label>
                                    <input name="duree" type="number" min="1" max="99" :required="forme !== 'ei'" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" placeholder="Généralement 99">
                                </div>
                            </div>
                            <div class="flex space-x-4 pt-4">
                                <button type="button" @click="step = 1" class="flex-1 border border-[#E0E0E0] text-black font-bold py-3 rounded-none hover:bg-[#FEF9E7] transition">Retour</button>
                                <button type="button" @click="if (DckForms.validateStep($el.closest('[data-step]'))) step = 3" class="flex-2 bg-[#FFD700] text-black font-bold py-3 px-6 rounded-none hover:bg-[#F2C200] transition">Étape finale</button>
                            </div>
                        </div>
                    </div>

                    <!-- Étape 3 -->
                    <div x-show="step === 3" x-transition x-cloak data-step="3">
                        <div class="flex items-center justify-between mb-6">
                            <span class="text-sm font-semibold text-neutral-600">Étape 3 sur 3</span>
                            <div class="flex space-x-2">
                                <span class="w-3 h-3 rounded-full bg-[#FFD700]"></span>
                                <span class="w-3 h-3 rounded-full bg-[#FFD700]"></span>
                                <span class="w-3 h-3 rounded-full bg-[#FFD700]"></span>
                            </div>
                        </div>
                        <h2 class="text-2xl font-bold text-black mb-8">Contact & Validation</h2>
                        
                        <div class="space-y-6">
                            <div>
                                <label class="block text-neutral-600 text-sm font-medium mb-2">Votre Email *</label>
                                <input name="email" type="email" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" placeholder="votre@email.com" required>
                            </div>
                            <div>
                                <label class="block text-neutral-600 text-sm font-medium mb-2">Votre Téléphone *</label>
                                <input name="telephone" type="tel" class="w-full px-4 py-3 rounded-none bg-white border border-[#E0E0E0] text-black focus:border-black outline-none" placeholder="+225 XX XX XX XX XX" required>
                            </div>
                            <div>
                                <label class="flex items-start text-sm text-neutral-600 cursor-pointer">
                                    <input type="checkbox" name="certification" value="1" required class="mt-1 mr-3">
                                    <span>Je certifie l'exactitude des informations et accepte d'être recontacté pour la rédaction de mes statuts.</span>
                                </label>
                            </div>
                            <div class="flex space-x-4 pt-4">
                                <button type="button" @click="step = 2" class="flex-1 border border-[#E0E0E0] text-black font-bold py-3 rounded-none hover:bg-[#FEF9E7] transition">Retour</button>
                                <button type="submit" class="flex-2 bg-[#FFD700] text-black font-bold py-3 px-8 rounded-none hover:bg-[#F2C200] transition">Créer mon entreprise</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Sidebar Info -->
            <div class="space-y-8">
                <div class="advantage-card rounded-none">
                    <div class="flex items-start space-x-4">
                        <div class="text-3xl text-[#785C03] mt-1"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-rocket"></use></svg></div>
                        <div>
                            <h3 class="text-lg font-semibold text-black mb-2">Création d'entreprise</h3>
                            <p class="text-neutral-600 text-sm">Nous vous accompagnons dans la rédaction des statuts et les formalités jusqu'à l'immatriculation au CEPICI.</p>
                        </div>
                    </div>
                </div>
                
                <div class="advantage-card rounded-none">
                    <div class="flex items-start space-x-4">
                        <div class="text-3xl text-[#785C03] mt-1"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-scales"></use></svg></div>
                        <div>
                            <h3 class="text-lg font-semibold text-black mb-2">Accompagnement Juridique</h3>
                            <p class="text-neutral-600 text-sm">Nos juristes rédigent vos statuts personnalisés et gèrent toutes les formalités.</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white border border-[#E0E0E0] rounded-none p-8">
                    <h3 class="text-lg font-bold text-black mb-6">Conditions Générales</h3>
                    <ul class="space-y-4 text-sm text-neutral-600">
                        <li class="flex items-start">
                            <span class="text-[#785C03] mr-3">•</span>
                            <span>Capital minimum : 1 FCFA (SARL) ou 10 000 000 FCFA (SA).</span>
                        </li>
                        <li class="flex items-start">
                            <span class="text-[#785C03] mr-3">•</span>
                            <span>Pièce d'identité valide ou passeport requis pour l'immatriculation.</span>
                        </li>
                        <li class="flex items-start">
                            <span class="text-[#785C03] mr-3">•</span>
                            <span>Justificatif de domicile du siège social requis.</span>
                        </li>
                    </ul>
                </div>

                <div class="bg-gradient-to-br from-[#FEF9E7] to-transparent border border-[#E0E0E0] rounded-none p-8 text-center">
                    <h4 class="text-black font-bold mb-2">Besoin d'aide ?</h4>
                    <p class="text-neutral-600 text-sm mb-6">Nos experts vous répondent par WhatsApp sous 15 minutes.</p>
                    <a href="https://wa.me/2250767131993" class="inline-block bg-[#FFD700] text-black px-6 py-3 rounded-none font-bold shadow-sm">Chatter sur WhatsApp</a>
                </div>
            </div>
        </div>
    </div>

  </main>

  <!-- Footer -->
  @include('partials.dk-footer')

  <!-- Notification -->
  <div class="notification" id="notification">
    <div class="notification-dot"></div>
    <div class="notification-text" id="notificationText"></div>
  </div>

  <script src="{{ asset('js/dk-home.js') }}?v={{ filemtime(public_path('js/dk-home.js')) }}" defer></script>
  <script src="{{ asset('js/notifications.js') }}"></script>
  <script src="{{ asset('js/forms.js') }}"></script>
  <script>
    document.getElementById('creationForm').dckShowStep = (n) => {
      Alpine.$data(document.getElementById('creationSteps')).step = parseInt(n, 10);
    };
  </script>
  <script src="//unpkg.com/alpinejs" defer></script>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      if (typeof initCursor === 'function') initCursor();
      if (typeof initNavbar === 'function') initNavbar();
      
      // Hover effects
      document.querySelectorAll('a, button, .advantage-card').forEach(el => {
          el.addEventListener('mouseenter', () => document.querySelector('.cursor-ring')?.classList.add('hovered'));
          el.addEventListener('mouseleave', () => document.querySelector('.cursor-ring')?.classList.remove('hovered'));
      });
    });
  </script>

  @include('partials.analytics')
</body>
</html>
