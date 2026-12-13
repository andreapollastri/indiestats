<?php

namespace App\Mcp\Tools;

use App\Mcp\McpScope;
use App\Mcp\Tools\Concerns\WorksOnSite;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('create-goal')]
#[Title('Create a goal')]
#[Description('Follow a custom event as a goal: a label and the name of the event (the first argument of indiestats.track). From then on its conversions and the visitors who reached it are counted for any period and filter. Use it after adding the event to the code of the site. A site has one goal per event.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class CreateGoalTool extends Tool
{
    use WorksOnSite;

    public function handle(Request $request, McpScope $scope): Response|ResponseFactory
    {
        if (! $scope->canWrite()) {
            return Response::error('This token cannot create goals: that takes a token that may manage sites and goals (Settings → API tokens).');
        }

        $site = $scope->site($request->get('site'));

        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'event_name' => [
                'required',
                'string',
                'max:128',
                Rule::unique('goals', 'event_name')->where(fn ($query) => $query->where('site_id', $site->id)),
            ],
        ], ['event_name.unique' => 'This site already has a goal for that event.']);

        $goal = $site->goals()->create([
            'label' => $data['label'],
            'event_name' => trim($data['event_name']),
        ]);

        return Response::structured([
            'message' => "Goal \"{$goal->label}\" follows the event \"{$goal->event_name}\" from now on.",
            'goal' => ['id' => $goal->id, 'label' => $goal->label, 'event_name' => $goal->event_name],
            'site' => $this->siteHeading($site),
        ]);
    }

    public function shouldRegister(McpScope $scope): bool
    {
        return $scope->canWrite();
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->siteProperty($schema) + [
            'label' => $schema->string()->required()->description('The name of the goal as people read it, e.g. "Signups".'),
            'event_name' => $schema->string()->required()->description('The event it follows, exactly as the site sends it, e.g. "signup".'),
        ];
    }
}
