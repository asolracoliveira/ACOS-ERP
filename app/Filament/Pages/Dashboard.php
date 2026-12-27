<?php

namespace App\Filament\Pages;

use App\Modules\Core\Models\Company;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'Painel';

    protected static ?string $title = 'Visão geral';

    public function getSubheading(): string|Htmlable|null
    {
        $user = auth()->user();
        $company = Filament::getTenant();

        $firstName = $user
            ? (string) Str::of($user->name)->trim()->explode(' ')->first()
            : '';

        $hour = (int) now()->format('G');
        $greeting = match (true) {
            $hour < 12 => 'Bom dia',
            $hour < 18 => 'Boa tarde',
            default => 'Boa noite',
        };

        $parts = array_values(array_filter([
            trim($greeting.($firstName !== '' ? ', '.$firstName : '')),
            $company instanceof Company ? $company->name : null,
            now()->format('d/m/Y'),
        ]));

        return implode(' · ', $parts).'.';
    }
}
