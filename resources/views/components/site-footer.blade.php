@php
    $footerText = $branding['footer_text'] ?? null;
    $supportUrl = $branding['support_url'] ?? null;
    $footerCopyright = $branding['footer_copyright'] ?? null;
    $hasFooter = filled($footerText) || filled($supportUrl) || filled($footerCopyright);
@endphp
@if ($hasFooter)
    <footer class="mt-auto w-full shrink-0 border-t border-slate-200 bg-white px-4 py-3 text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-left">
                @if (filled($footerText))
                    <span>{{ $footerText }}</span>
                @endif
                @if (filled($supportUrl))
                    <a href="{{ $supportUrl }}" class="font-medium text-indigo-600 hover:underline dark:text-indigo-400" target="_blank" rel="noopener noreferrer">Support</a>
                @endif
            </div>
            @if (filled($footerCopyright))
                <span class="text-left sm:ml-auto sm:text-right">{{ now()->year }} {{ $footerCopyright }}</span>
            @endif
        </div>
    </footer>
@endif
