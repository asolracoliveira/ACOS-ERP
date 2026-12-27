<x-filament-widgets::widget>
    <section class="acos-card acos-quick-actions" aria-labelledby="acos-quick-actions-title">
        <header class="acos-card-header">
            <div>
                <p class="acos-eyebrow">Atalhos</p>
                <h2 id="acos-quick-actions-title" class="acos-card-title">Ações rápidas</h2>
                <p class="acos-card-description">Acesso direto às tarefas mais comuns da sua rotina.</p>
            </div>
        </header>

        @if (count($tiles) > 0)
            <div class="acos-quick-actions-grid">
                @foreach ($tiles as $tile)
                    <a href="{{ $tile['url'] }}" class="acos-quick-action">
                        <span class="acos-quick-action-icon acos-quick-action-icon--{{ $tile['tone'] }}" aria-hidden="true">
                            <x-filament::icon :icon="$tile['icon']" />
                        </span>
                        <span class="acos-quick-action-body">
                            <span class="acos-quick-action-title">{{ $tile['title'] }}</span>
                            <span class="acos-quick-action-description">{{ $tile['description'] }}</span>
                        </span>
                        <x-filament::icon
                            icon="heroicon-o-arrow-right"
                            class="acos-quick-action-arrow"
                            aria-hidden="true"
                        />
                    </a>
                @endforeach
            </div>
        @else
            <p class="acos-empty" style="margin: 1.25rem;">Nenhum atalho disponível para o seu perfil.</p>
        @endif
    </section>
</x-filament-widgets::widget>
