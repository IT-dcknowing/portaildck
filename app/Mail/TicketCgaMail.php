<?php

namespace App\Mail;

use App\Models\Ticket;
use App\Services\AdhesionCga;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Ticket d'adhésion au CGA envoyé au demandeur, PDF joint :
 * à l'émission, puis en relance (J+3, J+7) tant qu'il n'est pas payé.
 */
class TicketCgaMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param string $motif emission · relance_1 · relance_2 */
    public function __construct(public Ticket $ticket, public string $motif = 'emission')
    {
    }

    public function envelope(): Envelope
    {
        $ref = $this->ticket->reference;
        $sujet = match ($this->motif) {
            'relance_1', 'relance_2' => "Rappel : votre ticket d'adhésion au CGA {$ref} est en attente de paiement",
            default => "Votre ticket d'adhésion au CGA {$ref} (DC-KNOWING)",
        };

        return new Envelope(
            subject: $sujet,
            replyTo: [new Address(config('dck.reply_to'), 'DC-KNOWING')],
        );
    }

    public function content(): Content
    {
        $service = app(AdhesionCga::class);

        return new Content(
            view: 'emails.cga-ticket',
            with: $service->donneesTicket($this->ticket, ' ') + [
                'motif' => $this->motif,
                'lien' => $this->ticket->lien(),
            ],
        );
    }

    public function attachments(): array
    {
        $ticket = $this->ticket;

        return [
            Attachment::fromData(fn () => app(AdhesionCga::class)->pdf($ticket), $ticket->reference . '.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
