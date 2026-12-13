<?php

namespace App\Mcp\Prompts;

use App\Mcp\McpScope;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Name('traffic-report')]
#[Title('Traffic report')]
#[Description('A short report on how a site did over a period, beside the period before: what grew, what fell, where visitors came from, what they read, and what to do about it.')]
class TrafficReportPrompt extends Prompt
{
    public function handle(Request $request, McpScope $scope): Response
    {
        $site = $scope->site($request->get('site'));
        $range = in_array($request->get('range'), ['today', 'yesterday', '7d', '30d', '3m', '6m', '1y'], true) ? $request->get('range') : '7d';
        $named = $scope->bound() ? '' : " (pass site \"{$site->public_key}\" to the tools)";

        return Response::text(<<<MD
        Write a traffic report for the site "{$site->name}"{$named} over the range `{$range}`, with the IndieStats tools.

        1. Call `site-summary` with range `{$range}`: the totals, the period before, and the trend.
        2. Call `site-breakdown` for `pages`, `sources` and `countries` (and `utm_campaigns` if campaigns ran), with the same range.
        3. Call `site-events` to see how the goals did.
        4. Write the report in a few short paragraphs:
           - the headline: visitors and pageviews, and how they changed against the period before, in percent;
           - what drove the change: the sources and the pages that grew or fell the most;
           - anything unusual in the trend (a spike, a day with nothing, which may be a tracking problem);
           - the goals: conversions, and against how many visitors;
           - two or three things worth doing next.

        Give the figures the tools return, and say when a number is too small to mean much. The figures are counts of visits, without any personal data: do not guess who the visitors are.
        MD);
    }

    /**
     * @return array<int, Argument>
     */
    public function arguments(): array
    {
        return array_values(array_filter([
            app(McpScope::class)->bound() ? null : new Argument('site', 'The site, when the token reaches more than one: its key, exact name or domain.', required: false),
            new Argument('range', 'The period: today, yesterday, 7d (the default), 30d, 3m, 6m or 1y.', required: false),
        ]));
    }
}
