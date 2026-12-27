<?php

namespace App\Modules\Financeiro\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\PaymentMethodType;
use DomainException;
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
        ['name' => 'Dinheiro', 'type' => PaymentMethodType::Cash->value, 'position' => 1],
        ['name' => 'Cartão de Crédito', 'type' => PaymentMethodType::CreditCard->value, 'position' => 2],
        ['name' => 'Cartão de Débito', 'type' => PaymentMethodType::DebitCard->value, 'position' => 3],
        ['name' => 'PIX', 'type' => PaymentMethodType::Pix->value, 'position' => 4],
        ['name' => 'Crediário', 'type' => PaymentMethodType::Other->value, 'position' => 5],
        ['name' => 'Boleto', 'type' => PaymentMethodType::Boleto->value, 'position' => 6],
        ['name' => 'Transferência Bancária', 'type' => PaymentMethodType::BankTransfer->value, 'position' => 7],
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

        static::updating(function (PaymentMethod $method): void {
            if (
                $method->getOriginal('is_system')
                && $method->isDirty(['name', 'type', 'is_system'])
            ) {
                throw new DomainException('Meios de pagamento padrão do sistema não podem ser alterados; apenas ativados ou inativados.');
            }
        });

        static::deleting(function (PaymentMethod $method): void {
            if ($method->is_system) {
                throw new DomainException('Meios de pagamento padrão do sistema não podem ser excluídos; apenas inativados.');
            }
        });

        static::forceDeleting(function (PaymentMethod $method): void {
            if ($method->is_system) {
                throw new DomainException('Meios de pagamento padrão do sistema não podem ser excluídos; apenas inativados.');
            }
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
            'type' => PaymentMethodType::class,
            'is_active' => 'boolean',
            'is_system' => 'boolean',
            'position' => 'integer',
        ];
    }
}
