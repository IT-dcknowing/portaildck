<?php

namespace App\Console\Commands;

use App\Support\Seo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Signale des URL ajoutées / modifiées / supprimées aux moteurs IndexNow (Bing, Yandex…).
 * Sans argument : toutes les URL des sitemaps. N'accélère que le signalement,
 * ne garantit ni indexation ni classement (Google n'utilise pas IndexNow).
 */
class SeoIndexNow extends Command
{
    protected $signature = 'seo:indexnow {url?* : URL absolues ou chemins à notifier (défaut : tout le sitemap)}';

    protected $description = 'Notifie IndexNow des URL du portail (clé INDEXNOW_KEY)';

    public function handle(): int
    {
        $key = (string) config('seo.indexnow.key');
        if ($key === '') {
            $this->error('INDEXNOW_KEY est vide : configurez la clé dans .env avant de notifier IndexNow.');

            return self::FAILURE;
        }

        $base = Seo::base();
        $urls = collect($this->argument('url'))
            ->map(fn ($u) => Seo::url($u))
            ->whenEmpty(fn () => Seo::toutesLesUrl())
            ->unique()->values();

        // IndexNow refuse les URL d'un autre hôte que celui déclaré.
        $horsHote = $urls->reject(fn ($u) => str_starts_with($u, $base . '/'));
        if ($horsHote->isNotEmpty()) {
            $this->error('URL hors de ' . $base . ' : ' . $horsHote->implode(', '));

            return self::FAILURE;
        }

        $response = Http::timeout(15)->acceptJson()->post(config('seo.indexnow.endpoint', 'https://api.indexnow.org/indexnow'), [
            'host'        => parse_url($base, PHP_URL_HOST),
            'key'         => $key,
            'keyLocation' => $base . '/' . $key . '.txt',
            'urlList'     => $urls->all(),
        ]);

        if ($response->successful()) {
            $this->info($urls->count() . ' URL notifiée(s) à IndexNow (HTTP ' . $response->status() . ').');

            return self::SUCCESS;
        }

        $this->error('IndexNow a répondu HTTP ' . $response->status() . ' : ' . mb_substr($response->body(), 0, 300));

        return self::FAILURE;
    }
}
