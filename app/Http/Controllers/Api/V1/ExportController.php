<?php

namespace App\Http\Controllers\Api\V1;

use App\Api\ApiPeriod;
use App\Http\Controllers\Controller;
use App\Http\Resources\ExportResource;
use App\Jobs\GenerateSiteAnalyticsExportJob;
use App\Models\Site;
use App\Models\SiteExport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Excel exports, built on the queue: ask for one, follow it, download it (for seven days).
 */
class ExportController extends Controller
{
    public function store(Request $request, Site $site): JsonResponse
    {
        $this->authorize('view', $site);

        $period = ApiPeriod::fromRequest($request);
        $payload = $period->filters->toQueryArray();

        if ($period->range === 'custom') {
            $payload['from'] = $period->from->toDateString();
            $payload['to'] = $period->to->toDateString();
        }

        $export = SiteExport::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $request->user()->id,
            'site_id' => $site->id,
            'status' => SiteExport::STATUS_PENDING,
            'range' => $period->range,
            'filters_payload' => $payload,
            'expires_at' => now()->addDays(7),
        ]);

        GenerateSiteAnalyticsExportJob::dispatch($export->id)->afterCommit();

        return (new ExportResource($export->refresh()->setRelation('site', $site)))->response()->setStatusCode(202);
    }

    public function show(Site $site, SiteExport $export): ExportResource
    {
        $this->authorizeExport($site, $export);

        return new ExportResource($export->setRelation('site', $site));
    }

    public function download(Site $site, SiteExport $export): StreamedResponse
    {
        $this->authorizeExport($site, $export);

        abort_unless($export->isReadyForDownload() && filled($export->file_path) && Storage::disk('local')->exists($export->file_path), 404, __('The export is not ready.'));

        return Storage::disk('local')->download($export->file_path, 'indiestats-'.Str::slug($site->name).'-'.$export->created_at->format('Y-m-d').'.xlsx');
    }

    private function authorizeExport(Site $site, SiteExport $export): void
    {
        $this->authorize('view', $site);
        abort_unless($export->site_id === $site->id, 404);
        $this->authorize('view', $export);
    }
}
