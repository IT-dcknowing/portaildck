<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Journal;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Crée (ou réactive) un compte administrateur. Il n'existe aucune
 * inscription publique : c'est le seul moyen d'ouvrir un accès à /admin.
 *
 *   php artisan admin:creer prenom.nom@dc-knowing.com --nom="Prénom Nom"
 *   php artisan admin:creer prenom.nom@dc-knowing.com --retirer
 */
class CreerAdmin extends Command
{
    protected $signature = 'admin:creer {email} {--nom= : Nom affiché} {--retirer : Retire le droit administrateur}';

    protected $description = "Crée un compte administrateur du portail (ou retire l'accès)";

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Adresse e-mail invalide.');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if ($this->option('retirer')) {
            if (! $user) {
                $this->error('Aucun compte avec cette adresse.');

                return self::FAILURE;
            }
            $user->forceFill(['role' => 'user', 'remember_token' => null])->save();
            Journal::admin('administrateur.retrait', ['type' => 'User', 'id' => $user->id, 'libelle' => $email], 'succes', 'Accès retiré en ligne de commande.');
            $this->info("Accès administrateur retiré pour {$email}.");

            return self::SUCCESS;
        }

        $motDePasse = (string) $this->secret('Mot de passe (8 caractères minimum, 12 conseillés ; laisser vide pour en générer un)');
        $genere = false;
        if ($motDePasse === '') {
            $motDePasse = Str::password(16, symbols: false);
            $genere = true;
        }
        if (mb_strlen($motDePasse) < 8) {
            $this->error('Le mot de passe doit contenir au moins 8 caractères.');

            return self::FAILURE;
        }
        if (mb_strlen($motDePasse) < 12) {
            $this->warn('Mot de passe court : 12 caractères ou plus sont conseillés pour un accès administrateur.');
        }

        $nom = trim((string) ($this->option('nom') ?: ($user->name ?? Str::before($email, '@'))));
        $user ??= new User(['email' => $email]);
        $user->forceFill(['name' => $nom, 'password' => $motDePasse, 'role' => 'admin'])->save();

        Journal::admin('administrateur.creation', ['type' => 'User', 'id' => $user->id, 'libelle' => $email], 'succes', 'Compte créé ou mis à jour en ligne de commande.');

        $this->info("Compte administrateur prêt : {$email}");
        if ($genere) {
            $this->warn("Mot de passe généré (à transmettre de façon sûre, il ne sera plus affiché) : {$motDePasse}");
        }

        return self::SUCCESS;
    }
}
