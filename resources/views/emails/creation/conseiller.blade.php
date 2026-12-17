<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><title>{{ $dossier->reference }}</title></head>
<body style="margin:0;padding:24px;background:#F4F4F0;font-family:Montserrat,'Segoe UI',Arial,sans-serif;color:#000;">
  <div style="max-width:560px;margin:0 auto;background:#FFF;border:1px solid #E0E0E0;padding:24px;">
    <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#785C03;">Création d'entreprise · {{ $dossier->reference }}</div>
    <p style="font-size:15px;line-height:1.6;">{{ $texte }}</p>
    <p style="font-size:14px;line-height:1.6;color:#262626;">Client : {{ $dossier->client_nom }}@if($dossier->client_telephone) · {{ $dossier->client_telephone }}@endif<br>
      Forme : {{ $dossier->libelleForme() }} · Statut : {{ $dossier->libelleStatut() }}</p>
    <p><a href="{{ $lien }}" style="display:inline-block;background:#000;color:#FFF;font-weight:700;text-decoration:none;padding:10px 16px;">Ouvrir le dossier</a></p>
  </div>
</body></html>
