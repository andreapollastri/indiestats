<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Site;
use App\Models\SsoIdentity;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $search = trim((string) $request->query('search', ''));

        $users = User::query()
            ->withCount(['assignedSites', 'passkeys'])
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $sso = SsoIdentity::query()->whereIn('user_id', $users->getCollection()->modelKeys())->get()->groupBy('user_id');

        return Inertia::render('users/index', [
            'users' => $users->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->value,
                'locale' => $user->preferredLocale(),
                'two_factor_enabled' => $user->hasEnabledTwoFactorAuthentication(),
                'email_codes' => $user->usesEmailCodes(),
                'passkeys' => $user->passkeys_count,
                'sites_count' => $user->isAdmin() ? null : $user->assigned_sites_count,
                'sso' => $sso->get($user->id, collect())->pluck('provider')->unique()->values()->all(),
                'last_login_at' => $user->last_login_at?->toIso8601String(),
                'is_self' => $user->is($request->user()),
            ]),
            'search' => $search,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', User::class);

        return Inertia::render('users/form', [
            'user' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'locale' => $data['locale'] ?? 'en',
            'timezone' => $data['timezone'] ?? 'UTC',
            'role' => $this->toUserRole($data['role']),
        ]);

        $this->syncAssignedSites($user, $data['site_ids'] ?? []);

        return redirect()->route('users.index')->with('success', __('users.created'));
    }

    public function edit(User $user): Response
    {
        $this->authorize('update', $user);

        return Inertia::render('users/form', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->value,
                'site_ids' => $user->assignedSites()->pluck('sites.id')->all(),
                'two_factor_enabled' => $user->hasEnabledTwoFactorAuthentication(),
                'last_login_at' => $user->last_login_at?->toIso8601String(),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $request->validated();

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $this->toUserRole($data['role']),
        ]);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        $this->syncAssignedSites($user, $data['site_ids'] ?? []);

        return redirect()->route('users.index')->with('success', __('users.updated'));
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        if ($user->ownedSites()->exists()) {
            return redirect()->route('users.index')
                ->with('error', __('users.cannot_delete_user_with_sites'));
        }

        $user->tokens()->delete();
        $user->delete();

        return redirect()->route('users.index')->with('success', __('users.deleted'));
    }

    /**
     * @return array{sites: list<array{id: int, name: string}>, roles: list<string>, passwordRules: string}
     */
    private function formOptions(): array
    {
        return [
            'sites' => Site::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (Site $site): array => ['id' => $site->id, 'name' => $site->name])
                ->all(),
            'roles' => array_map(fn (UserRole $role): string => $role->value, UserRole::cases()),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ];
    }

    /**
     * @param  list<int|string>  $siteIds
     */
    private function syncAssignedSites(User $user, array $siteIds): void
    {
        if ($user->role === UserRole::Admin) {
            $user->assignedSites()->sync([]);

            return;
        }

        $user->assignedSites()->sync($siteIds);
    }

    private function toUserRole(UserRole|string $value): UserRole
    {
        return $value instanceof UserRole ? $value : UserRole::from($value);
    }

    /**
     * For somebody who lost the phone or the mailbox: takes away every second factor — the
     * authenticator app with its recovery codes, codes by email, passkeys — so that the password is
     * enough to get back in. Not on oneself: Settings → Security is the place for that.
     */
    public function resetSecondFactor(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);
        abort_if($user->is($request->user()), 422, __('Use Settings → Security for your own account.'));

        $passkeys = $user->removeSecondFactors();
        Log::info('users.second-factor-reset', ['user' => $user->id, 'by' => $request->user()->id, 'passkeys_removed' => $passkeys]);

        return back()->with('success', __('Second factor removed: :name now signs in with the password alone.', ['name' => $user->name]));
    }
}
