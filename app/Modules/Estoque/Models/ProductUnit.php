<?php

namespace App\Modules\Estoque\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Core\Models\Company;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'name',
    'is_active',
])]
class ProductUnit extends Model
{
    use Auditable, BelongsToCompany, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ProductUnit $unit): void {
            $unit->name = static::normalizeName((string) $unit->name);
        });
    }

    public static function normalizeName(string $name): string
    {
        return mb_substr(mb_strtolower(trim($name)), 0, 10);
    }

    /**
     * @return list<string>
     */
    public static function defaults(): array
    {
        return ['un', 'kg', 'g', 'l', 'ml', 'cx', 'pc', 'm', 'm²', 'm³', 'dz', 'par'];
    }

    public static function ensureDefaults(Company $company): void
    {
        foreach (static::defaults() as $name) {
            $unit = static::withTrashed()->firstOrCreate(
                ['company_id' => $company->getKey(), 'name' => $name],
                ['is_active' => true],
            );

            if ($unit->trashed()) {
                $unit->restore();
            }
        }
    }

    /**
     * @return array<string, string>
     */
    public static function optionsForCompany(string $companyId): array
    {
        return static::query()
            ->where('company_id', $companyId)
            ->orderBy('name')
            ->pluck('name', 'name')
            ->mapWithKeys(fn (string $name): array => [$name => mb_strtoupper($name)])
            ->all();
    }
}
