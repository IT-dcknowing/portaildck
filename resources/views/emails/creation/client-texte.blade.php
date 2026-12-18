{{-- Version texte de App\Mail\DossierCreationMail (même contenu que emails/creation/client). --}}
@php($lettres = range('A', 'Z'))
Bonjour {!! $dossier->client_nom !!},

@if($confirmation)
Nous vous remercions d'avoir sollicité DC-KNOWING pour vous accompagner dans votre projet de création d'entreprise.

Nous vous confirmons la bonne réception de votre demande d'assistance à la formalisation. Votre dossier porte la référence {!! $dossier->reference !!}.

Afin de mieux comprendre votre projet et de préparer une proposition adaptée à vos besoins, nous vous invitons à prendre connaissance des informations et des pièces à fournir ci-dessous.
@else
Pour avancer sur votre dossier {!! $dossier->reference !!}, nous avons besoin des éléments suivants.
@if($messageCabinet)

{!! $messageCabinet !!}
@endif
@endif
@if($recapitulatif)

CE QUE VOUS NOUS AVEZ DÉJÀ INDIQUÉ
@foreach($recapitulatif as $libelle => $valeur)
- {!! $libelle !!} : {!! $valeur !!}
@endforeach
@endif
@if($pieces)

DOCUMENTS À FOURNIR @if($dossier->forme !== 'autre')({!! $dossier->libelleForme() !!})@endif

@foreach($pieces as $piece)
- {!! $piece['libelle'] !!}@if(!empty($piece['si'])) ({!! $piece['si'] !!})@endif

@endforeach
Les actes (statuts, déclarations, formulaires officiels) sont préparés par le cabinet : vous n'avez pas à les fournir.
Dans votre réponse, indiquez pour chaque document : « joint », « plus tard » ou « je ne l'ai pas ».
@endif
@if($piecesDemandees)

ÉLÉMENTS MANQUANTS
@foreach($piecesDemandees as $libelle)
- {!! $libelle !!}
@endforeach
@endif
@if($questions)

INFORMATIONS COMPLÉMENTAIRES
@foreach($questions as $i => $groupe)
{!! $lettres[$i] !!}. {!! $groupe['titre'] !!}
@foreach($groupe['questions'] as $q)
- {!! $q !!}
@endforeach
@endforeach
@endif
@if($confirmation && ($pieces || $questions))

MODÈLE DE RÉPONSE À COMPLÉTER (copiez-le dans votre réponse)
@if($pieces)
Documents
@foreach($pieces as $piece)
- {!! $piece['libelle'] !!} : joint / plus tard / je ne l'ai pas
@endforeach
@endif
@foreach($questions as $i => $groupe)
{!! $lettres[$i] !!}. {!! $groupe['titre'] !!}
@foreach($groupe['questions'] as $q)
- {!! $q !!}
  Réponse :
@endforeach
@endforeach

Merci de nous répondre même si vous n'avez pas encore tous les documents : nous avançons avec ce que vous avez.
@endif

COMMENT NOUS RÉPONDRE
Répondez directement à cet e-mail (il arrivera à {!! $adresseReception !!}), en gardant la référence {!! $dossier->reference !!} dans l'objet, et joignez vos documents ({!! $tailleMaxMo !!} Mo maximum par fichier). Vous pouvez répondre en plusieurs fois.

DC-KNOWING · {!! config('dck.contact_phone') !!} · {!! config('dck.contact_email') !!}
