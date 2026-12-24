<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class MoneyCast implements CastsAttributes
{
    /**
     * Transforma o valor do banco (centavos) para decimal (ex: 54035 -> 540.35)
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): float
    {
        return round(floatval($value) / 100, precision: 2);
    }

    /**
     * Transforma o valor decimal (ex: 540.35) para centavos (54035) antes de salvar
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): int
    {
        return (int) round(floatval($value) * 100);
    }
}