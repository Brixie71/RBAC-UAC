<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<meta name="format-detection" content="telephone=no, date=no, address=no, email=no">
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
<title>{{ $subject }}</title>
<style>
@media (prefers-color-scheme: dark) {
  .bg-page    { background-color:#0f172a !important; }
  .card       { background-color:#1e293b !important; border-color:#334155 !important; }
  .accent-bar { background-color:#6366f1 !important; }
  .hairline   { background-color:#334155 !important; }
  .t-heading  { color:#f8fafc !important; }
  .t-body     { color:#cbd5e1 !important; }
  .t-muted    { color:#94a3b8 !important; }
  .link       { color:#818cf8 !important; }
}
</style>
</head>
<body class="bg-page" bgcolor="#f1f5f9" style="margin:0; padding:0; background-color:#f1f5f9; -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;">

<div class="t-body" style="display:none; visibility:hidden; overflow:hidden; mso-hide:all; font-size:1px; line-height:1px; max-height:0; max-width:0; opacity:0; color:transparent;">
  {{ $preheader }}&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;
</div>

<table role="presentation" class="bg-page" bgcolor="#f1f5f9" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; background-color:#f1f5f9;">
  <tr>
    <td align="center" style="padding:24px 12px 32px 12px;">
      <table role="presentation" class="card" bgcolor="#ffffff" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%; max-width:600px; margin:0 auto; background-color:#ffffff; border:1px solid #e2e8f0; border-radius:12px;">
        <tr>
          <td class="accent-bar" bgcolor="#4f46e5" height="4" style="height:4px; background-color:#4f46e5; font-size:0; line-height:4px; mso-line-height-rule:exactly;">&nbsp;</td>
        </tr>

        <tr>
          <td style="padding:24px 32px 16px 32px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
              <tr>
                <td align="left" valign="middle" class="t-heading" style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:17px; line-height:24px; font-weight:700; letter-spacing:-0.2px; color:#0f172a;">{{ $appName }}</td>
                <td align="right" valign="middle" class="t-muted" style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:11px; line-height:24px; font-weight:600; letter-spacing:0.8px; text-transform:uppercase; white-space:nowrap; color:#64748b;">System&nbsp;announcement</td>
              </tr>
            </table>
          </td>
        </tr>

        <tr>
          <td class="hairline" bgcolor="#e2e8f0" height="1" style="height:1px; background-color:#e2e8f0; font-size:0; line-height:1px; mso-line-height-rule:exactly;">&nbsp;</td>
        </tr>

        <tr>
          <td style="padding:24px 32px 24px 32px;">
            <h1 class="t-heading" style="margin:0 0 16px 0; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:21px; line-height:28px; font-weight:600; letter-spacing:-0.2px; color:#0f172a; mso-line-height-rule:exactly;">{{ $subject }}</h1>
            @foreach ($bodyParagraphs as $paragraph)
              <p class="t-body" style="margin:0 0 16px 0; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:16px; line-height:25px; color:#475569; mso-line-height-rule:exactly;{{ $loop->last ? ' margin:0;' : '' }}">{!! $paragraph !!}</p>
            @endforeach
          </td>
        </tr>

        <tr>
          <td class="hairline" bgcolor="#e2e8f0" height="1" style="height:1px; background-color:#e2e8f0; font-size:0; line-height:1px; mso-line-height-rule:exactly;">&nbsp;</td>
        </tr>

        <tr>
          <td class="t-muted" style="padding:24px 32px 32px 32px;">
            <p class="t-muted" style="margin:0 0 12px 0; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:12px; line-height:18px; color:#64748b; mso-line-height-rule:exactly;">You are receiving this because system announcements are enabled for your {{ $appName }} account.</p>
            <p class="t-muted" style="margin:0 0 12px 0; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:12px; line-height:18px; color:#64748b; mso-line-height-rule:exactly;">Turn them off or back on from <a class="link" href="{{ $settingsUrl }}" target="_blank" style="color:#4f46e5; text-decoration:underline;">your notification settings</a>.</p>
            <p class="t-muted" style="margin:0; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:12px; line-height:18px; color:#64748b; mso-line-height-rule:exactly;">&copy; {{ $year }} {{ $appName }} &middot; <a class="link" href="{{ $appUrl }}" target="_blank" style="color:#4f46e5; text-decoration:underline;">{{ $appHost }}</a></p>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>

</body>
</html>
