<?php

namespace App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource\RelationManagers;

use App\Filament\Support\MoneyInput;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\Service;
use App\Modules\OrdemServico\Enums\ServiceOrderItemType;
use App\Modules\OrdemServico\Enums\ServiceOrderStatus;
use App\Modules\OrdemServico\Models\ServiceOrder;
use App\Modules\OrdemServico\Models\ServiceOrderItem;
use App\Modules\OrdemServico\Services\ServiceOrderService;
use App\Support\Money;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return 'Itens da OS';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('type')
                    ->label('Tipo')
                    ->options(ServiceOrderItemType::options())
                    ->default(ServiceOrderItemType::Service->value)
                    ->required()
                    ->live()
                    ->native(false)
                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                        if ($state === ServiceOrderItemType::Product->value) {
                            $set('service_id', null);
                        } else {
                            $set('product_id', null);
                        }
                    }),
                Forms\Components\Select::make('product_id')
                    ->label('Produto (opcional)')
                    ->options(fn (Get $get): array => Product::query()
                        ->where('company_id', Filament::getTenant()?->getKey())
                        ->where(function (Builder $query) use ($get): void {
                            $query->where('is_active', true);

                            if (filled($get('product_id'))) {
                                $query->orWhereKey($get('product_id'));
                            }
                        })
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(fn (Product $product): array => [
                            $product->getKey() => "{$product->sku} — {$product->name}",
                        ])
                        ->all())
                    ->searchable()
                    ->native(false)
                    ->nullable()
                    ->live()
                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                        if (blank($state)) {
                            return;
                        }

                        $product = Product::query()
                            ->where('company_id', Filament::getTenant()?->getKey())
                            ->find($state);

                        if (! $product instanceof Product) {
                            return;
                        }

                        $set('description', $product->name);
                        $set('unit_price_cents', Money::inputCents((int) $product->getRawOriginal('price_cents')));
                        $set('unit_cost_cents', Money::inputCents((int) $product->getRawOriginal('cost_cents')));
                        $set('service_id', null);
                    })
                    ->visible(fn (Get $get): bool => $get('type') === ServiceOrderItemType::Product->value),
                Forms\Components\Select::make('service_id')
                    ->label('Serviço (opcional)')
                    ->options(fn (Get $get): array => Service::query()
                        ->where('company_id', Filament::getTenant()?->getKey())
                        ->where(function (Builder $query) use ($get): void {
                            $query->where('is_active', true);

                            if (filled($get('service_id'))) {
                                $query->orWhereKey($get('service_id'));
                            }
                        })
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(fn (Service $service): array => [
                            $service->getKey() => "{$service->code} — {$service->name}",
                        ])
                        ->all())
                    ->searchable()
                    ->native(false)
                    ->nullable()
                    ->live()
                    ->visible(fn (Get $get): bool => $get('type') === ServiceOrderItemType::Service->value)
                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                        if (blank($state)) {
                            return;
                        }

                        $service = Service::query()
                            ->where('company_id', Filament::getTenant()?->getKey())
                            ->find($state);

                        if (! $service instanceof Service) {
                            return;
                        }

                        $set('description', $service->name);
                        $set('unit_price_cents', Money::inputCents((int) $service->getRawOriginal('price_cents')));
                        $set('unit_cost_cents', Money::inputCents((int) $service->getRawOriginal('cost_cents')));
                        $set('product_id', null);
                    }),
                Forms\Components\TextInput::make('description')
                    ->label('Descrição')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('quantity')
                    ->label('Quantidade')
                    ->numeric()
                    ->step('0.001')
                    ->minValue(0.001)
                    ->default(1)
                    ->required(),
                MoneyInput::make('unit_price_cents', 'Valor unitário')
                    ->required(),
                MoneyInput::make('unit_cost_cents', 'Custo unitário (opcional)')
                    ->default(0),
            ])
            ->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (?ServiceOrderItemType $state): string => $state?->label() ?? '—')
                    ->color(fn (?ServiceOrderItemType $state): string => $state === ServiceOrderItemType::Product ? 'info' : 'warning'),
                Tables\Columns\TextColumn::make('product.sku')
                    ->label('Código')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('description')
                    ->label('Descrição')
                    ->wrap(),
                Tables\Columns\TextColumn::make('quantity')
                    ->label('Quantidade')
                    ->numeric(decimalPlaces: 3),
                Tables\Columns\TextColumn::make('unit_price_cents')
                    ->label('Valor unitário')
                    ->money('BRL', divideBy: 100),
                Tables\Columns\TextColumn::make('subtotal_cents')
                    ->label('Subtotal')
                    ->money('BRL', divideBy: 100),
                Tables\Columns\TextColumn::make('unit_cost_cents')
                    ->label('Custo unitário')
                    ->money('BRL', divideBy: 100)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                CreateAction::make()
                    ->visible(fn (): bool => $this->canEditItems())
                    ->using(function (array $data): ServiceOrderItem {
                        return app(ServiceOrderService::class)->addItem($this->order(), $data, auth()->user());
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (ServiceOrderItem $record): bool => $this->canEditItems())
                    ->using(function (ServiceOrderItem $record, array $data): ServiceOrderItem {
                        return app(ServiceOrderService::class)->updateItem($record, $data, auth()->user());
                    }),
                DeleteAction::make()
                    ->visible(fn (ServiceOrderItem $record): bool => $this->canEditItems())
                    ->using(function (ServiceOrderItem $record): bool {
                        app(ServiceOrderService::class)->removeItem($record, auth()->user());

                        return true;
                    }),
            ]);
    }

    protected function order(): ServiceOrder
    {
        /** @var ServiceOrder $order */
        $order = $this->getOwnerRecord();

        return $order;
    }

    protected function canEditItems(): bool
    {
        $order = $this->order();

        return (bool) auth()->user()?->can('update', $order)
            && ! in_array($order->status, [
                ServiceOrderStatus::Completed,
                ServiceOrderStatus::Delivered,
                ServiceOrderStatus::Cancelled,
            ], true);
    }
}
