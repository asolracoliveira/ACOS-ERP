<?php

namespace App\Modules\Estoque\Filament\Concerns;

use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Models\ProductCategory;
use Filament\Facades\Filament;
use Livewire\Attributes\On;

trait ManagesProductCategories
{
    #[On('product-category-selected')]
    public function applyProductCategorySelection(string $categoryId): void
    {
        $tenant = Filament::getTenant();

        if (! $tenant instanceof Company) {
            return;
        }

        $category = ProductCategory::query()
            ->where('company_id', $tenant->getKey())
            ->find($categoryId);

        if (! $category instanceof ProductCategory) {
            return;
        }

        $chain = [];
        $current = $category;
        $guard = 0;

        while ($current instanceof ProductCategory && $guard < 20) {
            $chain[] = $current;

            $current = $current->parent_id !== null
                ? ProductCategory::query()
                    ->where('company_id', $tenant->getKey())
                    ->find($current->parent_id)
                : null;
            $guard++;
        }

        $root = end($chain);

        $this->data['category_id'] = $root instanceof ProductCategory ? $root->getKey() : $category->getKey();
        $this->data['subcategory_id'] = $category->parent_id !== null ? $category->getKey() : null;

        $this->resetValidation(['data.category_id', 'data.subcategory_id']);

        if ($this->getMountedAction() !== null) {
            $this->unmountAction();
        }
    }

    #[On('product-category-manager-close')]
    public function closeProductCategoryManager(): void
    {
        if ($this->getMountedAction() !== null) {
            $this->unmountAction();
        }
    }
}
