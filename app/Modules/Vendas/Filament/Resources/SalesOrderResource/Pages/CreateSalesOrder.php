<?php

namespace App\Modules\Vendas\Filament\Resources\SalesOrderResource\Pages;

use App\Filament\Concerns\HasCadastroFormLayout;
use App\Modules\Core\Models\Company;
use App\Modules\Vendas\Filament\Resources\SalesOrderResource;
use App\Modules\Vendas\Services\SaleService;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

class CreateSalesOrder extends CreateRecord
{
    use HasCadastroFormLayout;

    protected static string $resource = SalesOrderResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Novo Pedido de Venda';
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            SalesOrderResource::getUrl('index') => 'Vendas',
            'Pedido de venda novo',
        ];
    }

    protected function handleRecordCreation(array $data): Model
    {
        $company = Filament::getTenant();

        abort_unless($company instanceof Company, 403);

        return app(SaleService::class)->createOrder($company, $data, auth()->user());
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
