<?php

namespace App\Modules\Estoque\Livewire;

use App\Modules\Estoque\Enums\ProductKind;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\ProductKitItem;
use App\Modules\Estoque\Models\ProductVariation;
use App\Support\Money;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ProductCompositionManager extends Component
{
    public string $companyId;

    public string $productId;

    public string $kind = 'simple';

    public bool $creatingVariation = false;

    public ?string $editingVariationId = null;

    public string $variationName = '';

    public string $variationCode = '';

    public string $variationBarcode = '';

    public string $variationCost = '0,00';

    public string $variationPrice = '0,00';

    public bool $variationActive = true;

    public bool $addingKitItem = false;

    public ?string $editingKitItemId = null;

    public string $kitProductId = '';

    public string $kitQuantity = '1';

    public function mount(string $companyId, string $productId): void
    {
        $this->companyId = $companyId;
        $this->productId = $productId;

        $product = $this->product();

        if ($product instanceof Product) {
            $this->kind = $product->kind?->value ?? ProductKind::Simple->value;
        }
    }

    public function startCreateVariation(): void
    {
        $this->resetVariationForm();
        $this->creatingVariation = true;
    }

    public function startEditVariation(string $variationId): void
    {
        $variation = ProductVariation::query()
            ->where('company_id', $this->companyId)
            ->where('product_id', $this->productId)
            ->find($variationId);

        if (! $variation instanceof ProductVariation) {
            return;
        }

        $this->resetErrorBag();
        $this->creatingVariation = false;
        $this->editingVariationId = $variation->getKey();
        $this->variationName = $variation->name;
        $this->variationCode = $variation->code;
        $this->variationBarcode = (string) ($variation->barcode ?? '');
        $this->variationCost = Money::formatCents((int) $variation->getRawOriginal('cost_cents'));
        $this->variationPrice = Money::formatCents((int) $variation->getRawOriginal('price_cents'));
        $this->variationActive = (bool) $variation->is_active;
    }

    public function cancelVariationForm(): void
    {
        $this->resetVariationForm();
    }

    public function saveVariation(): void
    {
        $this->validate(
            [
                'variationName' => ['required', 'string', 'max:255'],
                'variationCode' => ['nullable', 'string', 'regex:/^\\d{4,}$/'],
                'variationBarcode' => ['nullable', 'string', 'max:255'],
                'variationCost' => ['nullable', 'string', 'max:30'],
                'variationPrice' => ['nullable', 'string', 'max:30'],
                'variationActive' => ['boolean'],
            ],
            [
                'variationName.required' => 'Informe o nome da variação.',
                'variationCode.regex' => 'O código deve conter somente números, com pelo menos 4 dígitos (ex.: 0001).',
            ],
            ['variationName' => 'variação', 'variationCode' => 'código'],
        );

        $product = $this->product();

        if (! $product instanceof Product) {
            return;
        }

        $code = trim($this->variationCode);

        if ($code === '') {
            $code = $this->nextVariationCode();
        }

        $duplicate = ProductVariation::withTrashed()
            ->where('product_id', $this->productId)
            ->where('code', $code)
            ->when($this->editingVariationId !== null, fn ($query) => $query->where('id', '!=', $this->editingVariationId))
            ->exists();

        if ($duplicate) {
            $this->addError('variationCode', 'Já existe uma variação com este código.');

            return;
        }

        $data = [
            'name' => trim($this->variationName),
            'code' => $code,
            'barcode' => filled($this->variationBarcode) ? trim($this->variationBarcode) : null,
            'cost_cents' => round(Money::toCents($this->variationCost) / 100, 2),
            'price_cents' => round(Money::toCents($this->variationPrice) / 100, 2),
            'is_active' => $this->variationActive,
        ];

        if ($this->editingVariationId !== null) {
            $variation = ProductVariation::query()
                ->where('company_id', $this->companyId)
                ->where('product_id', $this->productId)
                ->find($this->editingVariationId);

            if (! $variation instanceof ProductVariation) {
                $this->resetVariationForm();

                return;
            }

            $variation->update($data);

            Notification::make()->title('Variação atualizada')->success()->send();
        } else {
            ProductVariation::create([
                'company_id' => $this->companyId,
                'product_id' => $this->productId,
                ...$data,
            ]);

            Notification::make()->title('Variação adicionada')->success()->send();
        }

        $this->resetVariationForm();
    }

    public function deleteVariation(string $variationId): void
    {
        $variation = ProductVariation::query()
            ->where('company_id', $this->companyId)
            ->where('product_id', $this->productId)
            ->find($variationId);

        if (! $variation instanceof ProductVariation) {
            return;
        }

        $variation->delete();

        if ($this->editingVariationId === $variationId) {
            $this->resetVariationForm();
        }

        Notification::make()->title('Variação excluída')->success()->send();
    }

    public function startAddKitItem(): void
    {
        $this->resetKitForm();
        $this->addingKitItem = true;
    }

    public function startEditKitItem(string $itemId): void
    {
        $item = ProductKitItem::query()
            ->where('company_id', $this->companyId)
            ->where('product_id', $this->productId)
            ->find($itemId);

        if (! $item instanceof ProductKitItem) {
            return;
        }

        $this->resetErrorBag();
        $this->addingKitItem = false;
        $this->editingKitItemId = $item->getKey();
        $this->kitProductId = $item->component_product_id;
        $this->kitQuantity = rtrim(rtrim(number_format((float) $item->quantity, 3, ',', ''), '0'), ',') ?: '1';
    }

    public function cancelKitForm(): void
    {
        $this->resetKitForm();
    }

    public function saveKitItem(): void
    {
        $this->validate(
            [
                'kitProductId' => ['required', 'string'],
                'kitQuantity' => ['required', 'numeric', 'min:0.001'],
            ],
            [
                'kitProductId.required' => 'Selecione o produto componente.',
                'kitQuantity.required' => 'Informe a quantidade.',
                'kitQuantity.min' => 'A quantidade deve ser maior que zero.',
            ],
            ['kitProductId' => 'produto', 'kitQuantity' => 'quantidade'],
        );

        $component = Product::query()
            ->where('company_id', $this->companyId)
            ->find($this->kitProductId);

        if (! $component instanceof Product) {
            $this->addError('kitProductId', 'Selecione um produto válido desta empresa.');

            return;
        }

        if ($component->getKey() === $this->productId) {
            $this->addError('kitProductId', 'Um kit não pode conter ele mesmo.');

            return;
        }

        $duplicate = ProductKitItem::query()
            ->where('product_id', $this->productId)
            ->where('component_product_id', $component->getKey())
            ->when($this->editingKitItemId !== null, fn ($query) => $query->where('id', '!=', $this->editingKitItemId))
            ->exists();

        if ($duplicate) {
            $this->addError('kitProductId', 'Este produto já está adicionado ao kit.');

            return;
        }

        $quantity = round((float) str_replace(',', '.', $this->kitQuantity), 3);

        if ($this->editingKitItemId !== null) {
            $item = ProductKitItem::query()
                ->where('company_id', $this->companyId)
                ->where('product_id', $this->productId)
                ->find($this->editingKitItemId);

            if (! $item instanceof ProductKitItem) {
                $this->resetKitForm();

                return;
            }

            $item->update([
                'component_product_id' => $component->getKey(),
                'quantity' => $quantity,
            ]);

            Notification::make()->title('Item do kit atualizado')->success()->send();
        } else {
            ProductKitItem::create([
                'company_id' => $this->companyId,
                'product_id' => $this->productId,
                'component_product_id' => $component->getKey(),
                'quantity' => $quantity,
            ]);

            Notification::make()->title('Produto adicionado ao kit')->success()->send();
        }

        $this->resetKitForm();
    }

    public function deleteKitItem(string $itemId): void
    {
        $item = ProductKitItem::query()
            ->where('company_id', $this->companyId)
            ->where('product_id', $this->productId)
            ->find($itemId);

        if (! $item instanceof ProductKitItem) {
            return;
        }

        $item->delete();

        if ($this->editingKitItemId === $itemId) {
            $this->resetKitForm();
        }

        Notification::make()->title('Item removido do kit')->success()->send();
    }

    public function render(): View
    {
        $product = $this->product();

        return view('livewire.product-composition-manager', [
            'product' => $product,
            'kindLabel' => $product?->kind?->label() ?? '',
            'variations' => $product instanceof Product
                ? ProductVariation::query()
                    ->where('company_id', $this->companyId)
                    ->where('product_id', $this->productId)
                    ->orderBy('code')
                    ->get()
                : collect(),
            'kitItems' => $product instanceof Product
                ? ProductKitItem::query()
                    ->with('component')
                    ->where('company_id', $this->companyId)
                    ->where('product_id', $this->productId)
                    ->get()
                : collect(),
            'componentOptions' => Product::query()
                ->where('company_id', $this->companyId)
                ->where('id', '!=', $this->productId)
                ->orderBy('name')
                ->get()
                ->mapWithKeys(fn (Product $item): array => [
                    $item->getKey() => "{$item->sku} — {$item->name}",
                ])
                ->all(),
        ]);
    }

    protected function product(): ?Product
    {
        return Product::query()
            ->where('company_id', $this->companyId)
            ->find($this->productId);
    }

    protected function resetVariationForm(): void
    {
        $this->creatingVariation = false;
        $this->editingVariationId = null;
        $this->variationName = '';
        $this->variationCode = '';
        $this->variationBarcode = '';
        $this->variationCost = '0,00';
        $this->variationPrice = '0,00';
        $this->variationActive = true;
        $this->resetErrorBag();
    }

    protected function resetKitForm(): void
    {
        $this->addingKitItem = false;
        $this->editingKitItemId = null;
        $this->kitProductId = '';
        $this->kitQuantity = '1';
        $this->resetErrorBag();
    }

    protected function nextVariationCode(): string
    {
        $max = 0;

        foreach (ProductVariation::withTrashed()
            ->where('product_id', $this->productId)
            ->pluck('code') as $code) {
            if (ctype_digit((string) $code)) {
                $max = max($max, (int) $code);
            }
        }

        return sprintf('%04d', $max + 1);
    }
}
