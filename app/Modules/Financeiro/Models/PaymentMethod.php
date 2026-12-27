<?php

namespace App\Modules\Financeiro\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Core\Models\Company;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable([
    'company_id',
    'name',
    'type',
    'is_active',
    'is_system',
    'position',
])]
class PaymentMethod extends Model
{
    use Auditable, BelongsToCompany, HasUuids, SoftDeletes;

    /**
     * Meios de pagamento padrão criados automaticamente para cada empresa.
     *
     * @var list<array{name: string, type: string, position: int}>
     */
    public const SYSTEM_DEFAULTS = [
        ['name' => 'Dinheiro', 'type' => 'Dinheiro', 'position' => 1],
        ['name' => 'Cartão de Crédito', 'type' => 'Cartão de Crédito', 'position' => 2],
        ['name' => 'Cartão de Débito', 'type' => 'Cartão de Débito', 'position' => 3],
        ['name' => 'PIX', 'type' => 'PIX', 'position' => 4],
        ['name' => 'Crediário', 'type' => 'Crediário', 'position' => 5],
        ['name' => 'Boleto', 'type' => 'Boleto', 'position' => 6],
        ['name' => 'Transferência Bancária', 'type' => 'Transferência Bancária', 'position' => 7],
    ];

    /**
     * Tipos padrão sugeridos para os meios de pagamento.
     *
     * @var list<string>
     */
    public const DEFAULT_TYPES = [
        'Dinheiro',
        'PIX',
        'Cartão de Crédito',
        'Cartão de Débito',
        'Transferência Bancária',
        'Boleto',
        'Crediário',
        'Vale Refeição',
        'Vale Alimentação',
    ];

    protected static function booted(): void
    {
        static::creating(function (PaymentMethod $method): void {
            if ((int) $method->position > 0) {
                return;
            }

            $method->position = ((int) static::withTrashed()
                ->where('company_id', $method->company_id)
                ->max('position')) + 1;
        });

    }

    /**
     * Garante os meios de pagamento padrão do sistema para uma empresa.
     */
    public static function ensureSystemDefaults(Company $company): void
    {
        $now = now();

        foreach (self::SYSTEM_DEFAULTS as $default) {
            $existing = DB::table('payment_methods')
                ->where('company_id', $company->getKey())
                ->where('name', $default['name'])
                ->first(['id', 'is_system', 'deleted_at']);

            if ($existing) {
                if (! $existing->is_system || $existing->deleted_at !== null) {
                    DB::table('payment_methods')
                        ->where('id', $existing->id)
                        ->update([
                            'is_system' => true,
                            'deleted_at' => null,
                            'updated_at' => $now,
                        ]);
                }

                continue;
            }

            DB::table('payment_methods')->insert([
                'id' => (string) Str::uuid7(),
                'company_id' => $company->getKey(),
                'name' => $default['name'],
                'type' => $default['type'],
                'is_active' => true,
                'is_system' => true,
                'position' => $default['position'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Tipos sugeridos/filtrados: padrões + tipos já cadastrados pela empresa.
     *
     * @return array<string, string>
     */
    public static function typeOptions(Company $company): array
    {
        $existing = DB::table('payment_methods')
            ->where('company_id', $company->getKey())
            ->whereNotNull('type')
            ->where('type', '!=', '')
            ->distinct()
            ->pluck('type')
            ->all();

        $custom = collect($existing)
            ->reject(fn (string $type): bool => in_array($type, self::DEFAULT_TYPES, true))
            ->sort()
            ->values();

        $types = collect(self::DEFAULT_TYPES)
            ->merge($custom)
            ->unique()
            ->values();

        return $types->mapWithKeys(fn (string $type): array => [$type => $type])->all();
    }

    /**
     * Opções de meios de pagamento ordenadas pela posição configurada na lista.
     *
     * @return array<string, string>
     */
    public static function orderedOptions(Company $company, bool $onlyActive = true): array
    {
        $query = static::query()->where('company_id', $company->getKey());

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        return $query
            ->orderBy('position')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_system' => 'boolean',
            'position' => 'integer',
        ];
    }
}
