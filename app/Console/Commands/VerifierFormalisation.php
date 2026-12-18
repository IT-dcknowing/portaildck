<?php

namespace App\Console\Commands;

use App\Contracts\BoiteReception;
use App\Mail\AlerteCabinetMail;
use App\Mail\DossierCreationMail;
use App\Models\DossierCreation;
use App\Services\BoiteReceptionImap;
use App\Services\CreationDossiers;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Diagnostic de mise en service du suivi des demandes de formalisation :
 * réglages, tables, connexion IMAP et (avec --email) envoi SMTP réel.
 * docs/creation/MISE-EN-SERVICE-FORMALISATION.md
 */
class VerifierFormalisation extends Command
{
    protected $signature = 'formalisation:verifier
        {--email= : adresse qui recevra un e-mail de test et un exemple d\'e-mail de confirmation}';

    protected $description = 'Vérifie la configuration du suivi des demandes de formalisation (SMTP, IMAP, tables, cron)';

    private int $bloquants = 0;

    public function handle(): int
    {
        $this->line('<options=bold>Suivi des demandes de formalisation : diagnostic</>');
        $this->newLine();

        $this->section('Réglages');
        $this->table(['Réglage', 'Valeur'], [
            ['Suivi actif', config('creation.prestations.formalisation.actif') ? 'oui' : 'non (DCK_FORMALISATION_SUIVI=false)'],
            ['Délai avant la confirmation', (int) config('creation.confirmation.delai_minutes', 5).' minutes'],
            ['Adresse de réponse (Reply-To)', CreationDossiers::adresseReception()],
            ['Expéditeur (MAIL_FROM_ADDRESS)', (string) config('mail.from.address')],
            ['Notifications du cabinet', implode(', ', (array) config('dck.notify_recipients', [])) ?: '(aucune)'],
            ['Conseiller par défaut', (string) config('creation.conseiller_defaut') ?: '(aucun : équipe prévenue)'],
            ['Boîte partagée', config('creation.reception.boite_partagee', true) ? 'oui (courrier ordinaire laissé à l\'équipe)' : 'non (boîte dédiée)'],
            ['Webhook /webhooks/email-entrant', config('creation.reception.webhook_secret') ? 'actif' : 'désactivé (DCK_INBOUND_WEBHOOK_SECRET vide)'],
        ]);

        $this->section('Base de données');
        $tables = ['dossiers_creation', 'dossier_messages', 'emails_non_rattaches', 'dossier_evenements', 'releves_imap'];
        $absentes = array_filter($tables, fn ($t) => ! $this->tableExiste($t));
        $absentes ? $this->ko('Tables absentes : '.implode(', ', $absentes).'. Lancez : php artisan migrate --force')
            : $this->ok('Tables présentes.');

        $this->section('Envoi (SMTP)');
        $mailer = (string) config('mail.default');
        if (in_array($mailer, ['log', 'array'], true)) {
            $this->ko("MAIL_MAILER={$mailer} : aucun e-mail réel ne part. Renseignez MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD.");
        } else {
            $hote = config("mail.mailers.{$mailer}.host");
            $this->ok("Transport « {$mailer} »".($hote ? " ({$hote}:".config("mail.mailers.{$mailer}.port").')' : '').'.');
        }
        if (! str_ends_with(strtolower((string) config('mail.from.address')), '@dc-knowing.com')) {
            $this->attention('MAIL_FROM_ADDRESS devrait être une adresse @dc-knowing.com (délivrabilité, identifiants des e-mails).');
        }
        if ($email = $this->option('email')) {
            $this->envoyerTests((string) $email);
        } else {
            $this->line('  Pour tester l\'envoi : php artisan formalisation:verifier --email=vous@exemple.com');
        }

        $this->section('Réception des réponses (IMAP)');
        $cfg = (array) config('creation.reception.imap', []);
        $this->line(sprintf('  Boîte : %s sur %s:%s (%s), dossier %s, rangement : %s',
            $cfg['username'] ?: '(vide)', $cfg['host'] ?: '(vide)', $cfg['port'] ?? 993, $cfg['encryption'] ?: 'sans chiffrement',
            $cfg['folder'] ?? 'INBOX', ($cfg['folder_traites'] ?? '') ?: 'aucun'));
        if (strcasecmp((string) $cfg['username'], CreationDossiers::adresseReception()) !== 0) {
            $this->attention('La boîte relevée ('.$cfg['username'].') n\'est pas l\'adresse de réponse ('.CreationDossiers::adresseReception().') : les réponses n\'y arriveront pas.');
        }
        if ($manquants = BoiteReceptionImap::manquants()) {
            // Option : sans relève, les réponses arrivent simplement dans la boîte de réception (et sa redirection).
            $this->attention('Relève automatique désactivée (option) : les réponses arrivent directement dans '.CreationDossiers::adresseReception().'. Pour l\'activer, renseigner dans .env : '.implode(', ', $manquants).'.');
        } else {
            try {
                $boite = app(BoiteReception::class);
                $infos = $boite instanceof BoiteReceptionImap ? $boite->tester() : [];
                $this->ok('Connexion IMAP réussie'.(isset($infos['messages']) ? ' : '.$infos['messages'].' message(s) dans '.($cfg['folder'] ?? 'INBOX') : '').'.');
                if (($infos['dossier_traites'] ?? null) === false) {
                    $this->line('  Le dossier « '.$cfg['folder_traites'].' » sera créé au premier message pris en charge.');
                }
                $this->line('  Dernière relève : '.(! empty($infos['derniere_releve']) ? \Illuminate\Support\Carbon::parse($infos['derniere_releve'])->timezone('Africa/Abidjan')->format('d/m/Y H:i') : 'jamais (la première relève part de maintenant, sans reprendre l\'historique)'));
            } catch (Throwable $e) {
                $this->ko('Connexion IMAP impossible : '.$e->getMessage().'. Vérifiez DCK_INBOUND_IMAP_HOST, le port, le chiffrement et le mot de passe.');
            }
        }

        $this->section('Tâche cron');
        $this->line('  Indispensable : * * * * * cd '.base_path().' && php artisan schedule:run >> /dev/null 2>&1');
        $this->line('  Contrôle : php artisan schedule:list doit montrer creation:envoyer-confirmations, creation:relever-reponses et creation:alerter-sans-reponse.');
        if ($this->tableExiste('dossiers_creation')) {
            $enRetard = DossierCreation::whereNull('confirmation_envoyee_le')->where('confirmation_prevue_le', '<', now()->subMinutes(15))
                ->where('confirmation_tentatives', 0)->whereNotIn('statut', config('creation.statuts_termines', []))->count();
            $enRetard ? $this->ko("{$enRetard} confirmation(s) en retard de plus de 15 minutes : la tâche cron ne tourne probablement pas.")
                : $this->ok('Aucune confirmation en retard.');
        }

        $this->newLine();
        if ($this->bloquants) {
            $this->error("{$this->bloquants} point(s) à corriger (voir docs/creation/MISE-EN-SERVICE-FORMALISATION.md).");

            return self::FAILURE;
        }
        $this->info('Tout est prêt.');

        return self::SUCCESS;
    }

    private function envoyerTests(string $email): void
    {
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->ko("Adresse invalide : {$email}");

            return;
        }
        try {
            Mail::to($email)->send(new AlerteCabinetMail('Test d\'envoi : suivi des demandes de formalisation',
                'Cet e-mail confirme que le portail peut envoyer des messages. Aucune action n\'est nécessaire.'));
            // Exemple de confirmation (dossier fictif, non enregistré) pour juger du rendu.
            $exemple = new DossierCreation([
                'reference' => 'CRE-0000-00000', 'forme' => 'sarl', 'client_nom' => 'Prospect Exemple', 'client_email' => $email,
                'denomination' => 'EXEMPLE SARL', 'formulaire' => ['capital' => 1000000, 'nombre_associes' => 2, 'siege_social' => 'Cocody', 'ville' => 'Abidjan', 'objet_social' => 'Commerce général'],
            ]);
            Mail::to($email)->send(new DossierCreationMail($exemple));
            $this->ok("2 e-mails envoyés à {$email} : un test et un exemple d'e-mail de confirmation (dossier fictif CRE-0000-00000).");
        } catch (Throwable $e) {
            $this->ko('Envoi impossible : '.$e->getMessage().'. Vérifiez MAIL_HOST, MAIL_PORT, MAIL_SCHEME, MAIL_USERNAME et MAIL_PASSWORD.');
        }
    }

    private function tableExiste(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (Throwable) {
            return false;
        }
    }

    private function section(string $titre): void
    {
        $this->newLine();
        $this->line("<options=bold>{$titre}</>");
    }

    private function ok(string $texte): void
    {
        $this->line("  <fg=green>OK</>  {$texte}");
    }

    private function attention(string $texte): void
    {
        $this->line("  <fg=yellow>!</>   {$texte}");
    }

    private function ko(string $texte): void
    {
        $this->bloquants++;
        $this->line("  <fg=red>KO</>  {$texte}");
    }
}
