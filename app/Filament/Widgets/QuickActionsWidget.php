<?php

namespace App\Filament\Widgets;

use App\Modules\Core\Filament\Resources\CustomerResource;
use App\Modules\Core\Models\Customer;
use App\Modules\Estoque\Filament\Resources\ProductResource;
use App\Modules\Estoque\Models\Product;
use App\Modules\Financeiro\Filament\Pages\FinancialReports;
use App\Modules\Financeiro\Filament\Resources\PayableResource;
use App\Modules\Financeiro\Filament\Resources\ReceivableResource;
use App\Modules\Financeiro\Models\FinancialEntry;
use App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource;
use App\Modules\OrdemServico\Filament\Resources\TicketResource;
use App\Modules\OrdemServico\Models\ServiceOrder;
use App\Modules\OrdemServico\Models\Ticket;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

class QuickActionsWidget extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = -3;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.quick-actions';

    public static function canView(): bool
    {
        return auth()->user() !== null && Filament::getTenant() !== null;
    }

    /**
     * @return array{tiles: list<array{title: string, description: string, icon: string, tone: string, url: string}>}
     */
    protected function getViewData(): array
    {
        $user = auth()->user();

        if ($user === null) {
            return ['tiles' => []];
        }

        $tiles = [];

        if ($user->can('create', Ticket::class)) {
            $tiles[] = $this->tile(
                'Abrir chamado',
                'Registre uma nova solicitação de cliente.',
                'heroicon-o-chat-bubble-left-right',
                'sky',
                TicketResource::getUrl('create'),
            );
        } elseif ($user->can('viewAny', Ticket::class)) {
            $tiles[] = $this->tile(
                'Consultar chamados',
                'Acompanhe chamados abertos e convertidos.',
                'heroicon-o-chat-bubble-left-right',
                'sky',
                TicketResource::getUrl(),
            );
        }

        if ($user->can('create', ServiceOrder::class)) {
            $tiles[] = $this->tile(
                'Nova ordem de serviço',
                'Abra uma OS para atendimento técnico.',
                'heroicon-o-wrench-screwdriver',
                'amber',
                ServiceOrderResource::getUrl('create'),
            );
        } elseif ($user->can('viewAny', ServiceOrder::class)) {
            $tiles[] = $this->tile(
                'Consultar ordens de serviço',
                'Acompanhe o andamento dos atendimentos.',
                'heroicon-o-wrench-screwdriver',
                'amber',
                ServiceOrderResource::getUrl(),
            );
        }

        if ($user->can('create', Customer::class)) {
            $tiles[] = $this->tile(
                'Novo cliente',
                'Cadastre um cliente para atendimento e cobrança.',
                'heroicon-o-user-plus',
                'zinc',
                CustomerResource::getUrl('create'),
            );
        }

        if ($user->can('create', FinancialEntry::class)) {
            $tiles[] = $this->tile(
                'Nova conta a pagar',
                'Registre uma conta a pagar a fornecedores.',
                'heroicon-o-arrow-up-tray',
                'amber',
                PayableResource::getUrl('create'),
            );

            $tiles[] = $this->tile(
                'Nova conta a receber',
                'Registre uma cobrança a receber de clientes.',
                'heroicon-o-arrow-down-tray',
                'emerald',
                ReceivableResource::getUrl('create'),
            );
        }

        if (FinancialReports::canAccess()) {
            $tiles[] = $this->tile(
                'Relatórios financeiros',
                'Analise fluxo, vencimentos e resultado.',
                'heroicon-o-chart-bar',
                'emerald',
                FinancialReports::getUrl(),
            );
        }

        if ($user->can('viewAny', Product::class)) {
            $tiles[] = $this->tile(
                'Catálogo de produtos',
                'Consulte produtos e serviços do estoque.',
                'heroicon-o-cube',
                'zinc',
                ProductResource::getUrl(),
            );
        }

        return ['tiles' => $tiles];
    }

    /**
     * @return array{title: string, description: string, icon: string, tone: string, url: string}
     */
    protected function tile(
        string $title,
        string $description,
        string $icon,
        string $tone,
        string $url,
    ): array {
        return [
            'title' => $title,
            'description' => $description,
            'icon' => $icon,
            'tone' => $tone,
            'url' => $url,
        ];
    }
}
