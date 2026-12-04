<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Site;
use App\Models\User;
use App\Support\UserPreferences;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Users, for administrators: the same as the Users page. Sites are named by their key.
 */
class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', Rule::enum(UserRole::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.config('api.max_per_page')],
        ]);

        $search = trim((string) $request->query('search', ''));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->query('role')))
            ->orderBy('name')
            ->paginate((int) $request->query('per_page', 50))
            ->withQueryString();

        return UserResource::collection($users);
    }

    public function show(User $user): UserResource
    {
        $this->authorize('viewAny', User::class);

        return new UserResource($user);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validate([
            ...$this->rules(),
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults()],
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'password' => $data['password'],
            'role' => UserRole::from($data['role']),
            'locale' => $data['locale'] ?? 'en',
            'timezone' => $data['timezone'] ?? 'UTC',
        ]);

        $this->syncSites($user, $data['sites'] ?? []);

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function update(Request $request, User $user): UserResource
    {
        $this->authorize('update', $user);

        $rules = array_map(fn (array $rule): array => ['sometimes', ...$rule], [
            ...$this->rules(),
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['required', 'string', Password::defaults()],
        ]);
        $data = $request->validate($rules);

        if (isset($data['role']) && $user->is($request->user()) && $data['role'] !== UserRole::Admin->value) {
            abort(422, __('You cannot take away your own administrator role.'));
        }

        $user->fill(array_filter([
            'name' => $data['name'] ?? null,
            'email' => isset($data['email']) ? mb_strtolower($data['email']) : null,
            'role' => isset($data['role']) ? UserRole::from($data['role']) : null,
            'locale' => $data['locale'] ?? null,
            'timezone' => $data['timezone'] ?? null,
        ], fn ($value) => $value !== null));

        if (isset($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        if (array_key_exists('sites', $data) || isset($data['role'])) {
            $this->syncSites($user, $data['sites'] ?? $user->assignedSites()->pluck('public_key')->all());
        }

        return new UserResource($user->refresh());
    }

    public function destroy(User $user): Response|JsonResponse
    {
        $this->authorize('delete', $user);

        if ($user->ownedSites()->exists()) {
            return response()->json(['message' => __('users.cannot_delete_user_with_sites')], 409);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->noContent();
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'locale' => ['nullable', 'string', Rule::in(UserPreferences::allowedLocales())],
            'timezone' => ['nullable', 'string', 'timezone:all'],
            'sites' => ['nullable', 'array'],
            'sites.*' => ['string', 'uuid', 'exists:sites,public_key'],
        ];
    }

    /**
     * @param  list<string>  $keys
     */
    private function syncSites(User $user, array $keys): void
    {
        $user->assignedSites()->sync($user->isAdmin() ? [] : Site::query()->whereIn('public_key', $keys)->pluck('id')->all());
    }
}
