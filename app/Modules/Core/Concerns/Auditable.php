<?php

namespace App\Modules\Core\Concerns;

use App\Modules\Core\Services\AuditService;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    /**
     * Register audit listeners for the model.
     */
    public static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            app(AuditService::class)->log('created', $model, [
                'new' => static::auditableAttributes($model),
            ]);
        });

        static::updated(function (Model $model): void {
            $changes = $model->getChanges();

            if ($changes === []) {
                return;
            }

            $old = [];
            $new = [];

            foreach (array_keys($changes) as $key) {
                $old[$key] = $model->getRawOriginal($key);
                $new[$key] = $model->getAttributes()[$key] ?? null;
            }

            app(AuditService::class)->log('updated', $model, [
                'old' => $old,
                'new' => $new,
            ]);
        });

        static::deleted(function (Model $model): void {
            app(AuditService::class)->log('deleted', $model, [
                'old' => static::auditableAttributes($model),
            ]);
        });
    }

    /**
     * Model attributes without hidden fields.
     *
     * @return array<string, mixed>
     */
    protected static function auditableAttributes(Model $model): array
    {
        return array_diff_key(
            $model->getAttributes(),
            array_flip($model->getHidden()),
        );
    }
}
