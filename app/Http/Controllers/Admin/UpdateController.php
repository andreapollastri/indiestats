<?php

namespace App\Http\Controllers\Admin;

use App\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Updates\UpdateFailed;
use App\Updates\Updater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Updates: the installed release, the channel, the nightly update, and an update now.
 * The scheduler runs what is asked here (app:update pending).
 */
class UpdateController extends Controller
{
    public function __construct(private readonly Updater $updater) {}

    public function index(): Response
    {
        $state = $this->updater->state();
        $installed = (string) ($state['current'] ?? rescue(fn () => $this->updater->installed(), '', false));
        $newest = $state[$this->updater->channel() === 'beta' ? 'main' : 'latest'] ?? null;

        return Inertia::render('updates/index', [
            'enabled' => (bool) config('updates.enabled'),
            'managed' => $this->updater->managed(),
            'schedulerRunning' => $this->updater->schedulerRunning(),
            'version' => $this->updater->version(),
            'installed' => $installed,
            'installedUrl' => $installed !== '' ? $this->updater->releaseUrl($installed) : null,
            'available' => $this->updater->available(),
            'newest' => $newest,
            'newestUrl' => $newest ? $this->updater->releaseUrl((string) $newest) : null,
            'waiting' => $this->updater->waiting(),
            'checkedAt' => $state['checked_at'] ?? null,
            'channel' => $this->updater->channel(),
            'automatic' => $this->updater->automatic(),
            'time' => (string) config('updates.time'),
            'busy' => $this->updater->running() || $this->updater->requested(),
            'running' => $this->updater->running(),
            'last' => [
                'status' => $state['status'] ?? null,
                'message' => $state['message'] ?? null,
                'finishedAt' => $state['finished_at'] ?? null,
                'automatic' => (bool) ($state['triggered_automatically'] ?? false),
                'log' => array_values((array) ($state['log'] ?? [])),
            ],
        ]);
    }

    /**
     * What the page follows while an update is asked for or running.
     */
    public function status(): JsonResponse
    {
        $state = $this->updater->state();

        return response()->json([
            'busy' => $this->updater->running() || $this->updater->requested(),
            'running' => $this->updater->running(),
            'status' => $state['status'] ?? null,
            'message' => $state['message'] ?? null,
        ]);
    }

    public function check(): RedirectResponse
    {
        try {
            $this->updater->check();
        } catch (UpdateFailed $e) {
            return back()->with('error', $this->updater->waiting() ?? $e->getMessage());
        }

        $available = $this->updater->available();

        return back()->with('success', $available !== null
            ? __(':build is available.', ['build' => $available])
            : __(':app is on the newest build of its channel.', ['app' => config('app.name')]));
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($this->updater->managed(), 404);

        if ($this->updater->running() || $this->updater->requested()) {
            return back()->with('error', __('An update is already under way.'));
        }

        $this->updater->request($request->boolean('force'), $request->user()->email);
        Audit::action('updates.requested', null, ['force' => $request->boolean('force')]);

        return back()->with('success', __('The update starts within a minute.'));
    }

    public function channel(Request $request): RedirectResponse
    {
        $data = $request->validate(['channel' => ['required', 'in:stable,beta']]);
        $this->updater->setChannel($data['channel']);
        Audit::action('updates.channel-changed', null, ['channel' => $this->updater->channel()]);

        return back()->with('success', $data['channel'] === 'beta'
            ? __(':app now follows the main branch.', ['app' => config('app.name')])
            : __(':app now follows the release tags.', ['app' => config('app.name')]));
    }

    public function automatic(Request $request): RedirectResponse
    {
        $this->updater->setAutomatic($request->boolean('auto'));
        Audit::action('updates.automatic-changed', null, ['automatic' => $this->updater->automatic()]);

        return back()->with('success', $this->updater->automatic()
            ? __('Automatic updates are on.')
            : __('Automatic updates are off.'));
    }
}
