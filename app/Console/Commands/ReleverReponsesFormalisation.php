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
 * Désactivée tant que DCK_INBOUND_IMAP_HOST est vide. Ne lit que les messages
 * non lus ; chaque message traité est marqué lu et rangé (dossier « Traites »).
 */
class ReleverReponsesFormalisation extends Command
{
    protected $signature = 'creation:relever-reponses {--limite= : nombre maximal de messages traités}';

    protected $description = 'Relève les réponses des prospects dans la boîte de réception (IMAP) et les rattache aux dossiers';

    public function handle(ReponsesEntrantes $reponses): int
    {
        if (! BoiteReceptionImap::configuree()) {
            $this->info('Relève IMAP désactivée (DCK_INBOUND_IMAP_HOST vide).');

            return self::SUCCESS;
        }

        $limite = (int) ($this->option('limite') ?: config('creation.reception.imap.messages_par_releve', 30));
        $bilan = [ReponsesEntrantes::RATTACHE => 0, ReponsesEntrantes::NON_RATTACHE => 0, ReponsesEntrantes::DOUBLON => 0, ReponsesEntrantes::IGNORE => 0, 'erreurs' => 0];

        try {
            $boite = app(BoiteReception::class);
            foreach ($boite->nonLus($limite) as [$email, $poignee]) {
                try {
                    if (! $email) {
                        throw new \RuntimeException('message illisible');
                    }
                    $resultat = $reponses->traiter($email, 'imap');
                    $bilan[$resultat['statut']]++;
                    $boite->archiver($poignee);
                } catch (Throwable $e) {
                    // Laissé lu dans la boîte : à traiter à la main, sans boucle d'erreurs.
                    $bilan['erreurs']++;
                    Journal::technique('creation.releve', 'erreur', "Message entrant non traité (laissé dans la boîte) : ".class_basename($e));
                    try {
                        $boite->marquerLu($poignee);
                    } catch (Throwable) {
                    }
                }
            }
        } catch (Throwable $e) {
            Journal::technique('creation.releve', 'erreur', 'Relève IMAP impossible : '.class_basename($e).' : '.mb_substr($e->getMessage(), 0, 200));
            $this->error('Relève IMAP impossible : '.$e->getMessage());

            return self::FAILURE;
        }

        $resume = "{$bilan['rattache']} rattaché(s), {$bilan['non_rattache']} non rattaché(s), {$bilan['doublon']} doublon(s), {$bilan['ignore']} ignoré(s), {$bilan['erreurs']} erreur(s).";
        if (array_sum($bilan) > 0) {
            Journal::technique('creation.releve', $bilan['erreurs'] ? 'erreur' : 'succes', $resume);
        }
        $this->info($resume);

        return self::SUCCESS;
    }
}
