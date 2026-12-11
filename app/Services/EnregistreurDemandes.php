<?php

namespace App\Services;

use App\Models\Demande;
use App\Support\Journal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Throwable;

/**
 * Conserve chaque soumission de formulaire public dans la table « demandes »
 * (module « Demandes » du back-office) et la note dans le journal.
 *
 * N'échoue jamais : une erreur est journalisée (catégorie technique) sans
 * interrompre le parcours du visiteur.
 */
class EnregistreurDemandes
{
    /** Clés jamais conservées dans les réponses. */
    private const CLES_EXCLUES = ['_token', '_method'];

    private const MOTIF_SECRET = '/pass(word)?|mot_?de_?passe|secret|token|captcha/i';

    /**
     * @param  string  $type     Clé de config('demandes.types')
     * @param  array   $donnees  Données validées (complètent la requête)
     * @param  array   $options  payload (remplace la capture de la requête), complements (ajoutés aux réponses), libelles, offre [cle, libelle],
     *                           contact [nom, entreprise, email, telephone], origine (Model ou [table, id]), request
     */
    public function enregistrer(string $type, array $donnees = [], array $options = []): ?Demande
    {
        try {
            /** @var Request|null $request */
            $request = $options['request'] ?? (app()->bound('request') ? request() : null);

            $payload = array_key_exists('payload', $options)
                ? self::nettoyer((array) $options['payload'])
                : $this->payloadRequete($request, $donnees);
            // Informations connues du serveur seulement (ex. événement choisi dans l'URL).
            $payload += self::nettoyer((array) ($options['complements'] ?? []));

            $offre = $options['offre'] ?? $this->offre($type, $payload);
            $contact = ($options['contact'] ?? []) + $this->contact($payload);
            [$origineTable, $origineId] = $this->origine($options['origine'] ?? null);
            $provenance = $request && $request->hasSession() ? (array) $request->session()->get('dck_provenance', []) : [];
            $libelles = ($options['libelles'] ?? []) + Demande::libellesPour($type, $payload);

            $demande = Demande::create([
                'reference' => Demande::prochaineReference(),
                'type' => $type,
                'type_libelle' => Demande::types()[$type] ?? $type,
                'offre_cle' => self::court($offre[0] ?? null, 150),
                'offre_libelle' => self::court($offre[1] ?? null, 255),
                'nom' => self::court($contact['nom'] ?? null, 255),
                'entreprise' => self::court($contact['entreprise'] ?? null, 255),
                'email' => self::court($contact['email'] ?? null, 255),
                'telephone' => self::court($contact['telephone'] ?? null, 60),
                'payload' => $payload,
                'libelles' => $libelles ?: null,
                'page_envoi' => $request ? self::court($request->headers->get('referer'), 2000) : null,
                'url_action' => $request ? self::court($request->fullUrl(), 2000) : null,
                'referer' => self::court($provenance['referer'] ?? null, 2000),
                'user_agent' => $request ? self::court($request->userAgent(), 1000) : null,
                'utm_source' => self::court($provenance['utm_source'] ?? null, 255),
                'utm_medium' => self::court($provenance['utm_medium'] ?? null, 255),
                'utm_campaign' => self::court($provenance['utm_campaign'] ?? null, 255),
                'utm_term' => self::court($provenance['utm_term'] ?? null, 255),
                'utm_content' => self::court($provenance['utm_content'] ?? null, 255),
                'gclid' => self::court($provenance['gclid'] ?? null, 255),
                'fbclid' => self::court($provenance['fbclid'] ?? null, 255),
                'page_arrivee' => self::court($provenance['page_arrivee'] ?? null, 2000),
                'provenance_le' => $provenance['le'] ?? null,
                'origine_table' => $origineTable,
                'origine_id' => $origineId,
                'source' => 'formulaire',
            ]);

            Journal::formulaire($type, 'succes', $demande->reference);

            return $demande;
        } catch (Throwable $e) {
            $message = self::messageSansDonnees($e);
            Journal::formulaire($type, 'erreur', null, 'Demande non enregistrée : '.$message);
            Journal::technique('demande.enregistrement', 'erreur', $message, ['formulaire' => $type]);

            return null;
        }
    }

