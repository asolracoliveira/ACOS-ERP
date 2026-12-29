<?php

namespace App\Modules\OrdemServico\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Models\User;
use App\Modules\Core\Models\Customer;
use App\Modules\OrdemServico\Enums\Priority;
use App\Modules\OrdemServico\Enums\TicketOrigin;
use App\Modules\OrdemServico\Enums\TicketStatus;
use App\Modules\OrdemServico\Filament\Resources\TicketResource\Pages;
use App\Modules\OrdemServico\Models\Ticket;
use App\Modules\OrdemServico\Services\ServiceOrderService;
use Filament\Actions\Action;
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

class TicketResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = Ticket::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|\UnitEnum|null $navigationGroup = 'Atendimento';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Chamado';

    protected static ?string $pluralModelLabel = 'Chamados';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Chamado')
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
                        Forms\Components\Select::make('technician_id')
                            ->label('Técnico responsável')
                            ->options(fn (): array => self::technicianOptions())
                            ->searchable()
                            ->nullable()
                            ->native(false),
                        Forms\Components\TextInput::make('title')
                            ->label('Título')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('description')
                            ->label('Descrição')
                            ->rows(3)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('contact')
                            ->label('Contato')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('equipment')
                            ->label('Equipamento')
                            ->maxLength(255),
                        Forms\Components\Select::make('priority')
                            ->label('Prioridade')
                            ->options(Priority::options())
                            ->default(Priority::Normal->value)
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('origin')
                            ->label('Origem')
                            ->options(TicketOrigin::options())
                            ->default(TicketOrigin::Phone->value)
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(TicketStatus::options())
                            ->default(TicketStatus::Open->value)
                            ->required()
                            ->native(false),
                        Forms\Components\DatePicker::make('opened_at')
                            ->label('Data de abertura')
                            ->default(fn (): string => today()->toDateString())
                            ->required(),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Prazo')
                            ->nullable(),
                    ])
                    ->columns(2),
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
                Tables\Columns\TextColumn::make('title')
                    ->label('Título')
                    ->searchable()
                    ->wrap()
                    ->grow()
                    ->limit(55),
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->searchable(),
                Tables\Columns\TextColumn::make('priority')
                    ->label('Prioridade')
                    ->badge()
                    ->formatStateUsing(fn (?Priority $state): string => $state?->label() ?? '—')
                    ->color(fn (?Priority $state): string => $state?->color() ?? 'gray'),
                Tables\Columns\TextColumn::make('origin')
                    ->label('Origem')
                    ->formatStateUsing(fn (?TicketOrigin $state): string => $state?->label() ?? '—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('technician.name')
                    ->label('Técnico')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?TicketStatus $state): string => $state?->label() ?? '—')
                    ->color(fn (?TicketStatus $state): string => $state?->color() ?? 'gray'),
                Tables\Columns\TextColumn::make('opened_at')
                    ->label('Abertura')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Prazo')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(TicketStatus::options()),
                Tables\Filters\SelectFilter::make('priority')
                    ->label('Prioridade')
                    ->options(Priority::options()),
                Tables\Filters\SelectFilter::make('origin')
                    ->label('Origem')
                    ->options(TicketOrigin::options()),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('convert')
                    ->label('Converter em OS')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->color('success')
                    ->visible(fn (Ticket $record): bool => (bool) auth()->user()?->can('convert', $record))
                    ->requiresConfirmation()
                    ->modalHeading('Converter chamado em ordem de serviço')
                    ->modalDescription('Uma nova ordem de serviço aberta será criada para o mesmo cliente e o chamado será marcado como convertido.')
                    ->action(function (Ticket $record) {
                        abort_unless((bool) auth()->user()?->can('convert', $record), 403);

                        $order = app(ServiceOrderService::class)->convertTicket($record, auth()->user());

                        Notification::make()
                            ->title('Chamado convertido em OS')
                            ->body(sprintf('OS #%04d criada.', $order->number))
                            ->success()
                            ->send();

                        return redirect(ServiceOrderResource::getUrl('edit', ['record' => $order]));
                    }),
                EditAction::make()
                    ->iconButton(),
                DeleteAction::make()
                    ->iconButton(),
                RestoreAction::make()
                    ->iconButton(),
                ForceDeleteAction::make()
                    ->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-chat-bubble-left-right')
            ->emptyStateHeading('Nenhum chamado registrado')
            ->emptyStateDescription('Abra um chamado para acompanhar solicitações de clientes antes de convertê-lo em OS.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTickets::route('/'),
            'create' => Pages\CreateTicket::route('/create'),
            'edit' => Pages\EditTicket::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function technicianOptions(): array
    {
        return User::query()
            ->whereHas('companies', fn ($query) => $query->where('companies.id', Filament::getTenant()?->getKey()))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
