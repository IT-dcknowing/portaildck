<?php

namespace App\Console\Commands;

use App\Services\EnregistreurDemandes;
use App\Support\Journal;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Reprend dans le module « Demandes » les soumissions déjà enregistrées dans
 * les anciennes tables des formulaires. Toutes les colonnes sont conservées,
 * la date d'origine est gardée, la source est marquée « import ».
 * Sans doublon : une ligne déjà reprise (même table, même identifiant) est ignorée.
 *
 *   php artisan demandes:importer-anciennes
 *   php artisan demandes:importer-anciennes --simulation
 */
class ImporterAnciennesDemandes extends Command
{
    protected $signature = 'demandes:importer-anciennes {--simulation : Compte les lignes à reprendre sans rien écrire}';

    protected $description = 'Importe dans le module Demandes les soumissions des anciennes tables de formulaires (sans doublon)';

    /** table => [type de demande, colonne de date prioritaire] */
    private const SOURCES = [
        'client_cga' => ['cga', 'created_at'],
        'adhesion_requests' => ['cga', 'soumis_at'],
        'entreprises' => ['creation', 'created_at'],
        'companies' => ['creation', 'created_at'],
        'modifications_entreprise' => ['modification', 'created_at'],
        'radiations' => ['radiation', 'created_at'],
        'inscriptions_evenements' => ['evenement', 'created_at'],
    ];

    public function handle(EnregistreurDemandes $enregistreur): int
    {
        $simulation = (bool) $this->option('simulation');
        $bilan = [];
        $total = 0;

        foreach (self::SOURCES as $table => [$type, $colDate]) {
            if (! Schema::hasTable($table)) {
                $this->line("· {$table} : table absente, ignorée.");

                continue;
            }
            $colonnes = Schema::getColumnListing($table);
            // Ancienne table « companies » créée vide par une migration doublon : rien à reprendre.
            if (count(array_diff($colonnes, ['id', 'created_at', 'updated_at'])) === 0) {
                $this->line("· {$table} : aucune colonne de formulaire, ignorée.");

                continue;
            }

            $requete = DB::table($table)->orderBy('id');
            if ($table === 'adhesion_requests') {
                // Seuls les dossiers validés (ticket émis) sont des demandes ; les brouillons restent dans l'adhésion.
                $requete->whereNotNull('soumis_at');
            }

            $importees = 0;
            $deja = 0;
            $erreurs = 0;
            $requete->chunk(200, function ($lignes) use ($table, $type, $colDate, $enregistreur, $simulation, &$importees, &$deja, &$erreurs) {
                foreach ($lignes as $ligne) {
                    $ligne = (array) $ligne;
                    try {
                        if ($simulation) {
                            \App\Models\Demande::where('origine_table', $table)->where('origine_id', (string) $ligne['id'])->exists() ? $deja++ : $importees++;

                            continue;
                        }
                        $ligne = $this->completer($table, $ligne);
                        $date = $this->date($ligne[$colDate] ?? null) ?? $this->date($ligne['created_at'] ?? null);
                        $enregistreur->importer($type, $table, $ligne, $date) ? $importees++ : $deja++;
                    } catch (Throwable $e) {
                        $erreurs++;
                        $this->error("  {$table} #{$ligne['id']} : ".EnregistreurDemandes::messageSansDonnees($e));
                    }
                }
            });

            $bilan[$table] = ['importees' => $importees, 'deja_presentes' => $deja, 'erreurs' => $erreurs];
            $total += $importees;
            $this->info(sprintf('· %s : %d %s, %d déjà présente(s), %d erreur(s).', $table, $importees, $simulation ? 'à importer' : 'importée(s)', $deja, $erreurs));
        }

        if (! $simulation) {
            Journal::admin('demandes.import', null, collect($bilan)->sum('erreurs') ? 'erreur' : 'succes',
                "{$total} demande(s) reprise(s) depuis les anciennes tables.", ['tables' => $bilan]);
        }
        $this->info($simulation ? "Simulation : {$total} demande(s) à importer." : "Terminé : {$total} demande(s) importée(s).");

        return self::SUCCESS;
    }

    /** Ajoute aux colonnes d'origine les lignes liées (suivi, pièces, ticket). */
    private function completer(string $table, array $ligne): array
    {
        if ($table === 'entreprises' && Schema::hasTable('demande_entreprises')) {
            $suivi = DB::table('demande_entreprises')->where('entreprise_id', $ligne['id'])->orderBy('id')->get()->map(fn ($r) => (array) $r)->all();
            if ($suivi) {
                $ligne['demandes_entreprises'] = $suivi;
            }
        }
        if ($table === 'adhesion_requests') {
            unset($ligne['ip']);
            if (Schema::hasTable('documents')) {
                $ligne['pieces'] = DB::table('documents')->where('adhesion_request_id', $ligne['id'])->orderBy('id')->get()
                    ->mapWithKeys(fn ($d) => [$d->type => [
                        '_fichier' => true, 'nom' => $d->nom_original, 'taille' => $d->taille, 'type' => $d->mime,
                        'stockage' => $d->disk.':'.$d->chemin,
                    ]])->all();
            }
            if (Schema::hasTable('tickets')) {
                $ligne['tickets'] = DB::table('tickets')->where('adhesion_request_id', $ligne['id'])->orderBy('id')->get()
                    ->map(fn ($t) => collect((array) $t)->only(['reference', 'statut', 'total', 'emis_at', 'expire_at', 'paye_at'])->all())->all();
            }
            foreach (['montants', 'arrangement'] as $json) {
                if (is_string($ligne[$json] ?? null)) {
                    $ligne[$json] = json_decode($ligne[$json], true) ?? $ligne[$json];
                }
            }
        }

        return $ligne;
    }

    private function date(mixed $valeur): ?Carbon
    {
        if (! $valeur) {
            return null;
        }
        try {
            return Carbon::parse((string) $valeur);
        } catch (Throwable) {
            return null;
        }
    }
}
