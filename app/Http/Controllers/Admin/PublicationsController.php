<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\Publication;
use App\Models\PublicationVersion;
use App\Support\Journal;
use App\Support\Medias;
use App\Support\Publications;
use App\Support\Ressources;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Code commun des modules « Articles » et « Actualités » du back-office.
 * Chaque module fixe son type et le préfixe de ses routes.
 */
abstract class PublicationsController extends Controller
{
    /** 'article' ou 'actualite' */
    protected string $type;

    /** Préfixe des noms de routes (admin.articles, admin.actualites). */
    protected string $routes;

    /** Libellés : [singulier, pluriel, « un article » / « une actualité »]. */
    protected array $libelles;

    // ─── Liste ──────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $etat = (string) $request->query('etat', '');

        $publications = Publication::with('modifiePar')->deType($this->type)
            ->when($q !== '', fn ($r) => $r->where(fn ($w) => $w->where('titre', 'like', "%{$q}%")->orWhere('slug', 'like', "%{$q}%")))
            ->when($etat === 'brouillon', fn ($r) => $r->where('statut', 'brouillon'))
            ->when($etat === 'archive', fn ($r) => $r->where('statut', 'archive'))
            ->when($etat === 'publie', fn ($r) => $r->visibles())
            ->when($etat === 'programme', fn ($r) => $r->where('statut', 'publie')->where('publie_le', '>', now()))
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->paginate((int) config('publications.par_page', 20))
            ->withQueryString();

