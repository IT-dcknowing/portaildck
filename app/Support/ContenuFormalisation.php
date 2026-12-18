<?php

namespace App\Support;

use App\Models\DossierCreation;
use App\Services\CreationDossiers;

/**
 * Contenu de l'e-mail de confirmation d'une demande de formalisation
 * (cahier §2 à §4) : ce que le formulaire nous a déjà appris, documents à
 * fournir selon la forme et questions complémentaires. On ne pose QUE les
 * questions dont la réponse n'est pas déjà dans le formulaire. Aucun prix.
 */
class ContenuFormalisation
{
    public function __construct(private DossierCreation $dossier) {}

    public static function pour(DossierCreation $dossier): self
    {
        return new self($dossier);
    }

    private function valeur(string ...$cles): ?string
    {
        foreach ($cles as $cle) {
            $v = $this->dossier->formulaire[$cle] ?? null;
            if (is_scalar($v) && trim((string) $v) !== '') {
                return trim((string) $v);
            }
        }

        return null;
    }

    public function estEI(): bool
    {
        return $this->dossier->forme === 'ei';
    }

    public function estUnipersonnelle(): bool
    {
        return in_array($this->dossier->forme, config('creation.formes_unipersonnelles', []), true);
    }

    public function nombreAssocies(): ?int
    {
        if ($this->estUnipersonnelle()) {
            return 1;
        }
        $n = $this->valeur('nombre_associes');

        return $n !== null && ctype_digit($n) && (int) $n > 0 ? (int) $n : null;
    }

    public function capital(): ?int
    {
        $c = $this->valeur('capital');

        return $c !== null && is_numeric($c) && (float) $c > 0 ? (int) round((float) $c) : null;
    }

    public function denomination(): ?string
    {
        return $this->dossier->denomination ?: $this->valeur('denomination', 'entreprise');
    }

    public function siege(): ?string
    {
        $siege = $this->valeur('siege_social');
        $ville = $this->valeur('ville');

        return $siege ? trim($siege.($ville && stripos($siege, $ville) === false ? ', '.$ville : '')) : null;
    }

    /** Ce que nous savons déjà : [libellé => valeur]. Le montant indicatif d'un devis n'y figure jamais. */
    public function recapitulatif(): array
    {
        $ei = $this->estEI();
        $lignes = [
            'Forme juridique' => $this->dossier->forme === 'autre' ? 'À définir avec vous' : $this->dossier->libelleForme(),
            ($ei ? 'Nom commercial' : 'Dénomination sociale') => $this->denomination(),
            'Capital social' => ! $ei && $this->capital() ? number_format($this->capital(), 0, ',', ' ').' FCFA' : null,
            "Nombre d'associés" => ! $ei && ($n = $this->nombreAssocies()) ? (string) $n : null,
            'Activité' => ($o = $this->valeur('objet_social', 'objet')) ? mb_strimwidth($o, 0, 300, '…') : null,
            ($ei ? 'Adresse du local' : 'Siège social') => $this->siege() ?? ($this->valeur('ville') ? 'Ville : '.$this->valeur('ville') : null),
            'Durée' => ! $ei && ($d = $this->valeur('duree')) ? $d.' ans' : null,
            'Représentant légal' => $this->valeur('nom', 'client'),
            'Démarrage souhaité' => $this->valeur('dateDemarrage'),
        ];

        return array_filter($lignes, fn ($v) => $v !== null && $v !== '');
    }

    /** Documents à fournir par le prospect pour sa forme (les actes préparés par le cabinet sont exclus). */
    public function pieces(): array
    {
        return CreationDossiers::piecesPour($this->dossier->forme, 'client');
    }

    /**
     * Questions complémentaires, groupées (A. Configuration, B. Finances, C. Divers) ;
     * un groupe sans question restante n'est pas affiché.
     *
     * @return array<int, array{titre:string, questions:string[]}>
     */
    public function questions(): array
    {
        $ei = $this->estEI();
        $uni = $this->estUnipersonnelle();
        $n = $this->nombreAssocies();
        $titres = in_array($this->dossier->forme, ['sas', 'sasu', 'sa'], true) ? 'actions' : 'parts sociales';

        $configuration = [];
        if (! $uni && $n === null) {
            $configuration[] = 'Votre société sera-t-elle unipersonnelle (un seul associé) ou pluripersonnelle (plusieurs associés) ?';
            $configuration[] = "Combien d'associés compte-t-elle ?";
        }
        if (! $uni && $n !== 1) {
            $configuration[] = "Comment envisagez-vous de répartir les {$titres} entre les associés (nom de chaque associé et pourcentage) ?";
        }

        $finances = [];
        if (! $ei && $this->capital() === null) {
            $finances[] = 'Quel capital social envisagez-vous ?';
        }
        $finances[] = "Quel chiffre d'affaires annuel prévoyez-vous ?";
        $finances[] = "À combien estimez-vous votre chiffre d'affaires mensuel ?";

        $divers = [];
        if ($this->denomination() === null) {
            $divers[] = $ei ? 'Quel nom commercial envisagez-vous ?' : 'Quelle dénomination sociale envisagez-vous (avec, si possible, une ou deux variantes) ?';
        }
        if ($this->valeur('siege_social') === null) {
            $divers[] = $ei ? "Quelle est l'adresse de votre local ?" : "Quelle sera l'adresse du siège social ?";
        }
        $divers[] = 'Avez-vous d\'autres précisions à nous apporter sur votre projet ?';

        $groupes = array_filter([
            ['titre' => 'Configuration de la société', 'questions' => $configuration],
            ['titre' => 'Informations financières', 'questions' => $finances],
            ['titre' => 'Informations diverses', 'questions' => $divers],
        ], fn ($g) => $g['questions'] !== []);

        return array_values($groupes);
    }
}
