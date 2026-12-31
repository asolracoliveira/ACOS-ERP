<?php

namespace App\Modules\Estoque\Livewire;

use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\ProductCategory;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class ProductCategoryManager extends Component
{
    public string $companyId;

    public ?string $selectedId = null;

    public bool $creatingRoot = false;

    public string $newRootName = '';

    public ?string $addingChildTo = null;

    public string $newChildName = '';

    public ?string $editingId = null;

    public string $editingName = '';

    /**
     * @var array<int, string>
     */
    public array $collapsed = [];

    public function mount(string $companyId, ?string $selectedId = null): void
    {
        $this->companyId = $companyId;

        if (filled($selectedId) && $this->categoryForCompany($selectedId) instanceof ProductCategory) {
            $this->selectedId = $selectedId;
        }
    }

    /**
     * @return list<array{id: string, name: string, parent_id: ?string, depth: int, children: array<int, mixed>}>
     */
    public function tree(): array
    {
        $categories = ProductCategory::query()
            ->where('company_id', $this->companyId)
            ->orderBy('position')
            ->orderBy('name')
            ->get();

        $byParent = $categories->groupBy(fn (ProductCategory $category): string => $category->parent_id ?? '__root');

        $build = function (string $parentKey, int $depth) use (&$build, $byParent): array {
            $nodes = [];

            foreach ($byParent->get($parentKey, collect()) as $category) {
                $nodes[] = [
                    'id' => $category->getKey(),
                    'name' => $category->name,
                    'parent_id' => $category->parent_id,
                    'depth' => $depth,
                    'children' => $depth < 4 ? $build($category->getKey(), $depth + 1) : [],
                ];
            }

            return $nodes;
        };

        return $build('__root', 1);
    }

    public function startCreateRoot(): void
    {
        $this->resetInline();
        $this->creatingRoot = true;
        $this->newRootName = '';
    }

    public function cancelInline(): void
    {
        $this->resetInline();
    }

    public function createRoot(): void
    {
        $this->validate(
            ['newRootName' => ['required', 'string', 'max:255']],
            [
                'newRootName.required' => 'Informe o nome da categoria.',
                'newRootName.max' => 'O nome deve ter no máximo 255 caracteres.',
            ],
            ['newRootName' => 'nome'],
        );

        $name = trim($this->newRootName);

        if ($this->siblingNameExists(null, $name)) {
            Notification::make()
                ->title('Já existe uma categoria com este nome.')
                ->danger()
                ->send();

            return;
        }

        $category = ProductCategory::create([
            'company_id' => $this->companyId,
            'parent_id' => null,
            'position' => ProductCategory::nextPosition($this->companyId, null),
            'name' => $name,
            'is_active' => true,
        ]);

        $this->selectedId = $category->getKey();
        $this->resetInline();

        Notification::make()
            ->title('Categoria criada')
            ->success()
            ->send();
    }

    public function startAddChild(string $parentId): void
    {
        $parent = $this->categoryForCompany($parentId);

        if (! $parent instanceof ProductCategory) {
            return;
        }

        if ($this->depthOf($parent) >= 4) {
            Notification::make()
                ->title('Limite de 4 níveis atingido')
                ->body('Não é possível criar subcategorias abaixo do 4º nível.')
                ->warning()
                ->send();

            return;
        }

        $this->resetInline();
        $this->addingChildTo = $parentId;
        $this->newChildName = '';
        $this->expandAncestors($parentId);
    }

    public function createChild(): void
    {
        $this->validate(
            ['newChildName' => ['required', 'string', 'max:255']],
            [
                'newChildName.required' => 'Informe o nome da subcategoria.',
                'newChildName.max' => 'O nome deve ter no máximo 255 caracteres.',
            ],
            ['newChildName' => 'nome'],
        );

        $parent = $this->addingChildTo ? $this->categoryForCompany($this->addingChildTo) : null;

        if (! $parent instanceof ProductCategory) {
            $this->resetInline();

            return;
        }

        if ($this->depthOf($parent) >= 4) {
            Notification::make()
                ->title('Limite de 4 níveis atingido')
                ->warning()
                ->send();

            $this->resetInline();

            return;
        }

        $name = trim($this->newChildName);

        if ($this->siblingNameExists($parent->getKey(), $name)) {
            Notification::make()
                ->title('Já existe uma subcategoria com este nome neste nível.')
                ->danger()
                ->send();

            return;
        }

        $child = ProductCategory::create([
            'company_id' => $this->companyId,
            'parent_id' => $parent->getKey(),
            'position' => ProductCategory::nextPosition($this->companyId, $parent->getKey()),
            'name' => $name,
            'is_active' => true,
        ]);

        $this->selectedId = $child->getKey();
        $this->expandAncestors($parent->getKey());
        $this->resetInline();

        Notification::make()
            ->title('Subcategoria criada')
            ->success()
            ->send();
    }

    public function startEdit(string $categoryId): void
    {
        $category = $this->categoryForCompany($categoryId);

        if (! $category instanceof ProductCategory) {
            return;
        }

        $this->resetInline();
        $this->editingId = $categoryId;
        $this->editingName = $category->name;
    }

    public function saveEdit(): void
    {
        $this->validate(
            ['editingName' => ['required', 'string', 'max:255']],
            [
                'editingName.required' => 'Informe o nome da categoria.',
                'editingName.max' => 'O nome deve ter no máximo 255 caracteres.',
            ],
            ['editingName' => 'nome'],
        );

        $category = $this->editingId ? $this->categoryForCompany($this->editingId) : null;

        if (! $category instanceof ProductCategory) {
            $this->resetInline();

            return;
        }

        $name = trim($this->editingName);

        if ($this->siblingNameExists($category->parent_id, $name, $category->getKey())) {
            Notification::make()
                ->title('Já existe uma categoria com este nome neste nível.')
                ->danger()
                ->send();

            return;
        }

        $category->update(['name' => $name]);

        $this->resetInline();

        Notification::make()
            ->title('Categoria atualizada')
            ->success()
            ->send();
    }

    public function deleteCategory(string $categoryId): void
    {
        $category = $this->categoryForCompany($categoryId);

        if (! $category instanceof ProductCategory) {
            return;
        }

        if ($category->children()->exists()) {
            Notification::make()
                ->title('Não é possível excluir esta categoria')
                ->body('Ela possui subcategorias. Exclua ou mova as subcategorias primeiro.')
                ->danger()
                ->send();

            return;
        }

        $inUse = Product::withTrashed()
            ->where('company_id', $this->companyId)
            ->where(function ($query) use ($category): void {
                $query->where('category_id', $category->getKey())
                    ->orWhere('subcategory_id', $category->getKey());
            })
            ->exists();

        if ($inUse) {
            Notification::make()
                ->title('Não é possível excluir esta categoria')
                ->body('Ela está vinculada a produtos.')
                ->danger()
                ->send();

            return;
        }

        $category->delete();

        if ($this->selectedId === $categoryId) {
            $this->selectedId = null;
        }

        $this->resetInline();

        Notification::make()
            ->title('Categoria excluída')
            ->success()
            ->send();
    }

    public function selectCategory(string $categoryId): void
    {
        if ($this->categoryForCompany($categoryId) instanceof ProductCategory) {
            $this->selectedId = $categoryId;
        }
    }

    public function confirmSelection(): void
    {
        if (blank($this->selectedId)) {
            Notification::make()
                ->title('Selecione uma categoria.')
                ->warning()
                ->send();

            return;
        }

        $this->dispatch('product-category-selected', categoryId: $this->selectedId);
    }

    public function closeManager(): void
    {
        $this->dispatch('product-category-manager-close');
    }

    public function toggleCollapse(string $categoryId): void
    {
        if (in_array($categoryId, $this->collapsed, true)) {
            $this->collapsed = array_values(array_diff($this->collapsed, [$categoryId]));
        } else {
            $this->collapsed[] = $categoryId;
        }
    }

    public function toggleAllLevels(): void
    {
        $parentIds = ProductCategory::query()
            ->where('company_id', $this->companyId)
            ->whereNotNull('parent_id')
            ->pluck('parent_id')
            ->unique()
            ->values()
            ->all();

        $this->collapsed = $this->collapsed === [] ? $parentIds : [];
    }

    /**
     * @param  array<int, string>  $orderedIds
     */
    public function reorderCategory(string $categoryId, ?string $parentId, array $orderedIds): void
    {
        $newParentId = filled($parentId) ? (string) $parentId : null;
        $category = $this->categoryForCompany($categoryId);

        if (! $category instanceof ProductCategory) {
            return;
        }

        if ($newParentId === $categoryId) {
            $this->notifyMoveBlocked('Uma categoria não pode ficar dentro de si mesma.');

            return;
        }

        $newParent = null;

        if ($newParentId !== null) {
            $newParent = $this->categoryForCompany($newParentId);

            if (! $newParent instanceof ProductCategory) {
                return;
            }

            $cursor = $newParent;
            $guard = 0;

            while ($cursor instanceof ProductCategory && $guard < 20) {
                if ($cursor->getKey() === $category->getKey()) {
                    $this->notifyMoveBlocked('Não é possível mover uma categoria para dentro de uma subcategoria dela.');

                    return;
                }

                $cursor = $cursor->parent_id !== null ? $this->categoryForCompany($cursor->parent_id) : null;
                $guard++;
            }
        }

        $newDepth = $newParent instanceof ProductCategory ? $this->depthOf($newParent) + 1 : 1;
        $height = $this->heightOf($category);

        if ($newDepth + $height > 4) {
            $this->notifyMoveBlocked('Limite de 4 níveis atingido. A categoria (com suas subcategorias) não cabe neste nível.');

            return;
        }

        $oldParentId = $category->parent_id;
        $ids = array_values(array_filter(
            array_map('strval', $orderedIds),
            fn (string $id): bool => $id !== '',
        ));

        if (! in_array($categoryId, $ids, true)) {
            $ids[] = $categoryId;
        }

        DB::transaction(function () use ($categoryId, $oldParentId, $newParentId, $ids): void {
            foreach ($ids as $index => $id) {
                $node = $this->categoryForCompany($id);

                if (! $node instanceof ProductCategory) {
                    continue;
                }

                $node->update([
                    'parent_id' => $newParentId,
                    'position' => $index + 1,
                ]);
            }

            if ($oldParentId !== $newParentId) {
                $siblings = ProductCategory::query()
                    ->where('company_id', $this->companyId)
                    ->when($oldParentId === null, fn ($query) => $query->whereNull('parent_id'), fn ($query) => $query->where('parent_id', $oldParentId))
                    ->orderBy('position')
                    ->orderBy('name')
                    ->get();

                foreach ($siblings as $index => $sibling) {
                    if ($sibling->getKey() === $categoryId) {
                        continue;
                    }

                    $sibling->update(['position' => $index + 1]);
                }
            }
        });
    }

    public function render(): View
    {
        return view('livewire.product-category-manager', [
            'tree' => $this->tree(),
        ]);
    }

    protected function resetInline(): void
    {
        $this->creatingRoot = false;
        $this->newRootName = '';
        $this->addingChildTo = null;
        $this->newChildName = '';
        $this->editingId = null;
        $this->editingName = '';
        $this->resetValidation();
    }

    protected function categoryForCompany(string $categoryId): ?ProductCategory
    {
        return ProductCategory::query()
            ->where('company_id', $this->companyId)
            ->find($categoryId);
    }

    protected function depthOf(ProductCategory $category): int
    {
        $depth = 1;
        $current = $category;
        $guard = 0;

        while ($current->parent_id !== null && $guard < 20) {
            $parent = $this->categoryForCompany($current->parent_id);

            if (! $parent instanceof ProductCategory) {
                break;
            }

            $depth++;
            $current = $parent;
            $guard++;
        }

        return $depth;
    }

    protected function heightOf(ProductCategory $category): int
    {
        $children = ProductCategory::query()
            ->where('company_id', $this->companyId)
            ->where('parent_id', $category->getKey())
            ->get();

        if ($children->isEmpty()) {
            return 0;
        }

        $max = 0;

        foreach ($children as $child) {
            $max = max($max, $this->heightOf($child));
        }

        return 1 + $max;
    }

    protected function siblingNameExists(?string $parentId, string $name, ?string $ignoreId = null): bool
    {
        $query = ProductCategory::query()
            ->where('company_id', $this->companyId)
            ->where('name', $name);

        if ($parentId === null) {
            $query->whereNull('parent_id');
        } else {
            $query->where('parent_id', $parentId);
        }

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }

    protected function expandAncestors(string $categoryId): void
    {
        $current = $this->categoryForCompany($categoryId);
        $guard = 0;

        while ($current instanceof ProductCategory && $guard < 20) {
            $this->collapsed = array_values(array_diff($this->collapsed, [$current->getKey()]));
            $current = $current->parent_id !== null ? $this->categoryForCompany($current->parent_id) : null;
            $guard++;
        }
    }

    protected function notifyMoveBlocked(string $message): void
    {
        Notification::make()
            ->title('Movimentação não permitida')
            ->body($message)
            ->warning()
            ->send();
    }
}
