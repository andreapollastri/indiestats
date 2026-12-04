<?php

namespace App\Http\Resources;

use App\Models\Site;
use App\Support\TrackingSnippet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Site
 */
class SiteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->public_key,
            'name' => $this->name,
            'allowed_domains' => array_values(array_filter(array_map('trim', explode(',', (string) $this->allowed_domains)))),
            'tracking' => [
                'script_url' => TrackingSnippet::scriptUrl($this->resource),
                'snippet' => TrackingSnippet::for($this->resource),
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'links' => [
                'self' => route('api.v1.sites.show', $this->public_key),
                'dashboard' => route('sites.show', $this->public_key),
            ],
        ];
    }
}
