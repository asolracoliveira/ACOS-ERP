<?php

namespace App\Modules\Estoque\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Core\Models\Company;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable([
    'company_id',
    'name',
    'code',
    'location',
    'is_active',
])]
class Warehouse extends Model
{
    use Auditable, BelongsToCompany, HasUuids, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Stock movements recorded for this warehouse.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Garante os armazéns padrão Matriz e Filial para a empresa.
     */
    public static function ensureDefaults(Company $company): void
    {
        foreach (['MATRIZ' => 'Matriz', 'FILIAL' => 'Filial'] as $code => $name) {
            $exists = DB::table('warehouses')
                ->where('company_id', $company->getKey())
                ->where('code', $code)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('warehouses')->insert([
                'id' => (string) Str::uuid7(),
                'company_id' => $company->getKey(),
                'name' => $name,
                'code' => $code,
                'location' => null,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
