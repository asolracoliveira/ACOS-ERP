<?php

namespace App\Modules\Core\Filament\Support;

use App\Filament\Support\MoneyInput;
use App\Modules\Core\Enums\Gender;
use App\Modules\Core\Enums\PersonType;
use App\Modules\Core\Enums\SupplyType;
use App\Modules\Core\Enums\TaxpayerStatus;
use App\Modules\Core\Services\LocationService;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Validation\Rules\Unique;

/**
 * Formulários de cadastro inspirados nos formulários do ACOSped:
 * cartão único, grade densa de 12 colunas, CEP via ViaCEP, UF e município via IBGE.
 */
class CadastroForm
{
    public static function partySection(
        string $title,
        string $entityLabel,
        bool $withSupplyType = false,
        bool $withSellerFields = false,
        bool $numericCode = false,
    ): Section {
        $fields = [
            self::codeField($numericCode),
            self::personTypeField($entityLabel),
            self::statusField(),
            self::nameField(),
            self::documentField('CPF/CNPJ', '/^\d{11}$|^\d{14}$/'),
            self::tradeNameField(),
            self::openedAtField(),
            self::taxpayerField(),
            self::stateRegistrationField(),
            self::municipalRegistrationField(),
            self::rgField(),
            self::birthDateField(),
            self::genderField(),
        ];

        if ($withSupplyType) {
            $fields[] = self::supplyTypeField();
        }

        if ($withSellerFields) {
            $fields[] = self::commissionField();
            $fields[] = self::couponField();
        }

        $fields = [
            ...$fields,
            self::phoneField(),
            self::emailField(),
            self::postalCodeField(),
            self::streetField(),
            self::addressNumberField(),
            self::addressComplementField(),
            self::districtField(),
            self::stateField(),
            self::cityField(),
            self::mobileField(),
            self::whatsappField(),
            self::notesField(),
        ];

        return Section::make($title)
            ->schema($fields)
            ->columns(12)
            ->dense()
            ->columnSpanFull();
    }

    public static function employeeSection(): Section
    {
        return Section::make('Identificação do funcionário')
            ->schema([
                self::codeField(),
                self::statusField(),
                self::nameField('Nome completo', 9),
                self::documentField('CPF', '/^\d{11}$/'),
                self::rgField(),
                self::birthDateField(),
                self::genderField(3),
                self::positionField(),
                self::hiredAtField(),
                self::salaryField(),
                self::terminatedAtField(),
                self::phoneField(),
                self::emailField(),
                self::postalCodeField(),
                self::streetField(),
                self::addressNumberField(),
                self::addressComplementField(),
                self::districtField(),
                self::stateField(),
                self::cityField(),
                self::mobileField(),
                self::whatsappField(),
                self::notesField(),
            ])
            ->columns(12)
            ->dense()
            ->columnSpanFull();
    }

    /**
     * @return array<string, string>
     */
    private static function personTypeOptions(): array
    {
        $options = [];

        foreach (PersonType::cases() as $case) {
            $suffix = $case === PersonType::Individual ? ' (PF)' : ' (PJ)';
            $options[$case->value] = $case->label().$suffix;
        }

        return $options;
    }

    /**
     * @return array<string, int|string>
     */
    private static function span(int $lg, int $sm = 6): array
    {
        return ['default' => 12, 'sm' => $sm, 'lg' => $lg];
    }

    private static function codeField(bool $numericCode = false): Forms\Components\TextInput
    {
        $field = Forms\Components\TextInput::make('code')
            ->label('Código')
            ->placeholder($numericCode ? 'Automático (ex.: 0001)' : 'Automático')
            ->maxLength(30)
            ->helperText($numericCode ? 'Somente números (ex.: 0001). Vazio = automático.' : 'Vazio = automático.')
            ->unique(
                ignoreRecord: true,
                modifyRuleUsing: function (Unique $rule): Unique {
                    $tenant = Filament::getTenant();

                    return $tenant ? $rule->where('company_id', $tenant->getKey()) : $rule;
                },
            )
            ->columnSpan(self::span(3));

        if ($numericCode) {
            $field
                ->regex('/^\d{4,}$/')
                ->validationMessages([
                    'regex' => 'O código deve conter somente números, com pelo menos 4 dígitos (ex.: 0001).',
                ]);
        }

        return $field;
    }

