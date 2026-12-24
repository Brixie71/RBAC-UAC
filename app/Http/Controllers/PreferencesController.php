<?php

namespace App\Http\Controllers;

use App\Services\Settings\PreferenceService;
use App\Services\Theme\ThemePolicyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in user's own appearance and preference document.
 */
class PreferencesController extends Controller
{
    public function __construct(
        private readonly PreferenceService $preferences,
        private readonly ThemePolicyService $policies,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $context = $this->policies->contextFor($user);

        return response()->json([
            'preferences' => $context['preferences'],
            'policy' => $this->policyPayload($context),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        $input = $request->except(['_token', '_method']);

        $preferences = $this->preferences->set($user, $input);
        $context = $this->policies->contextFor($user->fresh());

        return response()->json([
            'preferences' => $context['preferences'],
            'policy' => $this->policyPayload($context),
        ]);
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function policyPayload(array $context): array
    {
        return [
            'customization_allowed' => $context['customization_allowed'],
            'forced_theme' => $context['forced_theme'],
            'allowed_themes' => $context['allowed_themes'],
            'allowed_accents' => $context['allowed_accents'],
            'accent_labels' => $context['accent_labels'],
            'font_size_min' => $context['font_size_min'],
            'font_size_max' => $context['font_size_max'],
            'brand_enabled' => $context['brand_enabled'],
            'brand_color' => $context['brand_color'],
        ];
    }
}
