<?php

namespace App\Modules\Estoque\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'parent_id',
    'position',
    'name',
    'is_active',
])]
class ProductCategory extends Model
{
    use Auditable, BelongsToCompany, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id')->withTrashed();
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('name');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    public static function nextPosition(string $companyId, ?string $parentId): int
    {
        $query = static::query()
            ->where('company_id', $companyId);

        if ($parentId === null) {
            $query->whereNull('parent_id');
        } else {
            $query->where('parent_id', $parentId);
        }

        return ((int) $query->max('position')) + 1;
    }

    public function isDescendantOf(string $ancestorId): bool
    {
        $current = $this;
        $guard = 0;

        while ($current->parent_id !== null && $guard < 20) {
            if ((string) $current->parent_id === $ancestorId) {
                return true;
            }

            $parent = static::query()
                ->where('company_id', $current->company_id)
                ->find($current->parent_id);

            if (! $parent instanceof self) {
                return false;
            }

            $current = $parent;
            $guard++;
        }

        return false;
    }

    /**
     * Opções de todas as subcategorias descendentes de uma categoria raiz, com recuo visual.
     *
     * @return array<string, string>
     */
    public static function descendantOptions(string $companyId, string $rootId): array
    {
        $categories = static::query()
            ->where('company_id', $companyId)
            ->orderBy('position')
            ->orderBy('name')
            ->get();

        $byParent = $categories->groupBy(fn (self $category): string => $category->parent_id ?? '__root');
        $options = [];

        $walk = function (string $parentId, int $depth) use (&$walk, &$options, $byParent): void {
            foreach ($byParent->get($parentId, collect()) as $category) {
                $options[$category->getKey()] = str_repeat('— ', max(0, $depth - 1)).$category->name;
                $walk($category->getKey(), $depth + 1);
            }
        };

        $walk($rootId, 1);

        return $options;
    }
}
