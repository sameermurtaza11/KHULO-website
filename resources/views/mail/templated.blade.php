<!doctype html>
<html>
<body style="margin:0;background:#FAF6F0;font-family:Arial,Helvetica,sans-serif;color:#1B1713;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#FAF6F0;padding:24px 0;">
<tr><td align="center">
  <table width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#fff;border-radius:12px;overflow:hidden;">
    <tr><td style="background:#1B1713;padding:18px 24px;color:#FAF6F0;font-size:22px;font-weight:700;">khulo <span style="color:#F25C2A;">✦</span></td></tr>
    <tr><td style="padding:24px;font-size:16px;line-height:1.6;">
      {!! nl2br(e($bodyText)) !!}
      @if($ctaUrl)
        <p style="margin:24px 0 8px;"><a href="{{ $ctaUrl }}" style="background:#F25C2A;color:#1B1713;text-decoration:none;font-weight:700;padding:12px 20px;border-radius:8px;display:inline-block;">{{ $ctaLabel ?? 'Open' }}</a></p>
      @endif
    </td></tr>
    <tr><td style="padding:16px 24px;background:#FAF6F0;font-size:13px;color:#4a4036;">
      {{ setting('site_name') }} · {{ setting('phone') }} · <a href="{{ wa_link() }}" style="color:#4a4036;">WhatsApp</a>
    </td></tr>
  </table>
</td></tr></table>
</body>
</html>