    /**
     * Reprend une ligne d'une ancienne table de formulaire (commande demandes:importer-anciennes).
     * Toutes les colonnes sont conservées dans les réponses ; la date d'origine est gardée.
     * Renvoie null si la ligne est déjà présente (import idempotent).
     */
    public function importer(string $type, string $table, array $ligne, ?\Illuminate\Support\Carbon $date = null): ?Demande
    {
        $id = (string) ($ligne['id'] ?? '');
        if ($id === '' || Demande::where('origine_table', $table)->where('origine_id', $id)->exists()) {
            return null;
        }

        $payload = self::nettoyer($ligne);
        $date ??= now();

        $demande = new Demande([
            'reference' => Demande::prochaineReference($date),
            'type' => $type,
            'type_libelle' => Demande::types()[$type] ?? $type,
            'payload' => $payload,
            'libelles' => Demande::libellesPour($type, $payload) ?: null,
            'origine_table' => $table,
            'origine_id' => $id,
            'source' => 'import',
        ]);
        [$cle, $libelle] = $this->offre($type, $payload);
        $demande->offre_cle = self::court($cle, 150);
        $demande->offre_libelle = self::court($libelle, 255);
        foreach ($this->contact($payload) as $col => $valeur) {
            $demande->{$col} = self::court($valeur, $col === 'telephone' ? 60 : 255);
        }
        $demande->created_at = $date;
        $demande->updated_at = now();
        $demande->save();

        return $demande;
    }

    /** Toutes les réponses reçues (champs conditionnels compris), sans jeton ni mot de passe, fichiers décrits. */
    private function payloadRequete(?Request $request, array $donnees): array
    {
        $brut = $request ? $request->except(self::CLES_EXCLUES) : [];
        $fichiers = $request ? $request->allFiles() : [];

        // Les données validées complètent (valeurs normalisées par le contrôleur) sans écraser l'original.
        foreach ($donnees as $cle => $valeur) {
            if (! array_key_exists($cle, $brut)) {
                $brut[$cle] = $valeur;
            }
        }

        return self::nettoyer(array_replace_recursive($brut, $fichiers));
    }

    /** Retire jetons et mots de passe ; remplace chaque fichier par sa description. */
    public static function nettoyer(array $donnees): array
    {
        $out = [];
        foreach ($donnees as $cle => $valeur) {
            if (in_array($cle, self::CLES_EXCLUES, true) || (is_string($cle) && preg_match(self::MOTIF_SECRET, $cle))) {
                continue;
            }
            if ($valeur instanceof UploadedFile) {
                $out[$cle] = self::fichier($valeur);
            } elseif (is_array($valeur)) {
                $out[$cle] = self::nettoyer($valeur);
            } elseif ($valeur instanceof \DateTimeInterface) {
                $out[$cle] = $valeur->format('Y-m-d H:i:s');
            } elseif (is_object($valeur)) {
                $out[$cle] = method_exists($valeur, 'toArray') ? self::nettoyer($valeur->toArray()) : (string) json_encode($valeur);
            } else {
                $out[$cle] = $valeur;
            }
        }

        return $out;
    }

    /** Description d'un fichier envoyé (le fichier lui-même n'est pas copié). */
    public static function fichier(UploadedFile $f, ?string $stockage = null): array
    {
        return array_filter([
            '_fichier' => true,
            'nom' => Str::limit($f->getClientOriginalName(), 200, ''),
            'taille' => $f->isValid() ? $f->getSize() : null,
            'type' => $f->getClientMimeType(),
            'stockage' => $stockage,
        ], fn ($v) => $v !== null);
    }

