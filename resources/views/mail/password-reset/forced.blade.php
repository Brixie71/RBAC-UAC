An administrator has required a password reset for your {{ config('app.name', 'UAC') }} account.

Use the link below to choose a new password. The link works once and expires
in {{ $expiresInMinutes }} minutes:

{{ $resetUrl }}

If you did not expect this email, contact your administrator. Nobody will
ever ask you for your password, and {{ config('app.name', 'UAC') }} never emails passwords.
