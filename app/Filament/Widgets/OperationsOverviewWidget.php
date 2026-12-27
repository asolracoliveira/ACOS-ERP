<?php

namespace App\Filament\Widgets;

use App\Modules\Core\Models\Company;
use App\Modules\OrdemServico\Enums\ServiceOrderFinancialStatus;
use App\Modules\OrdemServico\Enums\ServiceOrderStatus;
use App\Modules\OrdemServico\Enums\TicketStatus;
use App\Modules\OrdemServico\Models\ServiceOrder;
use App\Modules\OrdemServico\Models\Ticket;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OperationsOverviewWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = -2;

    protected ?string $heading = 'Operação';

    protected ?string $description = 'Chamados e ordens de serviço em andamento na empresa.';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null
            && ($user->can('viewAny', Ticket::class) || $user->can('viewAny', ServiceOrder::class));
    }

    protected function getStats(): array
    {
        $company = Filament::getTenant();

        if (! $company instanceof Company) {
            return [];
        }

        $activeTicketStatuses = [
            TicketStatus::Open,
            TicketStatus::Triage,
            TicketStatus::WaitingCustomer,
            TicketStatus::Scheduled,
        ];

        $ticketQuery = Ticket::query()->where('company_id', $company->getKey());
        $orderQuery = ServiceOrder::query()->where('company_id', $company->getKey());

        $activeTickets = (clone $ticketQuery)
            ->whereIn('status', array_map(fn (TicketStatus $status): string => $status->value, $activeTicketStatuses))
            ->count();
        $openTickets = (clone $ticketQuery)
            ->where('status', TicketStatus::Open->value)
            ->count();

        $ordersInProgress = (clone $orderQuery)
            ->where('status', ServiceOrderStatus::InProgress->value)
            ->count();
        $ordersOpen = (clone $orderQuery)
            ->whereIn('status', [ServiceOrderStatus::Draft->value, ServiceOrderStatus::Open->value])
            ->count();
        $waitingOrders = (clone $orderQuery)
            ->whereIn('status', [
                ServiceOrderStatus::WaitingCustomer->value,
                ServiceOrderStatus::WaitingPart->value,
            ])
            ->count();
        $ordersToBill = (clone $orderQuery)
            ->whereIn('status', [
                ServiceOrderStatus::Completed->value,
                ServiceOrderStatus::Delivered->value,
            ])
            ->where('financial_status', ServiceOrderFinancialStatus::Pending->value)
            ->where('total_cents', '>', 0)
            ->count();

        return [
            Stat::make('Chamados ativos', (string) $activeTickets)
                ->description('Aguardando atendimento: '.$openTickets)
                ->descriptionColor($openTickets > 0 ? 'info' : 'gray')
                ->icon('heroicon-o-chat-bubble-left-right'),
            Stat::make('OS em andamento', (string) $ordersInProgress)
                ->description('Abertas sem início: '.$ordersOpen)
                ->descriptionColor('gray')
                ->icon('heroicon-o-wrench-screwdriver'),
            Stat::make('Pendências externas', (string) $waitingOrders)
                ->description('Aguardando cliente ou peça')
                ->descriptionColor('gray')
                ->icon('heroicon-o-clock'),
            Stat::make('OS a faturar', (string) $ordersToBill)
                ->description('Concluídas sem cobrança')
                ->descriptionColor($ordersToBill > 0 ? 'warning' : 'gray')
                ->icon('heroicon-o-banknotes'),
        ];
    }
}
