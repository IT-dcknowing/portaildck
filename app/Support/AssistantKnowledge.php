<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Connaissances textuelles injectées dans le prompt de l'assistant.
 *
 * Les offres et les pages viennent de fichiers de configuration ; les articles
 * sont lus depuis le centre de ressources afin que l'assistant ne cite que des
 * contenus réellement publiés. Aucun texte n'est inventé ici.
 */
final class AssistantKnowledge
{
    /** Mots trop courants pour départager deux articles. */
    private const MOTS_VIDES = [
        'a', 'au', 'aux', 'avec', 'ce', 'ces', 'cet', 'cette', 'dans', 'de', 'des',
        'du', 'elle', 'en', 'est', 'et', 'eux', 'il', 'ils', 'je', 'la', 'le', 'les',
        'leur', 'lui', 'ma', 'mais', 'me', 'meme', 'mes', 'moi', 'mon', 'ne', 'nos',
        'notre', 'nous', 'on', 'ou', 'par', 'pas', 'pour', 'qu', 'que', 'quel',
        'quelle', 'quelles', 'quels', 'qui', 'sa', 'se', 'ses', 'son', 'sur', 'ta',
        'te', 'tes', 'toi', 'ton', 'tu', 'un', 'une', 'vos', 'votre', 'vous', 'y',
        'plus', 'moins', 'tres', 'tout', 'tous', 'toute', 'toutes', 'etre', 'avoir',
        'faire', 'dire', 'donc', 'alors', 'comme', 'comment', 'pourquoi', 'quand',
        'combien', 'sans', 'sous', 'entre', 'aussi', 'bien', 'peut', 'peux', 'doit',
        'dois', 'svp', 'merci', 'bonjour', 'salut', 'bonsoir', 'aide', 'aider',
        'reduire', 'ameliorer', 'augmenter', 'diminuer', 'eviter', 'comprendre',
        'choisir', 'calculer', 'payer', 'declarer', 'gerer', 'optimiser',
        'structurer', 'accompagner', 'besoin', 'question', 'information', 'info',
        'details', 'detail', 'article', 'articles', 'entreprise', 'entreprises',
        'societe', 'societes', 'cabinet', 'service', 'services',
    ];

    /** Reformulations utiles pour retrouver l'article pertinent. */
    private const SYNONYMES = [
        'salaire' => ['paie'], 'salaires' => ['paie'], 'bulletin' => ['paie'],
        'cotisation' => ['cnps', 'its'], 'cotisations' => ['cnps', 'its'],
        'impot' => ['fiscalite', 'tva'], 'impots' => ['fiscalite', 'tva'],
        'taxe' => ['tee', 'tva'], 'taxes' => ['tee', 'tva'],
        'facture' => ['fne', 'facturation'], 'factures' => ['fne', 'facturation'],
        'creer' => ['creation', 'sarl'], 'creation' => ['creation', 'sarl'],
        'licenciement' => ['contrat', 'travail'], 'contrat' => ['contrat', 'travail'],
        'donnee' => ['protection', 'donnees'], 'donnees' => ['protection', 'donnees'],
        'bancaire' => ['financement', 'banque'], 'banque' => ['financement'],
        'comptable' => ['comptabilite'], 'fiscal' => ['fiscalite'],
        'fiscale' => ['fiscalite'], 'social' => ['cnps', 'paie'],
        'rh' => ['paie'],
    ];

    /**
     * Index compact de tous les articles publiés (titres + liens).
     */
    public static function articlesIndex(Collection $articles): string
    {
        if ($articles->isEmpty()) {
            return 'Aucun article publié pour le moment.';
        }

        return $articles
            ->groupBy('axe_nom')
            ->map(function (Collection $groupe, string $axe) {
                $lignes = $groupe->map(fn (array $a) => '- '.$a['titre'].' — '.$a['url']);

                return '**'.$axe.'**'."\n".$lignes->implode("\n");
            })
            ->implode("\n\n");
    }

