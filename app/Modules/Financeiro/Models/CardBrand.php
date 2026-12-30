<?php

namespace App\Modules\Financeiro\Models;

use App\Modules\Core\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'code',
    'name',
    'logo',
    'is_active',
])]
class CardBrand extends Model
{
    use Auditable, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function acquirers(): BelongsToMany
    {
        return $this->belongsToMany(Acquirer::class, 'acquirer_card_brand')->withTimestamps();
    }

    public function acquirerFees(): BelongsToMany
    {
        return $this->belongsToMany(AcquirerFee::class, 'acquirer_fee_card_brand')->withTimestamps();
    }

    /**
     * @return array<string, string>
     */
    public static function activeOptions(?self $include = null): array
    {
        $query = static::query()->orderBy('code')->orderBy('name');

        if ($include !== null) {
            $includeId = $include->getKey();

            $query->withTrashed()->where(function (Builder $query) use ($includeId): void {
                $query->where(function (Builder $query): void {
                    $query->where('is_active', true)->whereNull('deleted_at');
                })->orWhereKey($includeId);
            });
        } else {
            $query->where('is_active', true);
        }

        return $query->get()
            ->mapWithKeys(fn (self $brand): array => [$brand->getKey() => $brand->selectLabel(24)])
            ->all();
    }

    public function displayLabel(): string
    {
        return filled($this->code) ? "{$this->code} — {$this->name}" : $this->name;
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
        $padding = $size >= 40 ? 2 : 1;
        $radius = $size >= 40 ? 6 : 4;
        $boxStyle = 'box-sizing:border-box;width:'.$size.'px;height:'.$size.'px;flex-shrink:0;border:1px solid #e4e4e7;border-radius:'.$radius.'px;background:#fff;';

        if ($url !== null) {
            return '<img src="'.e($url).'" alt="" width="'.$size.'" height="'.$size.'" style="'.$boxStyle.'object-fit:contain;padding:'.$padding.'px">';
        }

        $fontSize = max(9, (int) round($size * 0.42));

        return '<span aria-hidden="true" style="'.$boxStyle.'display:inline-flex;align-items:center;justify-content:center;background:#e4e4e7;color:#52525b;font-size:'.$fontSize.'px;font-weight:600;line-height:1">'.e($this->initials()).'</span>';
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

        return $letters !== '' ? $letters : 'BD';
    }

    public function selectLabel(int $size = 24): string
    {
        return '<span style="display:inline-flex;align-items:center;gap:8px;min-width:0;max-width:100%;vertical-align:middle">'
            .$this->logoHtml($size)
            .'<span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">'.e($this->displayLabel()).'</span>'
            .'</span>';
    }
}
