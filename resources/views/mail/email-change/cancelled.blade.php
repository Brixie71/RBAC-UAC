An administrator has cancelled a pending email change for your {{ config('app.name', 'UAC') }}
account.

@if ($pendingEmail)
The pending change to {{ $pendingEmail }} was cancelled.
@endif
@if ($reason)
Reason: {{ $reason }}
@endif

Your current verified email address, {{ $currentEmail }}, remains unchanged
and continues to be the address you sign in with. If you requested this
change yourself, you can start a new email change from your profile at any
time.

If you did not expect this email, contact your administrator.
