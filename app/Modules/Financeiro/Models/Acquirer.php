<?php

namespace App\Modules\Financeiro\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\AnticipationMode;
use App\Modules\Financeiro\Enums\CardPaymentMethod;
use App\Modules\Financeiro\Enums\SettlementPlan;
use App\Modules\Vendas\Models\Sale;
use App\Modules\Vendas\Models\SalesOrder;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'company_id',
    'acquirer_brand_id',
    'code',
    'name',
    'csv_alias',
    'is_active',
    'allows_installments',
    'max_installments',
    'repayment_days',
    'settlement_plan',
    'anticipation_mode',
])]
class Acquirer extends Model
{
    use Auditable, BelongsToCompany, HasUuids, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (Acquirer $acquirer): void {
            $acquirer->max_installments = max(1, (int) ($acquirer->max_installments ?: 1));
            $acquirer->repayment_days = max(1, (int) ($acquirer->repayment_days ?: 1));
            $acquirer->settlement_plan = $acquirer->settlement_plan ?: SettlementPlan::PerInstallment->value;
            $acquirer->anticipation_mode = $acquirer->anticipation_mode ?: AnticipationMode::Included->value;

            if (! $acquirer->allows_installments) {
                $acquirer->max_installments = 1;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'allows_installments' => 'boolean',
            'max_installments' => 'integer',
            'repayment_days' => 'integer',
            'settlement_plan' => SettlementPlan::class,
            'anticipation_mode' => AnticipationMode::class,
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(AcquirerBrand::class, 'acquirer_brand_id')->withTrashed();
    }

    public function cardReconciliations(): HasMany
    {
        return $this->hasMany(CardReconciliation::class);
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function cardBrands(): BelongsToMany
    {
        return $this->belongsToMany(CardBrand::class, 'acquirer_card_brand')
            ->withTimestamps()
            ->orderBy('card_brands.name');
    }

    public function settlementPlan(): SettlementPlan
    {
        return $this->settlement_plan instanceof SettlementPlan
            ? $this->settlement_plan
            : (SettlementPlan::tryFrom((string) $this->settlement_plan) ?? SettlementPlan::PerInstallment);
    }

    public function anticipationMode(): AnticipationMode
    {
        return $this->anticipation_mode instanceof AnticipationMode
            ? $this->anticipation_mode
            : (AnticipationMode::tryFrom((string) $this->anticipation_mode) ?? AnticipationMode::Included);
    }

    public function fees(): HasMany
    {
        return $this->hasMany(AcquirerFee::class)->orderBy('card_type')->orderBy('installment_from')->orderBy('installment_to');
    }

    public function feeFor(CardPaymentMethod $cardType, int $installments, CardBrand|string|null $cardBrand = null): ?AcquirerFee
    {
        $installments = max(1, $installments);

        if ($installments > $this->max_installments || ($installments > 1 && ! $this->allows_installments)) {
            return null;
        }

        $fees = $this->relationLoaded('fees') ? $this->fees : $this->fees()->get();
        $fees->loadMissing('cardBrands');

        $matching = $fees->filter(fn (AcquirerFee $fee): bool => $fee->is_active
            && $fee->card_type === $cardType
            && $installments >= $fee->installment_from
            && $installments <= $fee->installment_to);

        $brandId = $cardBrand instanceof CardBrand ? $cardBrand->getKey() : $cardBrand;

        if (filled($brandId)) {
            $brandFee = $matching->first(fn (AcquirerFee $fee): bool => $fee->cardBrands->contains('id', $brandId));

            if ($brandFee !== null) {
                return $brandFee;
            }
        }

        return $matching->first(fn (AcquirerFee $fee): bool => $fee->cardBrands->isEmpty());
    }

    public function logoUrl(): ?string
    {
        return $this->brand?->logoUrl();
    }

    public function logoHtml(int $size = 50): string
    {
        $url = $this->logoUrl();

        if ($url !== null) {
            return '<img src="'.e($url).'" alt="" width="'.$size.'" height="'.$size.'" style="width:'.$size.'px;height:'.$size.'px;flex-shrink:0;object-fit:contain;border-radius:4px;background:#fff">';
        }

        $fontSize = max(9, (int) round($size * 0.42));

        return '<span aria-hidden="true" style="display:inline-flex;align-items:center;justify-content:center;width:'.$size.'px;height:'.$size.'px;flex-shrink:0;border-radius:4px;background:#e4e4e7;color:#52525b;font-size:'.$fontSize.'px;font-weight:600;line-height:1">'.e($this->initials()).'</span>';
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', Str::ascii(trim((string) $this->name))) ?: [];
        $letters = '';

        foreach ($words as $word) {
            if ($word === '' || in_array(Str::lower($word), ['do', 'da', 'de', 'e'], true)) {
                continue;
            }

            $letters .= Str::upper($word[0]);

            if (mb_strlen($letters) >= 2) {
                break;
            }
        }

        if ($letters === '') {
            $letters = mb_substr(Str::upper(Str::ascii((string) $this->name)), 0, 2);
        }

        return $letters !== '' ? $letters : 'AD';
    }

    /**
     * Rótulo HTML (logo + nome exibido) para selects e listas de adquirentes da empresa.
     */
    public function selectLabel(int $size = 50): string
    {
        return '<span style="display:inline-flex;align-items:center;gap:12px;min-width:0;max-width:100%;vertical-align:middle">'
            .$this->logoHtml($size)
            .'<span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">'.e($this->name).'</span>'
            .'</span>';
    }

    /**
     * Opções para selects: somente adquirentes ativos da empresa (inclui o atual mesmo se inativo na edição).
     *
     * @return array<string, string>
     */
    public static function activeOptions(?self $include = null, ?Company $company = null): array
    {
        $companyId = $company?->getKey() ?? $include?->company_id ?? Filament::getTenant()?->getKey();

        if (blank($companyId)) {
            return [];
        }

        $query = static::query()
            ->where('company_id', $companyId)
            ->with('brand')
            ->orderBy('name');

        if ($include !== null) {
            $includeId = $include->getKey();

            $query->where(function (Builder $query) use ($includeId): void {
                $query->where('is_active', true)->orWhereKey($includeId);
            });
        } else {
            $query->where('is_active', true);
        }

        return $query->get(['id', 'company_id', 'acquirer_brand_id', 'name', 'code', 'is_active'])
            ->mapWithKeys(fn (self $acquirer): array => [$acquirer->getKey() => $acquirer->selectLabel()])
            ->all();
    }
}
