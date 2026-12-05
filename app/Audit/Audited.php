<?php

namespace App\Audit;

use Illuminate\Database\Eloquent\Model;

/**
 * Writes `<table>.created`, `<table>.updated` and `<table>.deleted` to the audit log when a person
 * changes the model. Changes made by the application itself (queue workers, scheduled commands,
 * public endpoints) are not audit events and are left out.
 *
 * Only the attributes that changed are written, without hidden attributes, timestamps and anything
 * named in `audit.hidden`.
 *
 * @mixin Model
 */
trait Audited
{
    public static function bootAudited(): void
    {
        static::created(fn (Model $model) => self::auditChange($model, 'created', $model->getAttributes()));
        static::updated(fn (Model $model) => self::auditChange($model, 'updated', $model->getChanges(), $model->getOriginal()));
        static::deleted(fn (Model $model) => self::auditChange($model, 'deleted', []));
    }

    /**
     * Attributes left out of the audit log on top of the hidden ones.
     *
     * @return list<string>
     */
    public function auditExcept(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $original
     */
    private static function auditChange(Model $model, string $what, array $attributes, array $original = []): void
    {
        if (auth()->user() === null) {
            return;
        }

        $except = [...$model->getHidden(), ...$model->auditExcept(), $model->getCreatedAtColumn(), $model->getUpdatedAtColumn(), 'id'];
        $attributes = array_diff_key($attributes, array_flip(array_filter($except)));

        if ($what === 'updated' && $attributes === []) {
            return;
        }

        $properties = match ($what) {
            'created' => ['attributes' => $attributes],
            'updated' => ['old' => array_intersect_key($original, $attributes), 'attributes' => $attributes],
            default => [],
        };

        Audit::action($model->getTable().'.'.$what, $model, $properties);
    }
}
