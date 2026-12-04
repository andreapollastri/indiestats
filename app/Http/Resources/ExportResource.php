<?php

namespace App\Http\Resources;

use App\Models\SiteExport;
use App\Support\AnalyticsFilters;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SiteExport
 */
class ExportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $site = $this->site;

        return [
            'id' => $this->uuid,
            'status' => $this->status,
            'range' => $this->range,
            'from' => $this->filters_payload['from'] ?? null,
            'to' => $this->filters_payload['to'] ?? null,
            'filters' => (object) AnalyticsFilters::fromQueryArray($this->filters_payload ?? [])->toApiArray(),
            'error' => $this->error_message,
            'created_at' => $this->created_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'links' => [
                'self' => route('api.v1.sites.exports.show', [$site->public_key, $this->uuid]),
                'download' => $this->isReadyForDownload() ? route('api.v1.sites.exports.download', [$site->public_key, $this->uuid]) : null,
            ],
        ];
    }
}
