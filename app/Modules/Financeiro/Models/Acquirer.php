<?php

namespace App\Modules\Financeiro\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Financeiro\Enums\CardPaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'code',
    'name',
    'logo',
    'is_active',
    'allows_installments',
    'max_installments',
    'repayment_days',
    'brands',
])]
class Acquirer extends Model
{
    use Auditable, HasUuids, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (Acquirer $acquirer): void {
            $acquirer->max_installments = max(1, (int) ($acquirer->max_installments ?: 1));
            $acquirer->repayment_days = max(1, (int) ($acquirer->repayment_days ?: 30));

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
            'brands' => 'array',
        ];
    }

    public function cardReconciliations(): HasMany
    {
        return $this->hasMany(CardReconciliation::class);
    }

    public function fees(): HasMany
    {
        return $this->hasMany(AcquirerFee::class)->orderBy('card_type')->orderBy('installment_from')->orderBy('installment_to');
    }

    public function feeFor(CardPaymentMethod $cardType, int $installments): ?AcquirerFee
    {
        $installments = max(1, $installments);

        if ($installments > $this->max_installments || ($installments > 1 && ! $this->allows_installments)) {
            return null;
        }

        $fees = $this->relationLoaded('fees') ? $this->fees : $this->fees()->get();

        return $fees->first(fn (AcquirerFee $fee): bool => $fee->is_active
            && $fee->card_type === $cardType
            && $installments >= $fee->installment_from
            && $installments <= $fee->installment_to);
    }

    public function logoUrl(): ?string
    {
        if (blank($this->logo)) {
            return null;
        }

        if (Str::startsWith($this->logo, ['http://', 'https://', '/'])) {
            return $this->logo;
        }

        if (Str::startsWith($this->logo, 'images/')) {
            return asset($this->logo);
        }

        return Storage::disk('public')->url($this->logo);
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
     * Rótulo HTML (logo + nome) para selects e listas de adquirentes.
     */
    public function selectLabel(int $size = 50): string
    {
        return '<span style="display:inline-flex;align-items:center;gap:12px;min-width:0;max-width:100%;vertical-align:middle">'
            .$this->logoHtml($size)
            .'<span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">'.e($this->name).'</span>'
            .'</span>';
    }

    /**
     * Opções para selects: somente adquirentes ativos (inclui o atual mesmo se inativo na edição).
     *
     * @return array<string, string>
     */
    public static function activeOptions(?self $include = null): array
    {
        $query = static::query()->orderBy('name');

        if ($include !== null) {
            $includeId = $include->getKey();

            $query->where(function (Builder $query) use ($includeId): void {
                $query->where('is_active', true)->orWhereKey($includeId);
            });
        } else {
            $query->where('is_active', true);
        }

        return $query->get(['id', 'name', 'logo'])
            ->mapWithKeys(fn (self $acquirer): array => [$acquirer->getKey() => $acquirer->selectLabel()])
            ->all();
    }
}
