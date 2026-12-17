@extends('layouts.golden')

@section('content')
<style>
    .offres-page-section { background: var(--noir); color: var(--blanc); }
    .offre-card {
        background: var(--gris);
        border: 1px solid var(--ligne);
        padding: 40px 30px;
        transition: all 0.4s var(--transition);
        position: relative;
        overflow: hidden;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .offre-card:hover {
        border-color: var(--or-base);
        transform: translateY(-5px);
    }
    .offre-badge {
        position: absolute;
        top: 20px;
        right: 20px;
        background: var(--or-degrade);
        color: #1A1000;
        font-size: 10px;
        font-weight: 700;
        padding: 4px 12px;
        letter-spacing: 1px;
        text-transform: uppercase;
    }
    .offre-icon {
        width: 50px;
        height: 50px;
        border: 1px solid var(--ligne);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        margin-bottom: 30px;
        color: var(--dck-accent-text);
    }
    .offre-title {
        font-size: 24px;
        font-weight: 600;
        margin-bottom: 10px;
        background: var(--dck-accent-text-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    .offre-price {
        font-size: 18px;
        font-weight: 700;
        color: var(--blanc);
        margin-bottom: 24px;
    }
    .offre-feature-list {
        list-style: none;
        padding: 0;
        margin: 0 0 30px 0;
        flex-grow: 1;
    }
    .offre-feature-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        font-size: 14px;
        color: var(--dck-text-muted);
        margin-bottom: 12px;
    }
    .offre-feature-item .icon {
        color: var(--dck-accent-text);
        margin-top: 4px;
    }
    .offre-adh-note {
        font-size: 11px;
        color: var(--dck-text-subtle);
        font-style: italic;
        margin-top: auto;
        padding-top: 20px;
    }
    .btn-add-offre {
        background: transparent;
        border: 1px solid var(--ligne);
        color: var(--blanc);
        padding: 14px 24px;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: 1px;
        text-transform: uppercase;
        transition: all 0.3s;
        cursor: none;
        margin-top: 24px;
    }
    .btn-add-offre:hover {
        background: var(--or-degrade);
        color: #1A1000;
        border-color: transparent;
    }
    .return-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--dck-text-muted);
        text-decoration: none;
        font-size: 14px;
        margin-bottom: 40px;
        transition: color 0.3s;
    }
    .return-link:hover { color: var(--dck-accent-text); }
</style>

