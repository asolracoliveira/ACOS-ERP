<div>
    @if ($product === null)
        <p style="font-size: 14px; color: #52525b;">
            Salve o produto primeiro para gerenciar a composição de produtos e variações.
        </p>
    @else
        @livewire('product-composition-manager', [
            'companyId' => $product->company_id,
            'productId' => $product->getKey(),
        ], key('product-composition-manager-'.$product->getKey()))
    @endif
</div>
