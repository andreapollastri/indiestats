<?php

namespace App\Mcp\Prompts;

use App\Mcp\McpScope;
use App\Mcp\Tools\TrackingSetupTool;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Name('setup-tracking')]
#[Title('Set up tracking')]
#[Description('Install or check the tracking of a site in the repository you have open, and optionally track one action as a custom event with its goal.')]
class SetupTrackingPrompt extends Prompt
{
    public function handle(Request $request, McpScope $scope): Response
    {
        $site = $scope->site($request->get('site'));
        $event = trim((string) $request->get('event', ''));

        $task = $event === ''
            ? 'Install the tracking of this site in the repository that is open here, or check that it is installed the right way.'
            : "Install the tracking of this site in the repository that is open here if it is missing, then track this action as a custom event: {$event}. Find where it happens in the code, pick a short lowercase name for the event, and follow it as a goal.";

        return Response::text($task." Show me the change before you make it.\n\n".TrackingSetupTool::brief($site, $scope->canWrite()));
    }

    /**
     * @return array<int, Argument>
     */
    public function arguments(): array
    {
        return array_values(array_filter([
            app(McpScope::class)->bound() ? null : new Argument('site', 'The site, when the token reaches more than one: its key, exact name or domain.', required: false),
            new Argument('event', 'An action to track as a custom event, in your words: "a completed signup", "a click on the download button".', required: false),
        ]));
    }
}