<section class="offres-page-section py-20">
    <div class="container mx-auto px-6">
        
        {{-- Fil d'Ariane (liens réels) à la place de l'ancien « Retour » en JavaScript. --}}
        @include('partials.fil-ariane', ['route' => 'services.offres', 'classe' => 'dck-breadcrumb--inline'])

        <div class="section-header mb-16">
            <div class="section-tag">Catalogue</div>
            <h1 class="section-title">Nos <em>Offres</em><strong>de Services</strong></h1>
            <p class="section-intro">
                Cabinet agréé FDFP et centre de gestion agréé (CGA n° 296), nous développons des compétences pointues pour accompagner la performance de vos équipes.
            </p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            
            {{-- Offre 1 --}}
            <div class="offre-card">
                <div class="offre-badge">Offre 1</div>
                <div class="offre-icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-calculator"></use></svg></div>
                <h2 class="offre-title">TEE</h2>
                <div class="offre-price">60.000 F / an <span style="font-size:12px; font-weight:400; color:var(--dck-text-subtle)">(5.000 F/mois)</span></div>
                
                <ul class="offre-feature-list">
                    <li class="offre-feature-item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg><span>Critère : CA ≤ 15 millions</span></li>
                    <li class="offre-feature-item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg><span>Déclaration annuelle TEE incluse</span></li>
                    <li class="offre-feature-item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg><span>Comptabilité & Juridique sur demande</span></li>
                </ul>
                
                <div class="offre-adh-note">Droit d'adhésion : 25.000 F</div>
                <button onclick="openModal('Offre 1')" class="btn-add-offre">Ajouter au devis</button>
            </div>

            {{-- Offre 2 --}}
            <div class="offre-card">
                <div class="offre-badge">Offre 2</div>
                <div class="offre-icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-briefcase"></use></svg></div>
                <h2 class="offre-title">TEE</h2>
                <div class="offre-price">360.000 F / an <span style="font-size:12px; font-weight:400; color:var(--dck-text-subtle)">(30.000 F/mois)</span></div>
                
                <ul class="offre-feature-list">
                    <li class="offre-feature-item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg><span>Critère : 15M < CA ≤ 30 millions</span></li>
                    <li class="offre-feature-item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg><span>Supervision comptable (max 50 op./mois)</span></li>
                    <li class="offre-feature-item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg><span>Déclarations TEE annuelles</span></li>
                    <li class="offre-feature-item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg><span>Déclarations CNPS & DISA</span></li>
                </ul>
                
                <div class="offre-adh-note">Droit d'adhésion : 25.000 F</div>
                <button onclick="openModal('Offre 2')" class="btn-add-offre">Ajouter au devis</button>
            </div>

            {{-- Offre 3 --}}
            <div class="offre-card">
                <div class="offre-badge">Offre 3</div>
                <div class="offre-icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-chart"></use></svg></div>
                <h2 class="offre-title">TEE</h2>
                <div class="offre-price">504.000 F / an <span style="font-size:12px; font-weight:400; color:var(--dck-text-subtle)">(42.000 F/mois)</span></div>
                
                <ul class="offre-feature-list">
                    <li class="offre-feature-item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg><span>Critère : 30M < CA ≤ 50 millions</span></li>
                    <li class="offre-feature-item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg><span>Régularisation complète SYSCOHADA</span></li>
                    <li class="offre-feature-item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg><span>Établissement de TOUTES les déclarations</span></li>
                    <li class="offre-feature-item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg><span>Assistance juridique & sociale complète</span></li>
                </ul>
                
                <div class="offre-adh-note">Droit d'adhésion : 25.000 F</div>
                <button onclick="openModal('Offre 3')" class="btn-add-offre">Ajouter au devis</button>
            </div>

            {{-- RME --}}
            <div class="offre-card">
                <div class="offre-badge">RME</div>
                <div class="offre-icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-building"></use></svg></div>
                <h2 class="offre-title">Micro-Entreprise</h2>
                <div class="offre-price">1.020.000 F / an <span style="font-size:12px; font-weight:400; color:var(--dck-text-subtle)">(85.000 F/mois)</span></div>
                
                <ul class="offre-feature-list">
                    <li class="offre-feature-item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg><span>Critère : CA > 50 millions</span></li>
                    <li class="offre-feature-item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg><span>Révision et veille fiscale permanente</span></li>
                    <li class="offre-feature-item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg><span>Gestion des paies, ruptures & DISA</span></li>
                    <li class="offre-feature-item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg><span>Supervision comptable approfondie</span></li>
                </ul>
                
                <div class="offre-adh-note">Droit d'adhésion : 35.000 F</div>
                <button onclick="openModal('RME')" class="btn-add-offre">Ajouter au devis</button>
            </div>
            
        </div>
    </div>
</section>

