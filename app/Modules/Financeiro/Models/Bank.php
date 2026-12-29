<?php

namespace App\Modules\Financeiro\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Financeiro\Enums\BankInstitution;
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
    'ispb',
    'name',
    'legal_name',
    'logo',
    'institution',
    'is_active',
])]
class Bank extends Model
{
    use Auditable, HasUuids, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution' => BankInstitution::class,
            'is_active' => 'boolean',
        ];
    }

    public function financialAccounts(): HasMany
    {
        return $this->hasMany(FinancialAccount::class);
    }

    public function bankConnections(): HasMany
    {
        return $this->hasMany(BankConnection::class);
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
            if ($word === '' || in_array(Str::lower($word), ['banco', 'do', 'da', 'de', 'e'], true)) {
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

        return $letters !== '' ? $letters : 'BK';
    }

    /**
     * Rótulo HTML (logo + nome) para selects e listas de bancos.
     */
    public function selectLabel(int $size = 50): string
    {
        return '<span style="display:inline-flex;align-items:center;gap:12px;min-width:0;max-width:100%;vertical-align:middle">'
            .$this->logoHtml($size)
            .'<span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">'.e($this->name).'</span>'
            .'</span>';
    }

    /**
     * Opções para selects: somente bancos ativos (inclui o banco atual mesmo se inativo na edição).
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

        return $query->get(['id', 'name', 'logo', 'code'])
            ->mapWithKeys(fn (self $bank): array => [$bank->getKey() => $bank->selectLabel()])
            ->all();
    }
}
