{{-- Flash messages and validation errors are surfaced as SweetAlert2 toasts by resources/js/flash.js. --}}
@php
    $flashMessages = collect([
        'success' => session('status') ?? session('success'),
        'error' => session('error'),
        'warning' => session('warning'),
        'info' => session('info'),
    ])
        ->filter(fn ($message) => is_string($message) && trim($message) !== '')
        ->map(fn ($message, $type) => ['type' => $type, 'message' => $message])
        ->values()
        ->all();

    $flashErrors = isset($errors) && $errors->any() ? $errors->all() : [];
@endphp

@if ($flashMessages !== [] || $flashErrors !== [])
    <script type="application/json" id="uac-flash-data">@json([
        'messages' => $flashMessages,
        'errors' => $flashErrors,
    ])</script>
@endif
