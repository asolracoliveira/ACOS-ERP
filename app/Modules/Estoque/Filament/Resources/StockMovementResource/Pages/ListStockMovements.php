<?php

namespace App\Modules\Estoque\Filament\Resources\StockMovementResource\Pages;

use App\Modules\Estoque\Enums\ProductType;
use App\Modules\Estoque\Filament\Resources\StockMovementResource;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\Warehouse;
use App\Modules\Estoque\Services\Stock\StockMovementService;
use Filament\Actions;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListStockMovements extends ListRecords
{
    protected static string $resource = StockMovementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('balance')
                ->label('Consultar saldo')
                ->icon('heroicon-o-calculator')
                ->schema([
                    Forms\Components\Select::make('warehouse_id')
                        ->label('Armazém')
                        ->options(fn (): array => Warehouse::query()
                            ->where('company_id', Filament::getTenant()?->getKey())
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->required(),
                    Forms\Components\Select::make('product_id')
                        ->label('Produto')
                        ->options(fn (): array => Product::query()
                            ->where('company_id', Filament::getTenant()?->getKey())
                            ->where('type', ProductType::Product->value)
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (Product $product): array => [
                                $product->getKey() => "{$product->sku} — {$product->name}",
                            ])
                            ->all())
                        ->searchable()
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $companyId = Filament::getTenant()?->getKey();

                    $product = Product::query()
                        ->where('company_id', $companyId)
                        ->findOrFail($data['product_id']);

                    $warehouse = Warehouse::query()
                        ->where('company_id', $companyId)
                        ->findOrFail($data['warehouse_id']);

                    $balance = app(StockMovementService::class)->balance($product, $warehouse);

                    Notification::make()
                        ->title('Saldo atual')
                        ->body(sprintf(
                            '%s em %s: %s %s',
                            $product->name,
                            $warehouse->name,
                            number_format($balance, 3, ',', '.'),
                            $product->unit,
                        ))
                        ->success()
                        ->send();
                }),
            Actions\CreateAction::make(),
        ];
    }
}
