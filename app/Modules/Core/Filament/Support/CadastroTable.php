<?php

namespace App\Modules\Core\Filament\Support;

use App\Modules\Core\Concerns\HasPartyAttributes;
use App\Modules\Core\Enums\PersonType;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CadastroTable
{
    /**
     * Colunas da lista de cadastros de pessoas no padrão ACOSped.
     *
     * @return list<Tables\Columns\TextColumn>
     */
    public static function partyColumns(string $nameLabel = 'Cliente'): array
    {
        return [
            self::codeColumn(),
            Tables\Columns\TextColumn::make('name')
                ->label($nameLabel)
                ->searchable(query: function (Builder $query, string $search): Builder {
                    return $query->where(function (Builder $query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('trade_name', 'like', "%{$search}%");
                    });
                })
                ->sortable()
                ->toggleable()
                ->formatStateUsing(fn (string $state, Model $record): string => $record->getAttribute('person_type') === PersonType::LegalEntity
                    && filled($record->getAttribute('trade_name'))
                        ? (string) $record->getAttribute('trade_name')
                        : $state)
                ->wrap(),
            Tables\Columns\TextColumn::make('person_type')
                ->label('Tipo')
                ->badge()
                ->toggleable()
                ->formatStateUsing(fn (?PersonType $state): string => match ($state) {
                    PersonType::Individual => 'PF',
                    PersonType::LegalEntity => 'PJ',
                    default => '—',
                })
                ->color(fn (?PersonType $state): string => $state === PersonType::LegalEntity ? 'info' : 'gray')
                ->visibleFrom('sm'),
            self::documentColumn('CPF/CNPJ'),
            self::contactPhoneColumn(),
            self::cityColumn(),
            self::hiddenEmailColumn(),
            self::hiddenActiveColumn(),
            self::hiddenCreatedAtColumn(),
        ];
    }

    /**
     * Colunas da lista de funcionários.
     *
     * @return list<Tables\Columns\TextColumn>
     */
    public static function employeeColumns(): array
    {
        return [
            self::codeColumn(),
            Tables\Columns\TextColumn::make('name')
                ->label('Funcionário')
                ->searchable()
                ->sortable()
                ->toggleable()
                ->wrap(),
            self::documentColumn('CPF'),
            Tables\Columns\TextColumn::make('position')
                ->label('Cargo')
                ->searchable()
                ->toggleable()
                ->placeholder('—')
                ->wrap()
                ->visibleFrom('xl'),
            self::contactPhoneColumn(),
            self::cityColumn(),
            Tables\Columns\TextColumn::make('hired_at')
                ->label('Admissão')
                ->date('d/m/Y')
                ->toggleable()
                ->placeholder('—')
                ->sortable()
                ->visibleFrom('md'),
            Tables\Columns\TextColumn::make('department')
                ->label('Setor')
                ->placeholder('—')
                ->toggleable(isToggledHiddenByDefault: true),
            Tables\Columns\TextColumn::make('terminated_at')
                ->label('Demissão')
                ->date('d/m/Y')
                ->placeholder('—')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            self::hiddenEmailColumn(),
            self::hiddenActiveColumn(),
            self::hiddenCreatedAtColumn(),
        ];
    }

    private static function codeColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('code')
            ->label('Código')
            ->searchable()
            ->sortable()
            ->toggleable()
            ->placeholder('—');
    }

    private static function documentColumn(string $label): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('document')
            ->label($label)
            ->toggleable()
            ->searchable(query: function (Builder $query, string $search): Builder {
                $digits = preg_replace('/\D+/', '', $search) ?? '';

                return $query->where(function (Builder $query) use ($search, $digits): void {
                    $query->where('document', 'like', "%{$search}%");

                    if ($digits !== '' && $digits !== $search) {
                        $query->orWhere('document', 'like', "%{$digits}%");
                    }
                });
            })
            ->formatStateUsing(fn (?string $state): ?string => HasPartyAttributes::formatDocument($state))
            ->placeholder('—');
    }

    private static function contactPhoneColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('contact_phone')
            ->label('Telefone')
            ->toggleable()
            ->visibleFrom('xl')
            ->state(function (Model $record): ?string {
                foreach (['mobile', 'whatsapp', 'phone'] as $attribute) {
                    $value = $record->getAttribute($attribute);

                    if (filled($value)) {
                        return HasPartyAttributes::formatPhone((string) $value);
                    }
                }

                return null;
            })
            ->placeholder('—')
            ->searchable(query: function (Builder $query, string $search): Builder {
                $digits = preg_replace('/\D+/', '', $search) ?? '';

                return $query->where(function (Builder $query) use ($search, $digits): void {
                    foreach (['phone', 'mobile', 'whatsapp'] as $column) {
                        $query->orWhere($column, 'like', "%{$search}%");

                        if ($digits !== '' && $digits !== $search) {
                            $query->orWhere($column, 'like', "%{$digits}%");
                        }
                    }
                });
            });
    }

    private static function cityColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('address_city')
            ->label('Município-UF')
            ->searchable()
            ->sortable()
            ->toggleable()
            ->visibleFrom('xl')
            ->formatStateUsing(fn (?string $state, Model $record): string => filled($state)
                ? $state.(filled($record->getAttribute('address_state')) ? '-'.$record->getAttribute('address_state') : '')
                : '—')
            ->placeholder('—')
            ->wrap();
    }

    private static function hiddenEmailColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('email')
            ->label('E-mail')
            ->searchable()
            ->placeholder('—')
            ->toggleable(isToggledHiddenByDefault: true);
    }

    private static function hiddenActiveColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('is_active')
            ->label('Ativo')
            ->badge()
            ->formatStateUsing(fn (mixed $state): string => (bool) $state ? 'Ativo' : 'Inativo')
            ->color(fn (mixed $state): string => (bool) $state ? 'success' : 'gray')
            ->toggleable(isToggledHiddenByDefault: true);
    }

    private static function hiddenCreatedAtColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('created_at')
            ->label('Criado em')
            ->dateTime('d/m/Y H:i')
            ->sortable()
            ->toggleable(isToggledHiddenByDefault: true);
    }
}
