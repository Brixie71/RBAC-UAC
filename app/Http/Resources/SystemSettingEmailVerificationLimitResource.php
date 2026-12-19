<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Present the configurable email-verification limits and enable state.
 *
 * @phpstan-property array{ip_hourly_limit:int, runtime_enabled:bool, effective_enabled:bool} $resource
 */
class SystemSettingEmailVerificationLimitResource extends JsonResource
{
    /**
     * Transform the resource into a JSON array.
     *
     * @return array<string, int|bool>
     */
    public function toArray(Request $request): array
    {
        return [
            'email_verification_ip_hourly_limit' => $this->resource['ip_hourly_limit'],
            'email_verification_enabled' => $this->resource['runtime_enabled'],
            'effective_enabled' => $this->resource['effective_enabled'],
        ];
    }

    /**
     * Complete the { data, meta, links } response envelope; meta stays empty
     * until there is real metadata to expose.
     */
    public function with(Request $request): array
    {
        return [
            'meta' => [],
            'links' => [],
        ];
    }
}
