<?php

namespace App\Modules\Financeiro\Filament\Widgets;

use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Models\FinancialEntry;
use App\Modules\Financeiro\Services\FinancialReportService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FinancialOverviewWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected ?string $heading = 'Resumo financeiro';

    protected ?string $description = 'Contas em aberto e movimentação do mês atual.';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->can('viewAny', FinancialEntry::class);
    }

    protected function getStats(): array
    {
        $company = Filament::getTenant();

        if (! $company instanceof Company) {
            return [];
        }

        $summary = app(FinancialReportService::class)->summary(
            $company,
            CarbonImmutable::today()->startOfMonth(),
            CarbonImmutable::today()->endOfMonth(),
        );

        return [
            Stat::make('A receber em aberto', 'R$ '.Money::formatCents($summary['receivable_open_cents']))
                ->description('Vencidas: R$ '.Money::formatCents($summary['overdue_receivable_cents']))
                ->descriptionColor($summary['overdue_receivable_cents'] > 0 ? 'danger' : 'gray')
                ->icon('heroicon-o-arrow-down-tray'),
            Stat::make('A pagar em aberto', 'R$ '.Money::formatCents($summary['payable_open_cents']))
                ->description('Vencidas: R$ '.Money::formatCents($summary['overdue_payable_cents']))
                ->descriptionColor($summary['overdue_payable_cents'] > 0 ? 'danger' : 'gray')
                ->icon('heroicon-o-arrow-up-tray'),
            Stat::make('Saldo previsto', 'R$ '.Money::formatCents($summary['projected_balance_cents']))
                ->description($summary['open_count'].' lançamento(s) em aberto')
                ->descriptionColor('gray')
                ->icon('heroicon-o-scale'),
            Stat::make('Resultado do mês', 'R$ '.Money::formatCents($summary['net_period_cents']))
                ->description('Recebido R$ '.Money::formatCents($summary['received_period_cents']).' · Pago R$ '.Money::formatCents($summary['paid_period_cents']))
                ->descriptionColor(match (true) {
                    $summary['net_period_cents'] > 0 => 'success',
                    $summary['net_period_cents'] < 0 => 'danger',
                    default => 'gray',
                })
                ->icon('heroicon-o-banknotes'),
        ];
    }
}
