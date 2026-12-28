<?php

namespace App\Modules\Financeiro\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\AccountType;
use App\Modules\Financeiro\Support\DefaultChartOfAccounts;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable([
    'company_id',
    'parent_id',
    'code',
    'name',
    'type',
    'allows_posting',
    'is_active',
])]
class ChartOfAccount extends Model
{
    use Auditable, BelongsToCompany, HasUuids, SoftDeletes;

    /**
     * Garante o plano de contas padrão (Modelo B) para uma empresa.
     *
     * Empresas que já possuem contas ativas (plano próprio) são preservadas.
     * A inserção usa o query builder para não passar pela auditoria/model events
     * e ocorre em blocos, respeitando a hierarquia pai → filho.
     */
    public static function ensureDefaultPlan(Company $company): void
    {
        $hasActiveAccounts = DB::table('chart_of_accounts')
            ->where('company_id', $company->getKey())
            ->whereNull('deleted_at')
            ->exists();

        if ($hasActiveAccounts) {
            return;
        }

        $ids = DB::table('chart_of_accounts')
            ->where('company_id', $company->getKey())
            ->pluck('id', 'code')
            ->all();

        $now = now();
        $rows = [];

        foreach (DefaultChartOfAccounts::all() as $account) {
            $code = $account['code'];

            if (isset($ids[$code])) {
                continue;
            }

            $id = (string) Str::uuid7();
            $parentCode = $account['parent_code'];

            $rows[] = [
                'id' => $id,
                'company_id' => $company->getKey(),
                'parent_id' => $parentCode !== null ? ($ids[$parentCode] ?? null) : null,
                'code' => $code,
                'name' => $account['name'],
                'type' => $account['type']->value,
                'allows_posting' => $account['allows_posting'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $ids[$code] = $id;
        }

        foreach (array_chunk($rows, 40) as $chunk) {
            DB::table('chart_of_accounts')->insert($chunk);
        }
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AccountType::class,
            'allows_posting' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Parent account in the hierarchy.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Child accounts.
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}
