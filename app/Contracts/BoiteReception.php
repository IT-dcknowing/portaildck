<?php

namespace App\Contracts;

use App\Support\EmailEntrant;

/**
 * Boîte de réception relevée par la commande creation:relever-reponses.
 * Implémentation réelle : App\Services\BoiteReceptionImap (webklex/php-imap) ;
 * les tests injectent une boîte simulée.
 */
interface BoiteReception
{
    /**
     * Messages non lus, du plus ancien au plus récent.
     *
     * @return iterable<int, array{0: EmailEntrant|null, 1: mixed}> e-mail (null s'il est illisible) et poignée du message
     */
    public function nonLus(int $limite): iterable;

    /** Message traité : marqué lu et rangé dans le dossier des messages traités. */
    public function archiver(mixed $poignee): void;

    /** Message en erreur : marqué lu et laissé dans la boîte pour un traitement à la main. */
    public function marquerLu(mixed $poignee): void;
}
