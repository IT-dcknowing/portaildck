<?php

namespace App\Console\Commands;

use App\Mail\TicketCgaMail;
use App\Models\AuditLog;
use App\Models\Ticket;
use App\Services\AdhesionCga;
use App\Support\Tarifs;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Tickets d'adhésion CGA non payés (§3.1) : relances à J+3 et J+7
 * (paramètres cga.relance_1_jours et cga.relance_2_jours), puis statut
 * « Abandonné » une fois la date limite passée (réactivable par le centre).
 * Planifiée chaque jour dans routes/console.php.
 */
class RelancerTicketsCga extends Command
{
    protected $signature = 'cga:relancer-tickets';

    protected $description = "Relance les tickets d'adhésion CGA non payés (J+3, J+7) et abandonne les tickets échus";

    public function handle(): int
    {
        $j1 = (int) Tarifs::get('cga.relance_1_jours');
        $j2 = (int) Tarifs::get('cga.relance_2_jours');
        $relances = $abandons = 0;

        Ticket::with('adhesion')->where('statut', 'emis')->orderBy('id')->each(function (Ticket $ticket) use ($j1, $j2, &$relances, &$abandons) {
            if (now()->greaterThan($ticket->expire_at)) {
                $ticket->forceFill(['statut' => 'abandonne', 'abandonne_at' => now()])->save();
                if ($ticket->adhesion && $ticket->adhesion->statut === 'ticket_emis') {
                    $ticket->adhesion->forceFill(['statut' => 'abandonne'])->save();
                    AuditLog::noter($ticket->adhesion, 'abandon_ticket_expire', 'systeme', ['reference' => $ticket->reference]);
                }
                AuditLog::noter($ticket, 'abandon_ticket_expire', 'systeme');
                $abandons++;

                return;
            }

            $jours = AdhesionCga::joursDepuis($ticket->emis_at);
            $motif = match (true) {
                $jours >= $j2 && ! $ticket->relance_2_at => 'relance_2',
                $jours >= $j1 && $jours < $j2 && ! $ticket->relance_1_at => 'relance_1',
                default => null,
            };
            if (! $motif || ! $ticket->adhesion?->email) {
                return;
            }

            try {
                Mail::to($ticket->adhesion->email, $ticket->adhesion->signataire_nom)->send(new TicketCgaMail($ticket, $motif));
                $champ = $motif === 'relance_1' ? 'relance_1_at' : 'relance_2_at';
                $ticket->forceFill([$champ => now()])->save();
                AuditLog::noter($ticket, $motif, 'systeme', ['jours' => $jours]);
                $relances++;
            } catch (Throwable $e) {
                Log::error("[Adhésion CGA] Relance {$ticket->reference} impossible : " . $e->getMessage());
            }
        });

        $this->info("Relances envoyées : {$relances} · tickets abandonnés : {$abandons}");

        return self::SUCCESS;
    }
}
