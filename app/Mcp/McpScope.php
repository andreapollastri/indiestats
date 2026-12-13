<?php

namespace App\Mcp;

use App\Api\TokenAbility;
use App\Models\Site;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Who is calling the MCP server and what they reach: the sites of the token's owner, narrowed by
 * the token (a token can be limited to one site) and by the endpoint (/mcp/sites/{key} is bound to
 * that site). Every tool goes through here, so none reads past it.
 */
final class McpScope
{
    private ?Site $bound = null;

    /**
     * Bind this request to one site: the tools then work on it without being told which.
     * Null unbinds it again.
     */
    public function bind(?Site $site): void
    {
        $this->bound = $site;
    }

    public function bound(): ?Site
    {
        return $this->bound;
    }

    public function user(): User
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            throw new AuthenticationException('Authentication required: send a personal access token of IndieStats as a Bearer token.');
        }

        return $user;
    }

    /**
     * The sites this request may read.
     *
     * @return Builder<Site>
     */
    public function sites(): Builder
    {
        return $this->user()->accessibleSitesQuery()
            ->when($this->bound, fn (Builder $query) => $query->whereKey($this->bound->id));
    }

    /**
     * Changing things (a new goal) takes a token that may manage sites and goals.
     */
    public function canWrite(): bool
    {
        $token = auth()->user()?->currentAccessToken();

        return $token === null || $token->can(TokenAbility::SitesWrite);
    }

    /**
     * The site a tool was asked about: the bound one, the one named (its key, or its exact name
     * or one of its domains), or the only one there is.
     */
    public function site(mixed $reference = null): Site
    {
        $reference = is_string($reference) ? trim($reference) : '';

        if ($this->bound) {
            if ($reference !== '' && ! $this->matches($this->bound, $reference)) {
                throw ValidationException::withMessages([
                    'site' => "This connection is bound to the site \"{$this->bound->name}\": leave `site` out, or connect to another endpoint for a different site.",
                ]);
            }

            return $this->bound;
        }

        if ($reference === '') {
            $sites = $this->sites()->limit(2)->get();

            if ($sites->count() === 1) {
                return $sites->first();
            }

            throw ValidationException::withMessages([
                'site' => $sites->isEmpty()
                    ? 'This token reaches no site.'
                    : 'Say which site: pass `site` with a key from list-sites.',
            ]);
        }

        $site = Str::isUuid($reference)
            ? $this->sites()->where('public_key', $reference)->first()
            : $this->byName($reference);

        if (! $site) {
            throw ValidationException::withMessages([
                'site' => "No site \"{$reference}\" within reach of this token. Call list-sites and pass one of its keys.",
            ]);
        }

        return $site;
    }

    private function matches(Site $site, string $reference): bool
    {
        $reference = mb_strtolower($reference);

        return $site->public_key === $reference
            || mb_strtolower($site->name) === $reference
            || in_array($reference, $this->domains($site), true);
    }

    private function byName(string $reference): ?Site
    {
        $matches = $this->sites()->get()->filter(fn (Site $site): bool => $this->matches($site, $reference));

        return $matches->count() === 1 ? $matches->first() : null;
    }

    /**
     * @return list<string>
     */
    private function domains(Site $site): array
    {
        return array_values(array_filter(array_map(
            fn (string $domain): string => mb_strtolower(trim($domain)),
            explode(',', (string) $site->allowed_domains),
        )));
    }
}
