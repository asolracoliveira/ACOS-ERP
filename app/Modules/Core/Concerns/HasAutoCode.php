<?php

namespace App\Modules\Core\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

trait HasAutoCode
{
    protected static function bootHasAutoCode(): void
    {
        static::saving(function (Model $model): void {
            if (filled($model->getAttribute('code'))) {
                return;
            }

            $companyId = $model->getAttribute('company_id');

            $query = static::withTrashed()
                ->where('company_id', $companyId);

            if ($model->exists) {
                $query->where($model->getKeyName(), '!=', $model->getKey());
            }

            $max = 0;

            foreach ($query->pluck('code') as $code) {
                if (ctype_digit((string) $code)) {
                    $max = max($max, (int) $code);
                }
            }

            $model->setAttribute('code', sprintf('%04d', $max + 1));
        });
    }

    /**
     * Normaliza o código para somente dígitos, no padrão 0001.
     */
    protected function code(): Attribute
    {
        return Attribute::make(
            set: function (?string $value): ?string {
                if (blank($value)) {
                    return null;
                }

                $digits = preg_replace('/\D+/', '', $value) ?? '';

                if ($digits === '') {
                    return null;
                }

                return str_pad(ltrim($digits, '0') ?: '0', 4, '0', STR_PAD_LEFT);
            },
        );
    }
}
