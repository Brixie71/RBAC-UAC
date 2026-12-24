<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Settings\AppSettings;
use App\Services\Theme\BrandingService;
use App\Services\Theme\ThemePolicyService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves theme context, branding, and app settings once per request and
 * shares them with every view (authenticated and guest layouts alike).
 */
class ApplyThemeContext
{
    public function __construct(
        private readonly AppSettings $settings,
        private readonly ThemePolicyService $policies,
        private readonly BrandingService $branding,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $context = $this->policies->contextFor($user instanceof User ? $user : null);
        $settings = $this->settings->all();
        $brand = $this->branding->branding();

        $request->attributes->set('theme_context', $context);
        $request->attributes->set('branding', $brand);

        View::share([
            'appSettings' => $settings,
            'themeContext' => $context,
            'themePreferences' => $context['preferences'],
            'branding' => $brand,
            'brandStyle' => $brand['brand_style'],
            'appBrandName' => $brand['name'] ?? config('app.name', 'UAC'),
        ]);

        return $next($request);
    }
}