        return view('admin.publications.index', $this->vue([
            'publications' => $publications,
            'q' => $q,
            'etat' => $etat,
        ]));
    }

    // ─── Création / modification ────────────────────────────────────────────

    public function create()
    {
        return view('admin.publications.form', $this->vue([
            'p' => new Publication(['type' => $this->type, 'statut' => 'brouillon']),
            'medias' => $this->mediasRecents(),
        ]));
    }

    public function edit(int $id)
    {
        $p = $this->trouver($id);

        return view('admin.publications.form', $this->vue([
            'p' => $p,
            'medias' => $this->mediasRecents(),
            'nbVersions' => $p->versions()->count(),
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->enregistrer($request, new Publication(['type' => $this->type]));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        return $this->enregistrer($request, $this->trouver($id));
    }

    private function enregistrer(Request $request, Publication $p): RedirectResponse
    {
        $action = (string) $request->input('action', 'brouillon');
        $nouvelle = ! $p->exists;
        $donnees = $this->valider($request, $p, $action);
        $etatAvant = $p->exists ? $p->etat() : null;

        try {
            DB::transaction(function () use ($request, $p, $donnees, $action, $nouvelle) {
                // Image principale importée directement depuis le formulaire.
                if ($request->hasFile('image_fichier')) {
                    $media = Medias::importer($request->file('image_fichier'), $donnees['image_alt'] ?? null);
                    Journal::admin('media.import', $media, 'succes', null, ['depuis' => $this->type]);
                    $donnees['image_id'] = $media->id;
                }

                $date = $donnees['publie_le'] ?? null;
                unset($donnees['publie_le']);
                $p->fill($donnees);
                $this->appliquerAction($p, $action, $date);
                $p->save();

                if ($nouvelle || $p->wasChanged(Publication::CHAMPS_CONTENU)) {
                    $p->enregistrerVersion($nouvelle ? 'creation' : 'modification');
                }
            });
        } catch (Throwable $e) {
            report($e);
            Journal::admin($this->type.'.'.($nouvelle ? 'creation' : 'modification'), $p->exists ? $p : ['type' => 'Publication', 'libelle' => $donnees['titre'] ?? ''], 'erreur', mb_substr($e->getMessage(), 0, 300));
            Journal::technique('publication.enregistrement', 'erreur', class_basename($e).' : '.mb_substr($e->getMessage(), 0, 300), ['type' => $this->type]);
            $message = $e instanceof \RuntimeException && ! $e instanceof \Illuminate\Database\QueryException
                ? $e->getMessage()
                : 'L\'enregistrement a échoué. Le contenu saisi est conservé ci-dessous ; réessayez.';

            return back()->withInput()->with('erreur', $message);
        }

        // Journal : création / modification, puis changement d'état éventuel.
        $detailsSlug = ['slug' => $p->slug, 'etat' => $p->etat()];
        Journal::admin($this->type.'.'.($nouvelle ? 'creation' : 'modification'), $p, 'succes', null, $detailsSlug);
        $etatApres = $p->etat();
        if ($etatApres !== $etatAvant) {
            $evenement = match ($etatApres) {
                'publie' => 'publication',
                'programme' => 'programmation',
                'brouillon' => $etatAvant ? 'depublication' : null,
                'archive' => 'archivage',
                default => null,
            };
            if ($evenement) {
                Journal::admin($this->type.'.'.$evenement, $p, 'succes', null, $detailsSlug + ['date' => $p->publie_le?->toIso8601String()]);
            }
        }

        $message = match ($p->etat()) {
            'publie' => ucfirst($this->libelles[0]).' publié'.($this->type === 'actualite' ? 'e' : '').' : '.$p->urlPublique(),
            'programme' => ucfirst($this->libelles[0]).' programmé'.($this->type === 'actualite' ? 'e' : '').' pour le '.$p->publie_le->format('d/m/Y à H:i').'.',
            default => 'Enregistré'.($this->type === 'actualite' ? 'e' : '').' ('.mb_strtolower($p->libelleEtat()).').',
        };

        return redirect()->route($this->routes.'.edit', $p->id)->with('status', $message);
    }

    /** Statut et date de publication selon le bouton utilisé. */
    private function appliquerAction(Publication $p, string $action, ?Carbon $date): void
    {
        switch ($action) {
            case 'publier':
                // Déjà en ligne : la date de première publication est conservée.
                $dateEnLigne = $p->getOriginal('statut') === 'publie' ? $p->getOriginal('publie_le') : null;
                $p->publie_le = $dateEnLigne && ! $dateEnLigne->isFuture() ? $dateEnLigne : now();
                $p->statut = 'publie';
                break;
            case 'programmer':
                $p->statut = 'publie';
                $p->publie_le = $date;
                break;
            case 'enregistrer':
                // Modification d'un contenu publié, programmé ou archivé : statut inchangé.
                if ($date) {
                    $p->publie_le = $date;
                }
                break;
            default: // brouillon
                $p->statut = 'brouillon';
                $p->publie_le = $date;
        }
    }

    /** @return array<string, mixed> données validées (publie_le en Carbon UTC) */
    private function valider(Request $request, Publication $p, string $action): array
    {
        $axes = array_keys(Ressources::axes());
        $poidsMax = (int) config('publications.medias.poids_max_ko', 8192);

        $request->merge([
            'slug' => trim((string) $request->input('slug')) !== '' ? trim((string) $request->input('slug')) : null,
        ]);

        $v = validator($request->all(), [
            'action' => 'required|in:brouillon,publier,programmer,enregistrer',
            'titre' => 'required|string|max:255',
            'slug' => 'nullable|string|max:150',
            'titre_seo' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'axe' => ['nullable', 'string', 'in:'.implode(',', $axes)],
            'html' => 'nullable|string|max:1000000',
            'css' => 'nullable|string|max:200000',
            'image_id' => 'nullable|integer|exists:medias,id',
            'image_sociale_id' => 'nullable|integer|exists:medias,id',
            'image_alt' => 'nullable|string|max:500',
            'image_fichier' => 'nullable|file|max:'.$poidsMax,
            'publie_le' => 'nullable|date',
        ], [
            'titre.required' => 'Le titre est obligatoire.',
            'image_fichier.max' => 'Image trop lourde : '.round($poidsMax / 1024).' Mo maximum.',
            'publie_le.date' => 'Date de publication invalide.',
        ], [
            'titre' => 'titre', 'slug' => 'slug', 'titre_seo' => 'titre SEO', 'meta_description' => 'meta description',
            'html' => 'code HTML', 'css' => 'CSS', 'image_alt' => 'texte alternatif', 'publie_le' => 'date de publication',
        ]);

        $v->after(function ($v) use ($request, $p, $action) {
            $slug = $request->input('slug') ?: Publications::slugLibre($this->type, (string) $request->input('titre'), $p->id);
            if ($erreur = Publications::erreurSlug($this->type, $slug, $p->id)) {
                $v->errors()->add('slug', $erreur);
            }
            $date = $this->date($request->input('publie_le'));
            if ($action === 'programmer' && (! $date || ! $date->isFuture())) {
                $v->errors()->add('publie_le', 'Pour programmer, indiquez une date et une heure à venir.');
            }
            if (in_array($action, ['publier', 'programmer'], true) && trim(strip_tags((string) $request->input('html'), '<img><iframe><video>')) === '') {
                $v->errors()->add('html', 'Le contenu HTML est vide : rien à publier.');
            }
            // Image principale sans texte alternatif (SEO, accessibilité) : bloquant à la publication.
            $mediaId = $request->input('image_id');
            $altMedia = $mediaId ? Media::find($mediaId)?->alt : null;
            if (in_array($action, ['publier', 'programmer'], true) && ($mediaId || $request->hasFile('image_fichier'))
                && trim((string) $request->input('image_alt')) === '' && trim((string) $altMedia) === '') {
                $v->errors()->add('image_alt', 'Indiquez le texte alternatif de l\'image principale.');
            }
        });

        $data = $v->validate();

        $data['slug'] = $data['slug'] ?? Publications::slugLibre($this->type, $data['titre'], $p->id);
        $data['publie_le'] = $this->date($data['publie_le'] ?? null);
        if ($this->type !== 'article') {
            $data['axe'] = null;
        }
        foreach (['titre_seo', 'meta_description', 'image_alt'] as $champ) {
            $data[$champ] = isset($data[$champ]) && trim($data[$champ]) !== '' ? trim($data[$champ]) : null;
        }
        $data['titre'] = trim($data['titre']);
        unset($data['action'], $data['image_fichier']);

        return $data;
    }

    /** Date saisie (champ datetime-local, heure d'Abidjan = UTC). */
    private function date(?string $valeur): ?Carbon
    {
        if ($valeur === null || trim($valeur) === '') {
            return null;
        }
        try {
            return Carbon::parse($valeur, Ressources::FUSEAU)->utc();
        } catch (Throwable) {
            return null;
        }
    }

    // ─── Actions ────────────────────────────────────────────────────────────

    public function depublier(int $id): RedirectResponse
    {
        $p = $this->trouver($id);

        return $this->changerStatut($p, 'brouillon', 'depublication', 'Dépublié : la page n\'est plus visible (retour en brouillon).');
    }

    public function archiver(int $id): RedirectResponse
    {
        $p = $this->trouver($id);

        return $this->changerStatut($p, 'archive', 'archivage', 'Archivé : la page n\'est plus visible.');
    }

    private function changerStatut(Publication $p, string $statut, string $evenement, string $message): RedirectResponse
    {
        try {
            $p->statut = $statut;
            $p->save();
        } catch (Throwable $e) {
            report($e);
            Journal::admin($this->type.'.'.$evenement, $p, 'erreur', mb_substr($e->getMessage(), 0, 300));

            return back()->with('erreur', 'L\'opération a échoué. Réessayez.');
        }
        Journal::admin($this->type.'.'.$evenement, $p, 'succes', null, ['slug' => $p->slug]);

        return redirect()->route($this->routes.'.edit', $p->id)->with('status', $message);
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $p = $this->trouver($id);
        if ($request->input('confirmation') !== 'oui') {
            return back()->with('erreur', 'Suppression non confirmée.');
        }

        try {
            DB::transaction(function () use ($p) {
                // Le slug est libéré (il pourra resservir) ; l'historique des versions est conservé.
                $p->slug = mb_substr($p->slug, 0, 150).'--supprime-'.$p->id;
                $p->saveQuietly();
                $p->delete();
            });
        } catch (Throwable $e) {
            report($e);
            Journal::admin($this->type.'.suppression', $p, 'erreur', mb_substr($e->getMessage(), 0, 300));

            return back()->with('erreur', 'La suppression a échoué. Réessayez.');
        }
        Journal::admin($this->type.'.suppression', $p, 'succes');

        return redirect()->route($this->routes.'.index')->with('status', '« '.$p->titre.' » a été supprimé'.($this->type === 'actualite' ? 'e' : '').'.');
    }

    // ─── Aperçu ─────────────────────────────────────────────────────────────

    /** Aperçu d'une publication enregistrée (même rendu que la page publique). */
    public function apercu(int $id): Response
    {
        return $this->sansSuivi(Publications::vue($this->trouver($id)->load(['image', 'imageSociale']), true));
    }

    /** Aperçu du formulaire en cours (non enregistré), ouvert dans un nouvel onglet. */
    public function apercuFormulaire(Request $request): Response
    {
        $request->validate([
            'titre' => 'nullable|string|max:255',
            'html' => 'nullable|string|max:1000000',
            'css' => 'nullable|string|max:200000',
            'image_id' => 'nullable|integer',
            'image_sociale_id' => 'nullable|integer',
            'id' => 'nullable|integer',
        ]);

        $p = new Publication();
        $p->forceFill([
            'type' => $this->type,
            'titre' => trim((string) $request->input('titre')) ?: 'Sans titre',
            'slug' => $request->input('slug') ?: Publications::slugLibre($this->type, (string) $request->input('titre') ?: 'apercu'),
            'titre_seo' => $request->input('titre_seo'),
            'meta_description' => $request->input('meta_description'),
            'axe' => $this->type === 'article' ? $request->input('axe') : null,
            'html' => (string) $request->input('html'),
            'css' => (string) $request->input('css'),
            'image_id' => $request->input('image_id') ?: null,
            'image_sociale_id' => $request->input('image_sociale_id') ?: null,
            'image_alt' => $request->input('image_alt'),
            'statut' => 'brouillon',
            'publie_le' => $this->date($request->input('publie_le')) ?? now(),
        ]);
        // Même conteneur que la publication enregistrée (CSS isolé identique).
        if ($request->filled('id') && Publication::deType($this->type)->whereKey($request->input('id'))->exists()) {
            $p->id = (int) $request->input('id');
        }
        $p->setRelation('image', $p->image_id ? Media::find($p->image_id) : null);
        $p->setRelation('imageSociale', $p->image_sociale_id ? Media::find($p->image_sociale_id) : null);

        return $this->sansSuivi(Publications::vue($p, true));
    }

    /**
     * Les aperçus réutilisent le gabarit public : on retire le suivi analytique
     * (aucune mesure d'audience sur l'administration).
     */
    private function sansSuivi($vue): Response
    {
        $html = $vue instanceof \Illuminate\Contracts\View\View ? $vue->render() : (string) $vue;
        $motifs = [
            '#<script\b[^>]*>\s*window\.DCK_ANALYTICS\s*=.*?</script>#is',
            '#<script\b[^>]*\bsrc="[^"]*/js/analytics\.js[^"]*"[^>]*>\s*</script>#is',
            '#<script\b[^>]*\bsrc="[^"]*googletagmanager\.com[^"]*"[^>]*>\s*</script>#is',
            '#<script\b[^>]*>(?:(?!</script>).)*googletagmanager(?:(?!</script>).)*</script>#is',
            '#<noscript\b[^>]*>(?:(?!</noscript>).)*googletagmanager(?:(?!</noscript>).)*</noscript>#is',
            '#<div class="dck-consent"[^>]*>.*?</fieldset>\s*</div>\s*<div class="dck-consent__actions">.*?</div>\s*</div>\s*</div>#is',
        ];
        $html = preg_replace($motifs, '', $html) ?? $html;
        // dataLayer neutre : un éventuel appel restant ne transmet rien.
        $html = str_replace('<head>', "<head>\n<script>window.DCK_APERCU_ADMIN=true;window['ga-disable-all']=true;</script>", $html);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    // ─── Versions ───────────────────────────────────────────────────────────

    public function versions(int $id)
    {
        $p = $this->trouver($id);

        return view('admin.publications.versions', $this->vue([
            'p' => $p,
            'versions' => $p->versions()->paginate(30),
        ]));
    }

    public function version(int $id, int $version)
    {
        $p = $this->trouver($id);
        $v = PublicationVersion::where('publication_id', $p->id)->findOrFail($version);

        return view('admin.publications.version', $this->vue(['p' => $p, 'v' => $v]));
    }

    public function restaurer(int $id, int $version): RedirectResponse
    {
        $p = $this->trouver($id);
        $v = PublicationVersion::where('publication_id', $p->id)->findOrFail($version);
        $d = $v->donnees ?? [];

        try {
            DB::transaction(function () use ($p, $v, $d) {
                foreach (Publication::CHAMPS_CONTENU as $champ) {
                    if (array_key_exists($champ, $d)) {
                        $p->{$champ} = $d[$champ];
                    }
                }
                // Le statut et la date restent ceux d'aujourd'hui : restaurer n'est ni publier ni dépublier.
                if (Publications::erreurSlug($this->type, (string) $p->slug, $p->id)) {
                    $p->slug = $p->getOriginal('slug');
                }
                foreach (['image_id', 'image_sociale_id'] as $champ) {
                    if ($p->{$champ} && ! Media::whereKey($p->{$champ})->exists()) {
                        $p->{$champ} = null; // média supprimé depuis
                    }
                }
                $p->save();
                $p->enregistrerVersion('restauration');
            });
        } catch (Throwable $e) {
            report($e);
            Journal::admin($this->type.'.restauration_version', $p, 'erreur', mb_substr($e->getMessage(), 0, 300), ['version' => $v->numero]);
            Journal::technique('publication.restauration', 'erreur', class_basename($e).' : '.mb_substr($e->getMessage(), 0, 300));

            return back()->with('erreur', 'La restauration a échoué. Réessayez.');
        }
        Journal::admin($this->type.'.restauration_version', $p, 'succes', 'Version '.$v->numero.' restaurée', ['version' => $v->numero, 'etat' => $p->etat()]);

        return redirect()->route($this->routes.'.edit', $p->id)
            ->with('status', 'Version '.$v->numero.' restaurée (une nouvelle version a été créée).'.($p->estVisible() ? ' La page publique est à jour.' : ''));
    }

    // ─── Utilitaires ────────────────────────────────────────────────────────

    protected function trouver(int $id): Publication
    {
        return Publication::deType($this->type)->with(['image', 'imageSociale'])->findOrFail($id);
    }

    private function mediasRecents()
    {
        return Media::latest('id')->limit(60)->get();
    }

    protected function vue(array $donnees): array
    {
        return $donnees + [
            'type' => $this->type,
            'routes' => $this->routes,
            'libelles' => $this->libelles,
            'axes' => $this->type === 'article' ? Ressources::axes() : [],
        ];
    }
}
