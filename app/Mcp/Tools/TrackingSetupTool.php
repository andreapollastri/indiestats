<?php

namespace App\Mcp\Tools;

use App\Mcp\McpScope;
use App\Mcp\Tools\Concerns\WorksOnSite;
use App\Models\Site;
use App\Support\TrackingSnippet;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('tracking-setup')]
#[Title('Tracking setup')]
#[Description('What it takes to measure a website with this site of IndieStats, to do it in the repository of the website: the snippet to paste and where, the domains allowed to send data, how to send custom events from the code and follow them as goals, and whether data is arriving. Call it when asked to install or check the tracking, or to track a signup, a purchase or any other action.')]
#[IsReadOnly]
class TrackingSetupTool extends Tool
{
    use WorksOnSite;

    public function handle(Request $request, McpScope $scope): Response
    {
        return Response::text(self::brief($scope->site($request->get('site')), $scope->canWrite()));
    }

    public static function brief(Site $site, bool $canCreateGoals): string
    {
        $snippet = TrackingSnippet::for($site);
        $domains = array_values(array_filter(array_map('trim', explode(',', (string) $site->allowed_domains))));
        $last = $site->pageViews()->max('created_at');
        $day = $site->pageViews()->where('created_at', '>=', now()->subDay())->count();
        $local = (array) config('analytics.tracking_extra_allowed_hosts', []);

        $out = "# Tracking setup: {$site->name}\n\n";
        $out .= $last
            ? "**Data is arriving:** {$day} pageview".($day === 1 ? '' : 's')." in the last 24 hours, the latest at {$last} (UTC).\n\n"
            : "**No pageview has arrived yet.** The snippet is not installed, or the pages are served from a domain that is not allowed.\n\n";

        $out .= "## 1. The snippet\n\nPaste it before the closing `</body>` tag of every page, or once in the layout every page shares (in a Laravel application, the main Blade layout; in a static site, the base template). It is one async script and a pixel for browsers without JavaScript. It sets no cookies.\n\n";
        $out .= "```html\n{$snippet}\n```\n\n";
        $out .= "Look for it in the repository first: if it is already there, change nothing.\n\n";

        $out .= "## 2. The domains allowed to send data\n\n";
        $out .= $domains === []
            ? "None is listed: data from any origin is refused in production. Someone who manages the site in IndieStats must add its domains.\n\n"
            : '`'.implode('`, `', $domains)."` and their subdomains. Data from any other origin is refused: if the website is served from another domain, someone who manages the site in IndieStats must add it.\n\n";
        $out .= $local !== []
            ? 'On this installation `'.implode('`, `', $local)."` are accepted too, for local development.\n\n"
            : "Local addresses are not accepted on this installation: test on an allowed domain.\n\n";

        $out .= "## 3. Custom events\n\nFrom any page with the snippet, where the action happens (after a form is sent, a button is clicked, a purchase completes):\n\n";
        $out .= "```javascript\nindiestats.track('signup');\n\nindiestats.track('purchase', { plan: 'pro', price: 29.99, currency: 'EUR' });\n```\n\n";
        $out .= "An event takes a name and up to 20 properties (strings, numbers or booleans). The script is async: where an event can fire before it has loaded, guard the call with `window.indiestats &&`. Send no personal data in the properties: no names, no email addresses.\n\n";

        $out .= "## 4. Goals\n\nA goal follows one event and counts its conversions for any period. ";
        $out .= $canCreateGoals
            ? "After adding an event to the code, call `create-goal` with a label and the name of the event.\n\n"
            : "This token cannot create goals: after adding an event to the code, tell the person to add the goal on the Events tab of the site (or to use a token that may manage sites and goals).\n\n";

        $out .= "## 5. Check\n\nAfter deploying, open a page of the website and call `site-realtime`: the visit shows within seconds. `site-events` lists the events as they arrive.\n";

        return $out;
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->siteProperty($schema);
    }
}
