<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSiteRequest;
use App\Http\Requests\UpdateSiteRequest;
use App\Models\PageView;
use App\Models\Site;
use App\Services\AnalyticsSummaryService;
use App\Support\AnalyticsFilters;
use App\Support\TrackingSnippet;
use App\Support\UserAnalyticsRange;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class SiteController extends Controller
{
    /** The tabs of a site page; `detail` and `?analytics=detail` were the names of Content before 1.0. */
    public const array TABS = ['summary', 'realtime', 'content', 'traffic', 'utm', 'tech', 'geo', 'visitor', 'events'];

    public function index(Request $request): Response
    {
        $sites = $request->user()->accessibleSitesQuery()->get();

        // When each site last received a pageview: "no data yet" is the first thing to check after installing the snippet.
        $lastSeen = PageView::query()
            ->whereIn('site_id', $sites->modelKeys())
            ->groupBy('site_id')
            ->selectRaw('site_id, MAX(created_at) as last_seen')
            ->pluck('last_seen', 'site_id');

        return Inertia::render('sites/index', [
            'sites' => $sites
                ->sortBy(fn (Site $site): string => $site->name, SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->map(fn (Site $site): array => [
                    ...$this->sitePayload($site),
                    'created_at' => $site->created_at?->toIso8601String(),
                    'last_seen_at' => isset($lastSeen[$site->id]) ? Carbon::parse($lastSeen[$site->id], 'UTC')->toIso8601String() : null,
                ])
                ->all(),
            'canManageSites' => $request->user()->can('create', Site::class),
            'siteCreated' => fn () => $request->session()->get('site_created'),
        ]);
    }

    public function store(StoreSiteRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $site = $request->user()->ownedSites()->create([
            'name' => $data['name'],
            'allowed_domains' => $data['allowed_domains'],
        ]);

        return redirect()->route('sites.index')
            ->with('success', __('Site added.'))
            ->with('site_created', [
                'name' => $site->name,
                'key' => $site->public_key,
                'embed_code' => TrackingSnippet::for($site),
                'stats_url' => route('sites.show', $site->public_key),
            ]);
    }

    public function show(Request $request, Site $site, AnalyticsSummaryService $summary): Response
    {
        $this->authorize('view', $site);

        $bounds = UserAnalyticsRange::fromRequest($request, (string) $request->query('range', '7d'));
        $filters = AnalyticsFilters::fromRequest($request);

        return Inertia::render('sites/show', [
            'site' => [
                ...$this->sitePayload($site),
                'can_manage' => $request->user()->can('update', $site),
            ],
            'range' => $bounds['range'],
            'period' => ['from' => $bounds['from']->toDateString(), 'to' => $bounds['to']->toDateString()],
            'filters' => (object) $filters->toQueryArray(),
            'tab' => $this->tab($request),
            // The MCP server bound to this site, for AI clients; the token just made for it is shown once.
            'mcp' => config('api.mcp.enabled', true) ? [
                'endpoint' => route('mcp.site', $site->public_key),
                'new_token' => $request->session()->get('newToken'),
            ] : null,
            // Only the Summary tab shows these: switching tabs reloads the tab alone.
            'summary' => fn () => $summary->summary($site->id, $bounds['from'], $bounds['to'], $filters, $bounds['range']),
        ]);
    }

    public function update(UpdateSiteRequest $request, Site $site): RedirectResponse
    {
        $data = $request->validated();

        $site->update([
            'name' => $data['name'],
            'allowed_domains' => $data['allowed_domains'],
        ]);

        return back()->with('success', __('Site updated.'));
    }

    public function destroy(Request $request, Site $site): RedirectResponse
    {
        $this->authorize('delete', $site);

        $site->delete();

        return redirect()->route('sites.index')->with('success', __('Site deleted.'));
    }

    /**
     * @return array{id: int, key: string, name: string, allowed_domains: string, embed_code: string, script_url: string}
     */
    private function sitePayload(Site $site): array
    {
        return [
            'id' => $site->id,
            'key' => $site->public_key,
            'name' => $site->name,
            'allowed_domains' => (string) $site->allowed_domains,
            'embed_code' => TrackingSnippet::for($site),
            'script_url' => TrackingSnippet::scriptUrl($site),
        ];
    }

    private function tab(Request $request): string
    {
        $tab = (string) $request->query('tab', 'summary');

        if ($tab === 'detail' || $request->query('analytics') === 'detail') {
            return 'content';
        }

        $errors = $request->session()->get('errors');
        if ($errors !== null && ($errors->has('label') || $errors->has('event_name'))) {
            return 'events';
        }

        return in_array($tab, self::TABS, true) ? $tab : 'summary';
    }
}
