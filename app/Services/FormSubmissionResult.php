<?php

namespace App\Services;

class FormSubmissionResult
{
    public bool $persisted = false;
    public bool $teamNotified = false;
    public bool $clientConfirmed = false;

    /** Demande conservée pour le back-office (null si l'enregistrement a échoué ou n'était pas demandé). */
    public ?\App\Models\Demande $demande = null;

    /** La demande n'est pas perdue : elle est en base ou chez l'équipe. */
    public function received(): bool
    {
        return $this->persisted || $this->teamNotified;
    }
}
