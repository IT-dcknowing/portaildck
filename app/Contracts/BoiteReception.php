<?php

namespace App\Contracts;

use App\Support\EmailEntrant;

/**
 * Boîte de réception relevée par la commande creation:relever-reponses.
 * Implémentation réelle : App\Services\BoiteReceptionImap (webklex/php-imap) ;
 * les tests injectent une boîte simulée.
 *
 * La boîte peut être partagée avec l'équipe (infos@) : seuls les messages arrivés
 * depuis la relève précédente sont lus, sans les marquer comme lus ; seuls ceux
 * que le portail a pris en charge sont rangés.
 */
interface BoiteReception
{
    /**
     * Messages arrivés depuis la dernière relève, du plus ancien au plus récent.
     *
     * @return iterable<int, array{0: EmailEntrant|null, 1: mixed}> e-mail (null s'il est illisible) et poignée du message
     */
    public function nouveaux(int $limite): iterable;

    /** Message pris en charge par le portail : marqué lu et rangé dans le dossier des messages traités. */
    public function ranger(mixed $poignee): void;

    /** Message examiné (pris en charge ou non) : la relève suivante reprendra après lui. */
    public function avancer(mixed $poignee): void;

    /** Le traitement du message a échoué : true s'il faut l'abandonner (trop d'échecs) plutôt que réessayer. */
    public function echec(mixed $poignee): bool;
}
