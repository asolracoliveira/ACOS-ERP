<?php

namespace App\Modules\OrdemServico\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Filament\Support\MoneyInput;
use App\Modules\Core\Models\Customer;
use App\Modules\Financeiro\Enums\AccountType;
use App\Modules\Financeiro\Models\ChartOfAccount;
use App\Modules\OrdemServico\Enums\Priority;
use App\Modules\OrdemServico\Enums\ServiceOrderFinancialStatus;
use App\Modules\OrdemServico\Enums\ServiceOrderStatus;
use App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource\Pages;
use App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource\RelationManagers\AttachmentsRelationManager;
use App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource\RelationManagers\ItemsRelationManager;
use App\Modules\OrdemServico\Models\ServiceOrder;
use App\Modules\OrdemServico\Models\Ticket;
use App\Modules\OrdemServico\Services\ServiceOrderService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class ServiceOrderResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = ServiceOrder::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static string|\UnitEnum|null $navigationGroup = 'Atendimento';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Ordem de serviço';

    protected static ?string $pluralModelLabel = 'Ordens de serviço';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Abertura e cliente')
                    ->schema([
                        Forms\Components\Select::make('customer_id')
                            ->label('Cliente')
                            ->options(fn (): array => Customer::query()
                                ->where('company_id', Filament::getTenant()?->getKey())
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('ticket_id')
                            ->label('Chamado de origem (opcional)')
                            ->options(fn (): array => Ticket::query()
                                ->where('company_id', Filament::getTenant()?->getKey())
                                ->orderByDesc('number')
                                ->get()
                                ->mapWithKeys(fn (Ticket $ticket): array => [
                                    $ticket->getKey() => sprintf('#%04d — %s', $ticket->number, $ticket->title),
                                ])
                                ->all())
                            ->searchable()
                            ->nullable()
                            ->native(false),
                        Forms\Components\Select::make('technician_id')
                            ->label('Técnico responsável')
                            ->options(fn (): array => TicketResource::technicianOptions())
                            ->searchable()
                            ->nullable()
                            ->native(false),
                        Forms\Components\Select::make('priority')
                            ->label('Prioridade')
                            ->options(Priority::options())
                            ->default(Priority::Normal->value)
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('equipment')
                            ->label('Equipamento')
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('opened_at')
                            ->label('Data de abertura')
                            ->default(fn (): string => today()->toDateString())
                            ->required(),
                        Forms\Components\DatePicker::make('started_at')
                            ->label('Início')
                            ->nullable(),
                        Forms\Components\DatePicker::make('estimated_at')
                            ->label('Previsão')
                            ->nullable(),
                    ])
                    ->columns(2),
                Section::make('Atendimento')
                    ->schema([
                        Forms\Components\Textarea::make('reported_issue')
                            ->label('Defeito relatado')
                            ->rows(3)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('diagnosis')
                            ->label('Diagnóstico')
                            ->rows(3)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('solution_applied')
                            ->label('Solução aplicada')
                            ->rows(3)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('internal_notes')
                            ->label('Observações internas')
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('customer_notes')
                            ->label('Observações para o cliente')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
                Section::make('Valores')
                    ->schema([
                        MoneyInput::make('discount_cents', 'Desconto')
                            ->default(0)
                            ->helperText('O total é recalculado a partir dos itens da OS ao salvar.'),
                        Forms\Components\TextInput::make('acquirer_nsu')
                            ->label('Identificador/NSU da adquirente')
                            ->placeholder('Opcional')
                            ->maxLength(120)
                            ->helperText('Opcional — identificador/NSU da venda no relatório da adquirente.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->defaultSort('opened_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->label('Nº')
                    ->formatStateUsing(fn (int|string $state): string => sprintf('#%04d', (int) $state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->searchable(),
                Tables\Columns\TextColumn::make('equipment')
                    ->label('Equipamento')
                    ->placeholder('—')
                    ->wrap()
                    ->grow()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('technician.name')
                    ->label('Técnico')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('priority')
                    ->label('Prioridade')
                    ->badge()
                    ->formatStateUsing(fn (?Priority $state): string => $state?->label() ?? '—')
                    ->color(fn (?Priority $state): string => $state?->color() ?? 'gray'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?ServiceOrderStatus $state): string => $state?->label() ?? '—')
                    ->color(fn (?ServiceOrderStatus $state): string => $state?->color() ?? 'gray'),
                Tables\Columns\TextColumn::make('financial_status')
                    ->label('Financeiro')
                    ->badge()
                    ->formatStateUsing(fn (?ServiceOrderFinancialStatus $state): string => $state?->label() ?? '—')
                    ->color(fn (?ServiceOrderFinancialStatus $state): string => $state?->color() ?? 'gray'),
                Tables\Columns\TextColumn::make('opened_at')
                    ->label('Abertura')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('estimated_at')
                    ->label('Previsão')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('completed_at')
                    ->label('Conclusão')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('total_cents')
                    ->label('Total')
                    ->money('BRL', divideBy: 100)
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(ServiceOrderStatus::options()),
                Tables\Filters\SelectFilter::make('priority')
                    ->label('Prioridade')
                    ->options(Priority::options()),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()
                    ->iconButton(),
                Action::make('print')
                    ->label('Imprimir / PDF')
                    ->icon('heroicon-o-printer')
                    ->iconButton()
                    ->url(fn (ServiceOrder $record): string => route('service-orders.print', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (ServiceOrder $record): bool => (bool) auth()->user()?->can('view', $record)),
                ActionGroup::make([
                    self::statusAction('open', 'Abrir OS', 'heroicon-o-lock-open', [ServiceOrderStatus::Draft], ServiceOrderStatus::Open, 'info'),
                    self::statusAction('start', 'Iniciar', 'heroicon-o-play', [ServiceOrderStatus::Open], ServiceOrderStatus::InProgress, 'warning'),
                    self::statusAction('complete', 'Concluir', 'heroicon-o-check-circle', [ServiceOrderStatus::InProgress, ServiceOrderStatus::WaitingCustomer, ServiceOrderStatus::WaitingPart], ServiceOrderStatus::Completed, 'success'),
                    self::statusAction('deliver', 'Entregar', 'heroicon-o-truck', [ServiceOrderStatus::Completed], ServiceOrderStatus::Delivered, 'success'),
                    Action::make('cancel')
                        ->label('Cancelar')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(fn (ServiceOrder $record): bool => $record->status->canTransitionTo(ServiceOrderStatus::Cancelled)
                            && (bool) auth()->user()?->can('update', $record))
                        ->action(function (ServiceOrder $record): void {
                            abort_unless((bool) auth()->user()?->can('update', $record), 403);

                            app(ServiceOrderService::class)->updateStatus($record, ServiceOrderStatus::Cancelled, auth()->user());

                            Notification::make()
                                ->title('OS cancelada')
                                ->warning()
                                ->send();
                        }),
                    Action::make('bill')
                        ->label('Gerar conta a receber')
                        ->icon('heroicon-o-banknotes')
                        ->color('success')
                        ->visible(fn (ServiceOrder $record): bool => (bool) auth()->user()?->can('bill', $record))
                        ->modalHeading('Gerar conta a receber da OS')
                        ->modalDescription(fn (ServiceOrder $record): string => 'Total da OS: R$ '.Money::formatCents($record->total_cents))
                        ->schema([
                            Forms\Components\Select::make('chart_of_account_id')
                                ->label('Conta de receita')
                                ->options(fn (): array => ChartOfAccount::query()
                                    ->where('company_id', Filament::getTenant()?->getKey())
                                    ->where('is_active', true)
                                    ->where('allows_posting', true)
                                    ->where('type', AccountType::Income->value)
                                    ->orderBy('code')
                                    ->get()
                                    ->mapWithKeys(fn (ChartOfAccount $account): array => [
                                        $account->getKey() => "{$account->code} — {$account->name}",
                                    ])
                                    ->all())
                                ->searchable()
                                ->required()
                                ->native(false),
                            Forms\Components\DatePicker::make('due_date')
                                ->label('Vencimento')
                                ->default(fn (): string => today()->addDays(30)->toDateString())
                                ->required(),
                            Forms\Components\TextInput::make('description')
                                ->label('Descrição')
                                ->maxLength(255)
                                ->helperText('Opcional. Se vazio, usa “OS #número — cliente”.'),
                            Forms\Components\TextInput::make('document_number')
                                ->label('Número do documento')
                                ->maxLength(60),
                            Forms\Components\Textarea::make('notes')
                                ->label('Observações')
                                ->rows(2),
                        ])
                        ->action(function (ServiceOrder $record, array $data): void {
                            abort_unless((bool) auth()->user()?->can('bill', $record), 403);

                            app(ServiceOrderService::class)->bill($record, $data, auth()->user());

                            Notification::make()
                                ->title('Conta a receber gerada')
                                ->success()
                                ->send();
                        }),
                    DeleteAction::make(),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ])
                    ->label('Mais ações')
                    ->icon('heroicon-m-ellipsis-horizontal')
                    ->iconButton()
                    ->tooltip('Mais ações')
                    ->visible(fn (ServiceOrder $record): bool => (bool) auth()->user()?->can('update', $record)
                        || (bool) auth()->user()?->can('delete', $record)
                        || (bool) auth()->user()?->can('bill', $record)
                        || $record->trashed()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-wrench-screwdriver')
            ->emptyStateHeading('Nenhuma ordem de serviço registrada')
            ->emptyStateDescription('Crie uma OS ou converta um chamado para iniciar o atendimento técnico.');
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
            AttachmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListServiceOrders::route('/'),
            'create' => Pages\CreateServiceOrder::route('/create'),
            'edit' => Pages\EditServiceOrder::route('/{record}/edit'),
        ];
    }

    /**
     * @param  list<ServiceOrderStatus>  $from
     */
    protected static function statusAction(
        string $name,
        string $label,
        string $icon,
        array $from,
        ServiceOrderStatus $target,
        string $color,
    ): Action {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->visible(fn (ServiceOrder $record): bool => in_array($record->status, $from, true)
                && (bool) auth()->user()?->can('update', $record))
            ->action(function (ServiceOrder $record) use ($target): void {
                abort_unless((bool) auth()->user()?->can('update', $record), 403);

                app(ServiceOrderService::class)->updateStatus($record, $target, auth()->user());

                Notification::make()
                    ->title('Status atualizado para '.$target->label())
                    ->success()
                    ->send();
            });
    }
}
