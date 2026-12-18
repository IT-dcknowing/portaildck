<?php

namespace App\Console\Commands;

use App\Contracts\BoiteReception;
use App\Services\BoiteReceptionImap;
use App\Services\ReponsesEntrantes;
use App\Support\Journal;
use Illuminate\Console\Command;
use Throwable;

/**
 * Relève IMAP des réponses des prospects (planifiée toutes les 5 minutes).
 * Désactivée tant que l'hôte, l'identifiant ou le mot de passe IMAP manque. Lit les messages
 * arrivés depuis la relève précédente sans les marquer lus ; seuls ceux pris en charge par le
 * portail sont rangés (dossier « Traites ») : le reste de la boîte partagée n'est pas touché.
 */
class ReleverReponsesFormalisation extends Command
{
    protected $signature = 'creation:relever-reponses {--limite= : nombre maximal de messages traités}';

    protected $description = 'Relève les réponses des prospects dans la boîte de réception (IMAP) et les rattache aux dossiers';

    public function handle(ReponsesEntrantes $reponses): int
    {
        if (! BoiteReceptionImap::configuree()) {
            $this->info('Relève IMAP désactivée (à renseigner : '.implode(', ', BoiteReceptionImap::manquants()).').');

            return self::SUCCESS;
        }

        $limite = (int) ($this->option('limite') ?: config('creation.reception.imap.messages_par_releve', 30));
        $bilan = [ReponsesEntrantes::RATTACHE => 0, ReponsesEntrantes::NON_RATTACHE => 0, ReponsesEntrantes::DOUBLON => 0, ReponsesEntrantes::IGNORE => 0, 'erreurs' => 0];

        try {
            $boite = app(BoiteReception::class);
            foreach ($boite->nouveaux($limite) as [$email, $poignee]) {
                if (! $email) {
                    // Illisible : laissé dans la boîte pour l'équipe.
                    $bilan['erreurs']++;
                    Journal::technique('creation.releve', 'erreur', 'Message entrant illisible, laissé dans la boîte.');
                    $boite->avancer($poignee);

                    continue;
                }
                try {
                    $resultat = $reponses->traiter($email, 'imap');
                } catch (Throwable $e) {
                    // Erreur passagère (base indisponible…) : on réessaie à la relève suivante, puis on abandonne.
                    $bilan['erreurs']++;
                    $abandon = $boite->echec($poignee);
                    Journal::technique('creation.releve', 'erreur', 'Message entrant non traité'.($abandon ? ' après plusieurs essais, laissé dans la boîte' : ', nouvel essai à la prochaine relève').' : '.class_basename($e));
                    if (! $abandon) {
                        break;
                    }
                    $boite->avancer($poignee);

                    continue;
                }
                $bilan[$resultat['statut']]++;
                // Pris en charge par le portail (fiche du dossier ou « E-mails non rattachés ») : rangé.
                if (in_array($resultat['statut'], [ReponsesEntrantes::RATTACHE, ReponsesEntrantes::NON_RATTACHE, ReponsesEntrantes::DOUBLON], true)) {
                    $boite->ranger($poignee);
                }
                $boite->avancer($poignee);
            }
        } catch (Throwable $e) {
            Journal::technique('creation.releve', 'erreur', 'Relève IMAP impossible : '.class_basename($e).' : '.mb_substr($e->getMessage(), 0, 200));
            $this->error('Relève IMAP impossible : '.$e->getMessage());

            return self::FAILURE;
        }

        $resume = "{$bilan['rattache']} rattaché(s), {$bilan['non_rattache']} non rattaché(s), {$bilan['doublon']} doublon(s), {$bilan['ignore']} ignoré(s), {$bilan['erreurs']} erreur(s).";
        if (array_sum($bilan) - $bilan['ignore'] > 0) {
            Journal::technique('creation.releve', $bilan['erreurs'] ? 'erreur' : 'succes', $resume);
        }
        $this->info($resume);

        return self::SUCCESS;
    }
}
