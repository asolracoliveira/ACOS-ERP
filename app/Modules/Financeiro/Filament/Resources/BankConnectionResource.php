<?php

namespace App\Modules\Financeiro\Filament\Resources;

use App\Filament\Concerns\UsesSentenceCaseLabels;
use App\Modules\Financeiro\Enums\BankConnectionStatus;
use App\Modules\Financeiro\Enums\BankEnvironment;
use App\Modules\Financeiro\Enums\BankIntegrationProvider;
use App\Modules\Financeiro\Filament\Resources\BankConnectionResource\Pages;
use App\Modules\Financeiro\Models\Bank;
use App\Modules\Financeiro\Models\BankConnection;
use App\Modules\Financeiro\Models\FinancialAccount;
use App\Modules\Financeiro\Services\BankIntegration\BankStatementImportService;
use App\Modules\Financeiro\Services\BankIntegration\BankSyncService;
use App\Support\Money;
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
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Unique;
use Throwable;

class BankConnectionResource extends Resource
{
    use UsesSentenceCaseLabels;

    protected static ?string $model = BankConnection::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-link';

    protected static string|\UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'Conexão bancária';

    protected static ?string $pluralModelLabel = 'Conexões bancárias';

    public static function form(Schema $schema): Schema
    {
        $isApiProvider = fn (Get $get): bool => in_array($get('provider'), [BankIntegrationProvider::InterApi->value, BankIntegrationProvider::C6Api->value], true);
        $needsCredential = fn (Get $get, ?BankConnection $record, string $key): bool => $isApiProvider($get)
            && ($record === null || ! filled($record->credential($key)));

        return $schema
            ->components([
                Section::make('Dados da conexão bancária')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nome')
                            ->required()
                            ->maxLength(255)
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: function (Unique $rule): Unique {
                                    $tenant = Filament::getTenant();

                                    return $tenant
                                        ? $rule->where('company_id', $tenant->getKey())
                                        : $rule;
                                },
                            )
                            ->columnSpan(['default' => 12, 'sm' => 12, 'lg' => 6]),
                        Forms\Components\Select::make('bank_id')
                            ->label('Instituição')
                            ->placeholder('Selecione o banco')
                            ->options(fn (?BankConnection $record): array => Bank::activeOptions($record?->bank))
                            ->searchable()
                            ->allowHtml()
                            ->required()
                            ->native(false)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Select::make('provider')
                            ->label('Provedor')
                            ->options(BankIntegrationProvider::availableOptions())
                            ->default(BankIntegrationProvider::InterApi->value)
                            ->required()
                            ->live()
                            ->native(false)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 3]),
                        Forms\Components\Select::make('financial_account_id')
                            ->label('Conta financeira')
                            ->options(fn (): array => FinancialAccount::query()
                                ->where('company_id', Filament::getTenant()?->getKey())
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->required()
                            ->native(false)
                            ->columnSpan(['default' => 12, 'sm' => 8, 'lg' => 6]),
                        Forms\Components\Select::make('environment')
                            ->label('Ambiente')
                            ->options(BankEnvironment::options())
                            ->default(BankEnvironment::Production->value)
                            ->visible($isApiProvider)
                            ->native(false)
                            ->columnSpan(['default' => 12, 'sm' => 4, 'lg' => 3]),
                        Forms\Components\TextInput::make('client_id')
                            ->label('Client ID')
                            ->visible($isApiProvider)
                            ->required(fn (Get $get, ?BankConnection $record): bool => $needsCredential($get, $record, 'client_id'))
                            ->maxLength(255)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 6]),
                        Forms\Components\TextInput::make('client_secret')
                            ->label('Client Secret')
                            ->password()
                            ->revealable()
                            ->visible($isApiProvider)
                            ->required(fn (Get $get, ?BankConnection $record): bool => $isApiProvider($get) && $record === null)
                            ->maxLength(255)
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 6]),
                        Forms\Components\Textarea::make('certificate_pem')
                            ->label('Certificado (.crt/.pem)')
                            ->rows(4)
                            ->visible($isApiProvider)
                            ->required(fn (Get $get, ?BankConnection $record): bool => $needsCredential($get, $record, 'certificate'))
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 6]),
                        Forms\Components\Textarea::make('private_key_pem')
                            ->label('Chave privada (.key)')
                            ->rows(4)
                            ->visible($isApiProvider)
                            ->required(fn (Get $get, ?BankConnection $record): bool => $needsCredential($get, $record, 'private_key'))
                            ->columnSpan(['default' => 12, 'sm' => 6, 'lg' => 6]),
                    ])
                    ->columns(12)
                    ->dense()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->searchable(false)
            ->columnManager(false)
            ->reorderableColumns()
            ->defaultSort('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nome')
                    ->wrap()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('institution_label')
                    ->label('Instituição')
                    ->state(function (BankConnection $record): HtmlString {
                        if ($record->bank !== null) {
                            return new HtmlString(
                                '<span class="acos-bank-cell">'.$record->bank->logoHtml(50).'<span class="acos-bank-cell-name">'.e($record->bank->name).'</span></span>'
                            );
                        }

                        return new HtmlString(e($record->institution?->label() ?? '—'));
                    })
                    ->html()
                    ->wrap()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('provider')
                    ->label('Provedor')
                    ->formatStateUsing(fn (mixed $state): string => $state?->label() ?? '—')
                    ->wrap()
                    ->visibleFrom('xl')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('financialAccount.name')
                    ->label('Conta financeira')
                    ->placeholder('—')
                    ->wrap()
                    ->visibleFrom('md')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state?->label() ?? '—')
                    ->color(fn (mixed $state): string => $state?->color() ?? 'gray')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('last_balance_cents')
                    ->label('Saldo no banco')
                    ->formatStateUsing(fn (mixed $state): string => $state === null ? '—' : 'R$ '.Money::formatCents((int) $state))
                    ->visibleFrom('xl')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('last_synced_at')
                    ->label('Última sincronização')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->visibleFrom('xl')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->recordActions([
                Action::make('sync')
                    ->label('Sincronizar')
                    ->icon('heroicon-o-arrow-path')
                    ->color('success')
                    ->iconButton()
                    ->tooltip('Sincronizar saldo e extrato')
                    ->visible(fn (BankConnection $record): bool => in_array($record->provider, [BankIntegrationProvider::InterApi, BankIntegrationProvider::C6Api], true)
                        && $record->financial_account_id !== null
                        && (bool) auth()->user()?->can('update', $record))
                    ->action(function (BankConnection $record): void {
                        try {
                            $import = app(BankSyncService::class)->sync($record);

                            Notification::make()
                                ->title('Sincronização concluída')
                                ->body("{$import->imported_count} novo(s) lançamento(s), {$import->duplicate_count} duplicado(s).")
                                ->success()
                                ->send();
                        } catch (Throwable $exception) {
                            Notification::make()
                                ->title('Falha na sincronização')
                                ->body(mb_substr($exception->getMessage(), 0, 300))
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('import')
                    ->label('Importar extrato')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('info')
                    ->iconButton()
                    ->tooltip('Importar extrato OFX/CSV')
                    ->visible(fn (BankConnection $record): bool => in_array($record->provider, [BankIntegrationProvider::Ofx, BankIntegrationProvider::Csv], true)
                        && $record->financial_account_id !== null
                        && (bool) auth()->user()?->can('update', $record))
                    ->schema([
                        Forms\Components\FileUpload::make('file')
                            ->label('Arquivo OFX ou CSV')
                            ->disk('local')
                            ->directory('bank-imports/'.(Filament::getTenant()?->getKey() ?? 'tmp'))
                            ->visibility('private')
                            ->required(),
                    ])
                    ->action(function (BankConnection $record, array $data): void {
                        try {
                            $state = $data['file'] ?? null;
                            $path = is_array($state) ? (string) reset($state) : (string) $state;
                            abort_if($path === '', 422);

                            $content = Storage::disk('local')->get($path);
                            $filename = basename($path);
                            $account = $record->financialAccount;
                            abort_if($account === null, 422);

                            $importer = app(BankStatementImportService::class);
                            $import = $record->provider === BankIntegrationProvider::Ofx
                                ? $importer->importOfx($account, (string) $content, $filename, auth()->user(), $record)
                                : $importer->importCsv($account, (string) $content, $filename, auth()->user(), $record);

                            Storage::disk('local')->delete($path);

                            $record->update([
                                'status' => BankConnectionStatus::Active->value,
                                'last_synced_at' => now(),
                                'last_error' => null,
                            ]);

                            Notification::make()
                                ->title('Extrato importado')
                                ->body("{$import->imported_count} novo(s) lançamento(s), {$import->duplicate_count} duplicado(s).")
                                ->success()
                                ->send();
                        } catch (Throwable $exception) {
                            Notification::make()
                                ->title('Falha na importação')
                                ->body(mb_substr($exception->getMessage(), 0, 300))
                                ->danger()
                                ->send();
                        }
                    }),
                EditAction::make()
                    ->iconButton()
                    ->color('warning'),
                DeleteAction::make()
                    ->iconButton(),
                RestoreAction::make()
                    ->iconButton()
                    ->color('success'),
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
            ->emptyStateIcon('heroicon-o-link')
            ->emptyStateHeading('Nenhuma conexão bancária cadastrada')
            ->emptyStateDescription('Cadastre uma conexão para sincronizar saldo e extrato ou importar arquivos OFX/CSV.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBankConnections::route('/'),
            'create' => Pages\CreateBankConnection::route('/create'),
            'edit' => Pages\EditBankConnection::route('/{record}/edit'),
        ];
    }
}