    private static function personTypeField(string $entityLabel): Forms\Components\Select
    {
        return Forms\Components\Select::make('person_type')
            ->label('Tipo de '.$entityLabel)
            ->options(self::personTypeOptions())
            ->default(PersonType::Individual->value)
            ->required()
            ->live()
            ->native(false)
            ->afterStateUpdated(function (Set $set, ?string $state): void {
                if ($state === PersonType::Individual->value) {
                    $set('trade_name', null);
                    $set('taxpayer', TaxpayerStatus::No->value);
                    $set('opened_at', null);
                    $set('state_registration', null);
                    $set('municipal_registration', null);
                } else {
                    $set('rg', null);
                    $set('birth_date', null);
                    $set('gender', null);
                }
            })
            ->columnSpan(self::span(4, 6));
    }

    private static function statusField(): Forms\Components\Select
    {
        return Forms\Components\Select::make('is_active')
            ->label('Status')
            ->options([1 => 'Ativo', 0 => 'Inativo'])
            ->default(1)
            ->required()
            ->native(false)
            ->formatStateUsing(fn (mixed $state): int => (bool) $state ? 1 : 0)
            ->dehydrateStateUsing(fn (mixed $state): bool => (bool) $state)
            ->columnSpan(self::span(3))
            ->columnStart(['default' => 1, 'lg' => 10]);
    }

