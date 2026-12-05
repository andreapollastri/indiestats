<?php

namespace Tests\Feature\Admin;

use App\Audit\Audit;
use App\Models\AuditLog;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The audit log: what it records, what it never records, who reads it, and how long it keeps it.
 */
class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_ins_and_failed_attempts_are_recorded_with_where_they_came_from(): void
    {
        User::factory()->create(['email' => 'ada@example.com', 'password' => 'Secret-Passw0rd!']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->withHeader('User-Agent', 'TestBrowser/1.0')
            ->post('/login', ['email' => 'ada@example.com', 'password' => 'wrong']);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->withHeader('User-Agent', 'TestBrowser/1.0')
            ->post('/login', ['email' => 'ada@example.com', 'password' => 'Secret-Passw0rd!']);

        $failed = AuditLog::query()->where('event', 'auth.failed')->sole();
        $this->assertSame('access', $failed->log);
        $this->assertSame('ada@example.com', $failed->subject_label);
        $this->assertSame('203.0.113.9', $failed->ip_address);

        $login = AuditLog::query()->where('event', 'auth.login')->sole();
        $this->assertSame('ada@example.com', $login->actor_label);
        $this->assertSame('TestBrowser/1.0', $login->user_agent);
    }

    public function test_changes_made_by_people_are_recorded_without_secrets(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.com']);
        $site = Site::factory()->create(['user_id' => $admin->id, 'name' => 'Before']);

        $this->actingAs($admin)->put(route('sites.update', $site), ['name' => 'After', 'allowed_domains' => $site->allowed_domains])->assertSessionHasNoErrors();

        $entry = AuditLog::query()->where('event', 'sites.updated')->sole();
        $this->assertSame('actions', $entry->log);
        $this->assertSame('admin@example.com', $entry->actor_label);
        $this->assertSame('After', $entry->properties['attributes']['name']);
        $this->assertSame('Before', $entry->properties['old']['name']);

        Audit::action('test.secret', null, ['password' => 'p', 'client_secret' => 's', 'nested' => ['token' => 't', 'kept' => 'k']]);
        $this->assertSame(['nested' => ['kept' => 'k']], AuditLog::query()->where('event', 'test.secret')->sole()->properties);
    }

    public function test_only_administrators_read_and_export_the_log(): void
    {
        $this->actingAs(User::factory()->base()->create());
        $this->get('/audit-log')->assertForbidden();
        $this->get('/audit-log/export')->assertForbidden();

        $admin = User::factory()->admin()->create(['email' => 'admin@example.com']);
        Audit::access('auth.login', $admin);

        $this->actingAs($admin)->get('/audit-log?log=access')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('audit/index')
            ->has('entries.data', 1)
            ->where('entries.data.0.event', 'auth.login')
            ->where('retentionDays', 365));

        $csv = $this->get('/audit-log/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('auth.login', $csv);
        $this->assertSame(1, AuditLog::query()->where('event', 'audit.exported')->count());
    }

    public function test_a_deleted_account_keeps_its_history_but_not_who_it_was(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.com']);
        $ada = User::factory()->create(['email' => 'ada@example.com']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->post('/login', ['email' => 'ada@example.com', 'password' => 'wrong']);
        Audit::access('auth.login', $ada);

        $this->actingAs($admin)->delete(route('users.destroy', $ada))->assertRedirect();

        $this->assertSame(0, AuditLog::query()->where('actor_label', 'ada@example.com')->orWhere('subject_label', 'ada@example.com')->count());
        $login = AuditLog::query()->where('event', 'auth.login')->sole();
        $this->assertStringStartsWith('Deleted account #', $login->actor_label);
        $this->assertNull($login->ip_address);
        $deleted = AuditLog::query()->where('event', 'users.deleted')->sole();
        $this->assertSame('admin@example.com', $deleted->actor_label);
        $this->assertSame($login->actor_label, $deleted->subject_label);
    }

    public function test_addresses_can_be_kept_shortened_and_old_entries_are_pruned(): void
    {
        config(['audit.mask_ip' => true]);
        $this->assertSame('203.0.113.0', Audit::address('203.0.113.9'));
        $this->assertSame('2001:db8:85a3::', Audit::address('2001:db8:85a3:8d3:1319:8a2e:370:7348'));

        Audit::access('auth.login', User::factory()->create());
        $this->travel(400)->days();
        Audit::access('auth.logout', User::factory()->create());

        $this->artisan('model:prune', ['--model' => [AuditLog::class]])->assertSuccessful();

        $this->assertSame(['auth.logout'], AuditLog::query()->pluck('event')->all());
    }
}