<!-- MODAL FORMULAIRE -->
<div id="offre-form-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-[2000] p-4">
    <div class="bg-white border border-[#E0E0E0] rounded-none p-8 w-full max-w-lg relative shadow-2xl">
        <button onclick="closeModal()" class="absolute top-4 right-4 text-neutral-600 hover:text-black transition">
            <svg class="icon text-2xl" aria-hidden="true" focusable="false"><use href="#icon-close"></use></svg>
        </button>
        <h2 class="text-2xl font-bold mb-6 text-black">Souscription : <span id="offre_title_display" class="text-[#785C03]"></span></h2>
     <form id="offreForm" onsubmit="handleOffreSubmit(event)">
    @csrf
    <input type="hidden" name="offre" id="offre_type">

    <div class="mb-5">
        <label class="block text-neutral-600 text-sm font-medium mb-2 uppercase tracking-wider">Nom du contact *</label>
        <input type="text" name="client" class="w-full bg-white border border-[#E0E0E0] rounded-none px-4 py-3 text-black focus:outline-none focus:border-black transition" required>
    </div>

    <div class="mb-5">
        <label class="block text-neutral-600 text-sm font-medium mb-2 uppercase tracking-wider">Nom de l'entreprise *</label>
        <input type="text" name="entreprise" class="w-full bg-white border border-[#E0E0E0] rounded-none px-4 py-3 text-black focus:outline-none focus:border-black transition" required>
    </div>

    <div class="mb-5">
        <label class="block text-neutral-600 text-sm font-medium mb-2 uppercase tracking-wider">Numéro SIRET / RCCM</label>
        <input type="text" name="siret" class="w-full bg-white border border-[#E0E0E0] rounded-none px-4 py-3 text-black focus:outline-none focus:border-black transition">
    </div>

    <div class="mb-6">
        <label class="block text-neutral-600 text-sm font-medium mb-2 uppercase tracking-wider">Email de contact *</label>
        <input type="email" name="email" class="w-full bg-white border border-[#E0E0E0] rounded-none px-4 py-3 text-black focus:outline-none focus:border-black transition" required>
    </div>

    <div class="mb-6">
        <label class="block text-neutral-600 text-sm font-medium mb-2 uppercase tracking-wider">Téléphone *</label>
        <input type="tel" name="tel" placeholder="+225 XX XX XX XX XX" class="w-full bg-white border border-[#E0E0E0] rounded-none px-4 py-3 text-black focus:outline-none focus:border-black transition" required>
    </div>

    <button type="submit" id="offreSubmitBtn" class="w-full bg-[#FFD700] hover:bg-[#F2C200] text-black py-4 px-6 rounded-none font-bold uppercase tracking-widest transition transform hover:-translate-y-1">Confirmer la demande</button>
</form>
    </div>
</div>

<script>
function openModal(offre) {
    document.getElementById('offre_type').value = offre;
    document.getElementById('offre_title_display').textContent = offre;
    const modal = document.getElementById('offre-form-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeModal() {
    const modal = document.getElementById('offre-form-modal');
    modal.classList.remove('flex');
    modal.classList.add('hidden');
}

function handleOffreSubmit(e) {
    e.preventDefault();
    const form = e.target;
    const btn = document.getElementById('offreSubmitBtn');
    const data = Object.fromEntries(new FormData(form).entries());

    btn.disabled = true;
    btn.textContent = 'Envoi en cours...';

    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 15000);

    fetch('{{ route("quote.submit") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify(data),
        signal: controller.signal
    })
    .then(r => r.json().catch(() => ({})))
    .then(res => {
        if (res.success) {
            if (typeof window.dckTrack === 'function') {
                window.dckTrack('request_quote', { offer_family: data.offre || 'catalogue' });
                window.dckTrack('generate_lead', { form_name: 'devis', offer_family: data.offre || 'catalogue' });
            }
            form.reset();
            closeModal();
            if (res.dossier && res.dossier.suivi_url) {
                // Devis « Assistance à la formalisation » : dossier de création ouvert, suivi en ligne.
                alert(res.message);
                window.location.href = res.dossier.suivi_url;
                return;
            }
            alert('Votre demande a bien été envoyée. Notre équipe vous contactera sous 24h.');
        } else {
            const errMsg = res.errors
                ? Object.values(res.errors).flat().join('\n')
                : (res.message || 'Réessayez plus tard.');
            alert('Erreur : ' + errMsg);
        }
    })
    .catch(err => {
        alert(err && err.name === 'AbortError'
            ? 'Délai dépassé (15 s). Vérifiez votre connexion ou appelez-nous.'
            : 'Erreur de connexion au serveur.');
    })
    .finally(() => {
        clearTimeout(timer);
        btn.disabled = false;
        btn.textContent = 'Confirmer la demande';
    });
}
</script>
@endsection
