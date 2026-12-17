@props([
    'at',
    'format' => 'M d, Y h:i A',
    'fallback' => '-',
])

{{ $at?->copy()->timezone('Asia/Manila')->format($format) ?? $fallback }}
