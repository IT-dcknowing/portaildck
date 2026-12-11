<?php

namespace App\Support;

use App\Models\JournalActivite;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Point d'entrée unique pour écrire dans le journal des activités.
 * N'échoue jamais : si la base est indisponible, l'écriture est abandonnée
 * (et signalée dans le log Laravel) sans casser l'opération en cours.
 *
 *   Journal::admin('article.publication', $article, 'succes');
 *   Journal::formulaire('contact', 'succes', reference: 'DEM-2026-00012');
 *   Journal::technique('media.import', 'erreur', 'Format refusé');
 */
class Journal
{
    /** Clés jamais recopiées dans le journal (données personnelles). */
    private const CLES_INTERDITES = [
        'nom', 'name', 'prenom', 'email', 'mail', 'telephone', 'phone', 'tel',
        'whatsapp', 'message', 'adresse', 'password', 'mot_de_passe', 'entreprise',
        'societe', 'company', 'raison_sociale',
    ];

    /** Opération d'un administrateur (connexion, publication, suppression…). */
    public static function admin(string $action, mixed $cible = null, string $resultat = 'succes', ?string $message = null, array $details = []): void
    {
        self::ecrire('admin', $action, $resultat, $cible, $message, $details);
    }

    /** Enregistrement (réussi ou non) d'une soumission de formulaire public. */
    public static function formulaire(string $formulaire, string $resultat = 'succes', ?string $reference = null, ?string $message = null, array $details = []): void
    {
        self::ecrire('formulaire', 'formulaire.'.$formulaire, $resultat, $reference ? ['type' => 'demande', 'id' => $reference, 'libelle' => $reference] : null, $message, $details);
    }

    /** Erreur technique importante (enregistrement, publication, média, serveur). */
    public static function technique(string $action, string $resultat = 'erreur', ?string $message = null, array $details = []): void
    {
        self::ecrire('technique', $action, $resultat, null, $message, $details);
    }

    private static function ecrire(string $categorie, string $action, string $resultat, mixed $cible, ?string $message, array $details): void
    {
        try {
            $user = Auth::user();
            [$type, $id, $libelle] = self::cible($cible);

            JournalActivite::create([
                'categorie' => $categorie,
                'action' => mb_substr($action, 0, 80),
                'resultat' => array_key_exists($resultat, JournalActivite::RESULTATS) ? $resultat : 'erreur',
                'user_id' => $user?->getAuthIdentifier(),
                'acteur' => $user ? mb_substr((string) ($user->name ?: $user->email), 0, 190) : null,
                'cible_type' => $type,
                'cible_id' => $id,
                'cible_libelle' => $libelle,
                'message' => $message !== null ? mb_substr($message, 0, 2000) : null,
                'details' => ($d = self::nettoyer($details)) ? $d : null,
                'ip' => request()?->ip(),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            try {
                logger()->warning('Journal des activités indisponible : '.$e->getMessage());
            } catch (Throwable) {
                // rien de plus à faire
            }
        }
    }

    /** @return array{0:?string,1:?string,2:?string} */
    private static function cible(mixed $cible): array
    {
        if ($cible === null) {
            return [null, null, null];
        }
        if (is_array($cible)) {
            return [
                isset($cible['type']) ? (string) $cible['type'] : null,
                isset($cible['id']) ? (string) $cible['id'] : null,
                isset($cible['libelle']) ? mb_substr((string) $cible['libelle'], 0, 255) : null,
            ];
        }
        if (is_object($cible) && method_exists($cible, 'getKey')) {
            $libelle = $cible->titre ?? $cible->title ?? $cible->nom_fichier ?? $cible->reference ?? $cible->email ?? null;

            return [class_basename($cible), (string) $cible->getKey(), $libelle !== null ? mb_substr((string) $libelle, 0, 255) : null];
        }

        return [null, null, mb_substr((string) $cible, 0, 255)];
    }

    private static function nettoyer(array $details): array
    {
        $out = [];
        foreach ($details as $k => $v) {
            if (in_array(mb_strtolower((string) $k), self::CLES_INTERDITES, true)) {
                continue;
            }
            $out[$k] = is_array($v) ? self::nettoyer($v) : (is_scalar($v) || $v === null ? $v : (string) json_encode($v));
        }

        return $out;
    }
}
