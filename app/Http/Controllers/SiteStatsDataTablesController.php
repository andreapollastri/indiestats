<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Services\SiteStatsDataTableService;
use App\Support\UserAnalyticsRange;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SiteStatsDataTablesController extends Controller
{
    public function __invoke(Request $request, Site $site, SiteStatsDataTableService $tables): JsonResponse
    {
        $this->authorize('view', $site);

        $validated = $request->validate([
            'type' => 'required|string|in:paths,utm,utm_source,utm_medium,utm_campaign,utm_term,utm_content,search,source,browser,device,os,country,language,timezone,page_title,browser_version,visitor_id,is_bot,asn,outbound,goals,event_names,events',
            'range' => ['required', 'string', UserAnalyticsRange::rule()],
        ]);

        $range = $validated['range'];
        $bounds = UserAnalyticsRange::fromRequest($request, $range);
        $from = $bounds['from'];
        $to = $bounds['to'];

        $payload = $tables->handle($request, $site, $from, $to);

        return response()->json($payload);
    }
}