    /** Offre ou prestation demandée [clé, libellé], selon le formulaire. */
    public function offre(string $type, array $p): array
    {
        $libelleType = Demande::types()[$type] ?? $type;

        return match ($type) {
            'devis' => $this->offreCatalogue($p['offre'] ?? $p['categorie'] ?? null) ?? ['devis', $libelleType],
            'contact' => filled($p['service'] ?? null) ? [Str::slug((string) $p['service']), (string) $p['service']] : ['contact', $libelleType],
            'formation' => filled($p['formation'] ?? null) ? ['formation-'.Str::slug((string) $p['formation']), 'Formation : '.$p['formation']] : ['formation', $libelleType],
            'modification' => filled($p['type_modification'] ?? null)
                ? ['modification-'.$p['type_modification'], \App\Http\Controllers\ModificationController::TYPES[$p['type_modification']] ?? (string) $p['type_modification']]
                : ['modification', $libelleType],
            'evenement' => filled($p['evenement'] ?? null) ? ['evenement-'.$p['evenement'], (string) ($p['evenement_titre'] ?? \App\Support\Actualites::trouver((string) $p['evenement'])['titre'] ?? $p['evenement'])] : ['evenement', $libelleType],
            default => [$type, $libelleType],
        };
    }

    /** Rapproche une offre envoyée (libellé) du catalogue config/offers.php. */
    private function offreCatalogue(mixed $offre): ?array
    {
        if (! is_string($offre) || trim($offre) === '') {
            return null;
        }
        foreach ((array) config('offers', []) as $o) {
            if (is_array($o) && (($o['id'] ?? null) === $offre || mb_strtolower($o['nom'] ?? '') === mb_strtolower(trim($offre)))) {
                return [$o['id'], $o['nom']];
            }
        }

        return [Str::slug($offre) ?: 'devis', $offre];
    }

    /** Coordonnées extraites pour la liste, quel que soit le nom des champs du formulaire. */
    public function contact(array $p): array
    {
        $premier = function (array $cles) use ($p) {
            foreach ($cles as $c) {
                if (isset($p[$c]) && is_scalar($p[$c]) && trim((string) $p[$c]) !== '') {
                    return trim((string) $p[$c]);
                }
            }

            return null;
        };

        return [
            'nom' => $premier(['nom', 'client', 'contact_name', 'nom_representant', 'nom_demandeur', 'representant_legal', 'signataire_nom', 'name']),
            'entreprise' => $premier(['entreprise', 'denomination', 'denomination_sociale', 'company_name', 'raison_sociale', 'societe']),
            'email' => $premier(['email', 'contact_email', 'signataire_email']),
            'telephone' => $premier(['telephone', 'tel', 'contact_phone', 'signataire_telephone', 'phone']),
        ];
    }

    /** @return array{0:?string,1:?string} */
    private function origine(mixed $origine): array
    {
        if ($origine instanceof Model && $origine->getKey() !== null) {
            return [$origine->getTable(), (string) $origine->getKey()];
        }
        if (is_array($origine) && isset($origine[0], $origine[1])) {
            return [(string) $origine[0], (string) $origine[1]];
        }

        return [null, null];
    }

    private static function court(mixed $valeur, int $max): ?string
    {
        if ($valeur === null || (! is_scalar($valeur))) {
            return null;
        }
        $valeur = trim((string) $valeur);

        return $valeur === '' ? null : mb_substr($valeur, 0, $max);
    }

    /** Message d'erreur sans valeur saisie (une erreur SQL ne garde que la requête). */
    public static function messageSansDonnees(Throwable $e): string
    {
        $message = $e instanceof QueryException
            ? 'Erreur base de données ('.$e->getCode().') : '.$e->getSql()
            : class_basename($e).' : '.$e->getMessage();
        // Une adresse e-mail citée dans un message d'erreur (serveur de mail) est masquée.
        $message = (string) preg_replace('/[^\s<>"\'@]+@[^\s<>"\']+/u', '[adresse masquée]', $message);

        return mb_substr($message, 0, 500);
    }
}
