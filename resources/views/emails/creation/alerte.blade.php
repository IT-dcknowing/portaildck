{{-- Notification interne du suivi des demandes de formalisation (App\Mail\AlerteCabinetMail). --}}
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><title>{{ $sujet }}</title></head>
<body style="margin:0;padding:24px;background:#F4F4F0;font-family:Montserrat,'Segoe UI',Arial,sans-serif;color:#000;">
  <div style="max-width:560px;margin:0 auto;background:#FFF;border:1px solid #E0E0E0;padding:24px;">
    <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#785C03;">Formalisation · suivi par e-mail</div>
    <p style="font-size:15px;line-height:1.6;">{{ $texte }}</p>
    @if($lignes)
      <table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.6;color:#262626;">
        @foreach($lignes as $libelle => $valeur)
          <tr><td style="padding:2px 12px 2px 0;color:#525252;vertical-align:top;">{{ $libelle }}</td><td style="padding:2px 0;vertical-align:top;">{{ $valeur }}</td></tr>
        @endforeach
      </table>
    @endif
    @if($extrait)
      <div style="margin:12px 0 0;padding:10px 12px;border-left:3px solid #FFD700;background:#FAFAF7;font-size:14px;line-height:1.6;color:#262626;">{!! nl2br(e($extrait)) !!}</div>
    @endif
    @if($lien)
      <p style="margin:18px 0 0;"><a href="{{ $lien }}" style="display:inline-block;background:#000;color:#FFF;font-weight:700;text-decoration:none;padding:10px 16px;">{{ $bouton }}</a></p>
    @endif
  </div>
</body></html>
