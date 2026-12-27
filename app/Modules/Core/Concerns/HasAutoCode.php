<?php

namespace App\Modules\Core\Concerns;

use Illuminate\Database\Eloquent\Model;

trait HasAutoCode
{
    protected static function bootHasAutoCode(): void
    {
        static::saving(function (Model $model): void {
            if (filled($model->getAttribute('code'))) {
                return;
            }

            $prefix = static::AUTO_CODE_PREFIX;
            $companyId = $model->getAttribute('company_id');

            $query = static::withTrashed()
                ->where('company_id', $companyId)
                ->where('code', 'like', $prefix.'-%');

            if ($model->exists) {
                $query->where($model->getKeyName(), '!=', $model->getKey());
            }

            $max = 0;

            foreach ($query->pluck('code') as $code) {
                if (preg_match('/^'.preg_quote($prefix, '/').'-(\d+)$/', (string) $code, $matches) === 1) {
                    $max = max($max, (int) $matches[1]);
                }
            }

            $model->setAttribute('code', sprintf('%s-%04d', $prefix, $max + 1));
        });
    }
}
