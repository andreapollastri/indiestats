<?php

namespace App\Audit;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

/**
 * Writes the audit log.
 *
 * `access()` is for signing in and the ways of doing it, `action()` for changes people make. An entry
 * never holds a secret (see `config/audit.php`), and writing one never breaks what is being done:
 * a failure is reported and the request goes on.
 */
final class Audit
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public static function access(string $event, ?Model $user = null, array $properties = []): void
    {
        self::write(AuditLog::ACCESS, $event, $user, $user, $properties);
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    public static function action(string $event, ?Model $subject = null, array $properties = [], ?Model $actor = null): void
    {
        $actor ??= auth()->user();

        self::write(AuditLog::ACTIONS, $event, $subject, $actor instanceof Model ? $actor : null, $properties);
    }

    /**
     * A readable name for a model: what a person would recognise it by.
     */
    public static function label(?Model $model): ?string
    {
        if ($model === null) {
            return null;
        }

        foreach (['email', 'name', 'title', 'slug', 'url', 'host'] as $attribute) {
            $value = $model->getAttribute($attribute);

            if (is_string($value) && $value !== '') {
                return mb_substr($value, 0, 255);
            }
        }

        return class_basename($model).' #'.$model->getKey();
    }

    /**
     * The properties without anything secret: keys named in `audit.hidden` are dropped at any depth.
     *
     * @param  array<array-key, mixed>  $properties
     * @return array<array-key, mixed>
     */
    public static function scrub(array $properties): array
    {
        $hidden = array_map(Str::lower(...), (array) config('audit.hidden', []));
        $clean = [];

        foreach ($properties as $key => $value) {
            if (is_string($key) && in_array(Str::lower($key), $hidden, true)) {
                continue;
            }

            $clean[$key] = is_array($value) ? self::scrub($value) : (is_string($value) ? mb_substr($value, 0, 2000) : $value);
        }

        return $clean;
    }

    /**
     * The address as it is kept: whole, or shortened when `AUDIT_MASK_IP` is on.
     */
    public static function address(?string $ip): ?string
    {
        if ($ip === null || $ip === '' || ! config('audit.mask_ip')) {
            return $ip;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return preg_replace('/\.\d+$/', '.0', $ip);
        }

        $packed = @inet_pton($ip);

        if ($packed === false) {
            return null;
        }

        // An IPv6 address keeps its first 48 bits: the network, not the device.
        return inet_ntop(substr($packed, 0, 6).str_repeat("\0", 10)) ?: null;
    }

    /**
     * After an account is deleted, its entries keep what happened but no longer say who it was: the
     * name and email become a pseudonym (the same in every language), and the address and browser are
     * removed (GDPR, art. 17).
     * Returns the pseudonym.
     */
    public static function forget(Model $person): string
    {
        $id = (string) $person->getKey();
        $alias = 'Deleted account #'.substr(hash_hmac('sha256', $person::class.'|'.$id, (string) config('app.key')), 0, 10);
        $email = $person->getAttribute('email');
        $blank = ['ip_address' => null, 'user_agent' => null];

        AuditLog::query()->where('actor_id', $id)->update(['actor_label' => $alias] + $blank);
        AuditLog::query()->where('subject_type', $person::class)->where('subject_id', $id)->update(['subject_label' => $alias, 'properties' => null] + $blank);

        if (is_string($email) && $email !== '') {
            // Failed attempts name the address that was typed, even when it matched no account at the time.
            AuditLog::query()->whereNull('subject_id')->where('subject_label', $email)->update(['subject_label' => $alias, 'properties' => null] + $blank);
        }

        return $alias;
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private static function write(string $log, string $event, ?Model $subject, ?Model $actor, array $properties): void
    {
        if (! config('audit.enabled', true)) {
            return;
        }

        try {
            $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();
            $subjectLabel = self::label($subject);

            // An attempt for an account that does not exist names the address that was typed, nothing more.
            if ($subject === null && isset($properties['email']) && is_string($properties['email'])) {
                $subjectLabel = mb_substr($properties['email'], 0, 255);
            }

            AuditLog::query()->create([
                'log' => $log,
                'event' => mb_substr($event, 0, 80),
                'actor_id' => $actor === null ? null : (string) $actor->getKey(),
                'actor_label' => self::label($actor),
                'subject_type' => $subject === null ? null : $subject::class,
                'subject_id' => $subject === null ? null : (string) $subject->getKey(),
                'subject_label' => $subjectLabel,
                'properties' => ($clean = self::scrub($properties)) === [] ? null : $clean,
                'ip_address' => $request instanceof Request ? self::address($request->ip()) : null,
                'user_agent' => $request instanceof Request && config('audit.store_user_agent', true)
                    ? (mb_substr((string) $request->userAgent(), 0, 512) ?: null)
                    : null,
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
