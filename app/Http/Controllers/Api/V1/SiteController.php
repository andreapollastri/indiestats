<?php

namespace App\Http\Controllers\Api\V1;

use App\Concerns\SiteValidationRules;
use App\Http\Controllers\Controller;
use App\Http\Resources\SiteResource;
use App\Models\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class SiteController extends Controller
{
    use SiteValidationRules;

    /**
     * The sites the token's owner may see: every site for an administrator, the assigned ones for a base user.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.config('api.max_per_page')],
        ]);

        $search = trim((string) $request->query('search', ''));

        $sites = $request->user()->accessibleSitesQuery()
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->orderBy('name')
            ->paginate((int) $request->query('per_page', 50))
            ->withQueryString();

        return SiteResource::collection($sites);
    }

    public function show(Request $request, Site $site): SiteResource
    {
        $this->authorize('view', $site);

        return new SiteResource($site);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Site::class);

        $data = $this->validatedSite($request);

        $site = $request->user()->ownedSites()->create($data);

        return (new SiteResource($site))->response()->setStatusCode(201);
    }

    public function update(Request $request, Site $site): SiteResource
    {
        $this->authorize('update', $site);

        $data = $this->validatedSite($request, partial: $request->isMethod('patch'));

        $site->update($data);

        return new SiteResource($site->refresh());
    }

    public function destroy(Site $site): Response
    {
        $this->authorize('delete', $site);

        $site->delete();

        return response()->noContent();
    }

    /**
     * The same rules as the web form. `allowed_domains` may come as a list or as a comma-separated string.
     *
     * @return array{name?: string, allowed_domains?: string}
     */
    private function validatedSite(Request $request, bool $partial = false): array
    {
        $domains = $request->input('allowed_domains');
        if (is_array($domains)) {
            $request->merge(['allowed_domains' => implode(', ', array_map(fn ($domain): string => trim((string) $domain), $domains))]);
        } elseif (is_string($domains)) {
            $request->merge(['allowed_domains' => trim($domains)]);
        }

        $rules = $this->siteValidationRules();
        if ($partial) {
            // PATCH changes only what it sends.
            $rules = array_map(fn (array $rule): array => ['sometimes', ...$rule], $rules);
        }

        $data = $request->validate($rules, $this->siteValidationMessages());

        if (array_key_exists('allowed_domains', $data) && trim((string) $data['allowed_domains']) === '') {
            throw ValidationException::withMessages(['allowed_domains' => __('Indica almeno un dominio consentito.')]);
        }

        return $data;
    }
}
