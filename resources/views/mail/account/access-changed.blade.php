An administrator has changed the access for your {{ config('app.name', 'UAC') }} account.

Previous access: {{ implode(', ', $previousLevelNames) ?: 'No access' }}
New access: {{ implode(', ', $newLevelNames) ?: 'No access' }}
@if ($roleName !== null)
Role: {{ $roleName }}
@endif

If you did not expect this change, contact your administrator.