    /**
     * Articles les plus proches de la question (2 à 3 maximum), avec leur
     * résumé, leurs points clés et leur lien.
     */
    public static function relevantArticles(
        Collection $articles,
        string $message,
        array $history = [],
        int $limit = 3
    ): string {
        $mots = self::motsCles($message);

        // Une question de suivi (« et pour la paie ? ») bénéficie du message précédent.
        $dernierUtilisateur = collect($history)
            ->reverse()
            ->first(fn ($m) => is_array($m) && ($m['role'] ?? null) === 'user');
        if ($dernierUtilisateur) {
            $mots = array_values(array_unique(array_merge(
                $mots,
                self::motsCles((string) ($dernierUtilisateur['content'] ?? ''))
            )));
        }

        if ($mots === []) {
            return 'Aucun article spécifique identifié pour cette question.';
        }

        $resultats = $articles
            ->map(function (array $a) use ($mots) {
                $titre = self::normaliser($a['titre']);
                $axe = self::normaliser($a['axe_nom'].' '.$a['categorie']);
                $resume = self::normaliser((string) $a['resume']);
                $points = self::normaliser(implode(' ', (array) $a['a_retenir']));
                $score = 0;
                $titreTrouve = false;
                $axeTrouve = false;
                $distincts = [];

                foreach ($mots as $mot) {
                    $trouve = false;
                    if (str_contains($titre, $mot)) {
                        $score += 6;
                        $titreTrouve = true;
                        $trouve = true;
                    }
                    if (str_contains($axe, $mot)) {
                        $score += 3;
                        $axeTrouve = true;
                        $trouve = true;
                    }
                    if (str_contains($resume, $mot)) {
                        $score += 3;
                        $trouve = true;
                    }
                    if (str_contains($points, $mot)) {
                        $score += 1;
                        $trouve = true;
                    }
                    if ($trouve) {
                        $distincts[$mot] = true;
                    }
                }

                return [
                    'article' => $a,
                    'score' => $score,
                    // Un simple mot générique dans le résumé ne suffit pas :
                    // il faut un mot du titre, du thème, ou deux mots distincts.
                    'pertinent' => $titreTrouve || $axeTrouve || count($distincts) >= 2,
                ];
            })
            ->filter(fn (array $r) => $r['score'] >= 4 && $r['pertinent'])
            ->sortByDesc('score')
            ->take($limit)
            ->values();

        if ($resultats->isEmpty()) {
            return 'Aucun article spécifique identifié pour cette question.';
        }

        return $resultats
            ->map(function (array $r, int $index) {
                $a = $r['article'];
                $points = collect((array) $a['a_retenir'])
                    ->take(4)
                    ->map(fn ($p) => '- '.$p)
                    ->implode("\n");

                return ($index + 1).'. **'.$a['titre'].'** ('.$a['axe_nom']
                    .', mis à jour le '.self::dateFr($a['mis_a_jour']).")\n"
                    .'   Lien : '.$a['url']."\n"
                    .'   Résumé : '.$a['resume']."\n"
                    .($points !== '' ? "   À retenir :\n".$points."\n" : '');
            })
            ->implode("\n");
    }

    /**
     * Mots significatifs de la question, enrichis de synonymes métier.
     *
     * @return list<string>
     */
    private static function motsCles(string $texte): array
    {
        $texte = self::normaliser($texte);
        $bruts = preg_split('/[^a-z0-9]+/', $texte, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $mots = [];
        foreach ($bruts as $mot) {
            if (mb_strlen($mot) < 3 || in_array($mot, self::MOTS_VIDES, true)) {
                continue;
            }
            $mots[] = $mot;
            foreach (self::SYNONYMES[$mot] ?? [] as $synonyme) {
                $mots[] = $synonyme;
            }
        }

        return array_values(array_unique($mots));
    }

    /** Minuscules sans accents, pour comparer les textes. */
    private static function normaliser(string $texte): string
    {
        return Str::ascii(mb_strtolower($texte));
    }

    private static function dateFr(?string $date): string
    {
        if (! $date) {
            return 'date inconnue';
        }

        try {
            return Carbon::parse($date)->format('d/m/Y');
        } catch (\Throwable) {
            return $date;
        }
    }
}