    private static function nameField(string $label = 'Nome', int $span = 9): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('name')
            ->label(fn (Get $get): string => $label === 'Nome'
                ? ($get('person_type') === PersonType::LegalEntity->value ? 'Razão social' : 'Nome')
                : $label)
            ->required()
            ->maxLength(255)
            ->columnSpan(self::span($span));
    }

    private static function tradeNameField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('trade_name')
            ->label('Nome fantasia')
            ->maxLength(255)
            ->visible(fn (Get $get): bool => $get('person_type') === PersonType::LegalEntity->value)
            ->columnSpan(self::span(6));
    }

    private static function documentField(string $label, string $regex): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('document')
            ->label($label)
            ->maxLength(14)
            ->regex($regex)
            ->unique(
                ignoreRecord: true,
                modifyRuleUsing: function (Unique $rule): Unique {
                    $tenant = Filament::getTenant();

                    return $tenant ? $rule->where('company_id', $tenant->getKey()) : $rule;
                },
            )
            ->columnSpan(self::span(3));
    }

    private static function rgField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('rg')
            ->label('RG')
            ->maxLength(30)
            ->visible(fn (Get $get): bool => $get('person_type') === PersonType::Individual->value || $get('person_type') === null)
            ->columnSpan(self::span(3));
    }

    private static function birthDateField(): Forms\Components\DatePicker
    {
        return Forms\Components\DatePicker::make('birth_date')
            ->label('Data de nascimento')
            ->visible(fn (Get $get): bool => $get('person_type') === PersonType::Individual->value || $get('person_type') === null)
            ->columnSpan(self::span(3));
    }

    private static function genderField(int $span = 6): Forms\Components\Select
    {
        return Forms\Components\Select::make('gender')
            ->label('Gênero')
            ->options(Gender::options())
            ->placeholder('Selecione')
            ->native(false)
            ->visible(fn (Get $get): bool => $get('person_type') === PersonType::Individual->value || $get('person_type') === null)
            ->columnSpan(self::span($span));
    }

    private static function taxpayerField(): Forms\Components\Select
    {
        return Forms\Components\Select::make('taxpayer')
            ->label('Contribuinte')
            ->options(TaxpayerStatus::options())
            ->default(TaxpayerStatus::No->value)
            ->native(false)
            ->visible(fn (Get $get): bool => $get('person_type') === PersonType::LegalEntity->value)
            ->columnSpan(self::span(3));
    }

    private static function openedAtField(): Forms\Components\DatePicker
    {
        return Forms\Components\DatePicker::make('opened_at')
            ->label('Data de abertura')
            ->visible(fn (Get $get): bool => $get('person_type') === PersonType::LegalEntity->value)
            ->columnSpan(self::span(3));
    }

    private static function stateRegistrationField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('state_registration')
            ->label('Inscrição estadual')
            ->maxLength(30)
            ->visible(fn (Get $get): bool => $get('person_type') === PersonType::LegalEntity->value)
            ->columnSpan(self::span(6));
    }

    private static function municipalRegistrationField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('municipal_registration')
            ->label('Inscrição municipal')
            ->maxLength(30)
            ->visible(fn (Get $get): bool => $get('person_type') === PersonType::LegalEntity->value)
            ->columnSpan(self::span(6));
    }

    private static function supplyTypeField(): Forms\Components\Select
    {
        return Forms\Components\Select::make('supply_type')
            ->label('Tipo de fornecimento')
            ->options(SupplyType::options())
            ->default(SupplyType::Product->value)
            ->required()
            ->native(false)
            ->columnSpan(self::span(3));
    }

    private static function commissionField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('commission_percent')
            ->label('Comissão')
            ->numeric()
            ->minValue(0)
            ->maxValue(100)
            ->default(0)
            ->suffix('%')
            ->columnSpan(self::span(3));
    }

    private static function couponField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('coupon')
            ->label('Cupom')
            ->maxLength(30)
            ->columnSpan(self::span(3));
    }

    private static function phoneField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('phone')
            ->label('Telefone fixo')
            ->tel()
            ->maxLength(20)
            ->columnSpan(self::span(4));
    }

    private static function emailField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('email')
            ->label('E-mail')
            ->email()
            ->maxLength(255)
            ->columnSpan(self::span(5));
    }

    private static function mobileField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('mobile')
            ->label('Celular')
            ->tel()
            ->maxLength(30)
            ->columnSpan(self::span(6));
    }

    private static function whatsappField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('whatsapp')
            ->label('Celular/WhatsApp')
            ->tel()
            ->maxLength(30)
            ->columnSpan(self::span(6));
    }

    private static function postalCodeField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('address_postal_code')
            ->label('CEP')
            ->maxLength(8)
            ->helperText('Digite o CEP para preencher o endereço automaticamente.')
            ->live(onBlur: true)
            ->afterStateUpdated(function (Set $set, mixed $state): void {
                $data = app(LocationService::class)->lookupCep((string) $state);

                if ($data === null) {
                    return;
                }

                $set('address_street', $data['street'] ?? null);
                $set('address_district', $data['district'] ?? null);
                $set('address_city', $data['city'] ?? null);
                $set('address_state', $data['state'] ?? null);
            })
            ->columnSpan(self::span(3));
    }

    private static function streetField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('address_street')
            ->label('Logradouro')
            ->maxLength(255)
            ->columnSpan(self::span(5));
    }

    private static function addressNumberField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('address_number')
            ->label('Número')
            ->maxLength(20)
            ->columnSpan(self::span(2));
    }

    private static function addressComplementField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('address_complement')
            ->label('Complemento')
            ->maxLength(255)
            ->columnSpan(self::span(5));
    }

    private static function districtField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('address_district')
            ->label('Bairro')
            ->maxLength(255)
            ->columnSpan(self::span(4));
    }

    private static function stateField(): Forms\Components\Select
    {
        return Forms\Components\Select::make('address_state')
            ->label('UF')
            ->options(LocationService::states())
            ->placeholder('Selecione a UF')
            ->searchable()
            ->native(false)
            ->live()
            ->afterStateUpdated(fn (Set $set) => $set('address_city', null))
            ->columnSpan(self::span(3));
    }

    private static function cityField(): Forms\Components\Select
    {
        return Forms\Components\Select::make('address_city')
            ->label('Município')
            ->searchable()
            ->native(false)
            ->disabled(fn (Get $get): bool => blank($get('address_state')))
            ->getSearchResultsUsing(fn (string $search, Get $get): array => app(LocationService::class)->searchCities($get('address_state'), $search))
            ->getOptionLabelUsing(fn (mixed $value): ?string => filled($value) ? (string) $value : null)
            ->searchPrompt('Digite para buscar o município')
            ->noSearchResultsMessage('Nenhum município encontrado.')
            ->loadingMessage('Carregando municípios...')
            ->helperText('Selecione a UF e digite para buscar o município.')
            ->columnSpan(self::span(5));
    }

    private static function positionField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('position')
            ->label('Cargo')
            ->maxLength(255)
            ->columnSpan(self::span(3));
    }

    private static function hiredAtField(): Forms\Components\DatePicker
    {
        return Forms\Components\DatePicker::make('hired_at')
            ->label('Admissão')
            ->columnSpan(self::span(4));
    }

    private static function salaryField(): Forms\Components\TextInput
    {
        return MoneyInput::make('salary_cents', 'Salário')
            ->columnSpan(self::span(4));
    }

    private static function terminatedAtField(): Forms\Components\DatePicker
    {
        return Forms\Components\DatePicker::make('terminated_at')
            ->label('Demissão')
            ->rules([
                fn (Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get): void {
                    $hiredAt = $get('hired_at');

                    if (
                        filled($value)
                        && filled($hiredAt)
                        && CarbonImmutable::parse((string) $value)->lt(CarbonImmutable::parse((string) $hiredAt))
                    ) {
                        $fail('A data de demissão deve ser igual ou posterior à data de admissão.');
                    }
                },
            ])
            ->columnSpan(self::span(4));
    }

    private static function notesField(): Forms\Components\Textarea
    {
        return Forms\Components\Textarea::make('notes')
            ->label('Observações')
            ->rows(2)
            ->maxLength(1000)
            ->columnSpanFull();
    }
}
