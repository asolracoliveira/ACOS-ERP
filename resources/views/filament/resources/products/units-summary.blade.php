@php
    $cards = [
        ['key' => 'available', 'label' => 'Disponíveis', 'value' => $counts['available'] ?? 0, 'variant' => 'active'],
        ['key' => 'in_service', 'label' => 'Em OS', 'value' => $counts['in_service'] ?? 0, 'variant' => ''],
        ['key' => 'sold', 'label' => 'Vendidas', 'value' => $counts['sold'] ?? 0, 'variant' => 'inactive'],
        ['key' => 'unavailable', 'label' => 'Indisponíveis', 'value' => $counts['unavailable'] ?? 0, 'variant' => 'danger'],
    ];
@endphp

<div class="acos-summary-cards" aria-label="Resumo das unidades" style="margin-bottom: 0.75rem;">
    @foreach ($cards as $card)
        <div class="acos-summary-card{{ filled($card['variant'] ?? null) ? ' acos-summary-card--'.$card['variant'] : '' }}">
            <span class="acos-summary-label">{{ $card['label'] }}</span>
            <span class="acos-summary-value" data-unit-summary="{{ $card['key'] }}">{{ $card['value'] }}</span>
        </div>
    @endforeach
</div>
