<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Filament\Widgets\FinancialOverviewWidget;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->brandName('ACOS-ERP')
            ->brandLogo(fn () => view('filament.brand-logo'))
            ->brandLogoHeight('2.25rem')
            ->favicon(fn (): string => asset('favicon.svg'))
            ->font(
                'Instrument Sans',
                url: fn (): string => asset('fonts/instrument-sans/instrument-sans.css'),
                provider: LocalFontProvider::class,
            )
            ->darkMode(false)
            ->topbar(false)
            ->sidebarWidth('17rem')
            ->maxContentWidth(Width::Full)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->tenant(Company::class, ownershipRelationship: 'company')
            ->tenantMenu(fn (): bool => (auth()->user()?->companies()->where('companies.is_active', true)->count() ?? 0) > 1)
            ->colors([
                'primary' => Color::Zinc,
                'gray' => Color::Zinc,
                'info' => Color::Sky,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Core/Filament/Resources'), for: 'App\\Modules\\Core\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Financeiro/Filament/Resources'), for: 'App\\Modules\\Financeiro\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/OrdemServico/Filament/Resources'), for: 'App\\Modules\\OrdemServico\\Filament\\Resources')
            ->discoverPages(in: app_path('Modules/Financeiro/Filament/Pages'), for: 'App\\Modules\\Financeiro\\Filament\\Pages')
            ->discoverResources(in: app_path('Modules/Estoque/Filament/Resources'), for: 'App\\Modules\\Estoque\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Vendas/Filament/Resources'), for: 'App\\Modules\\Vendas\\Filament\\Resources')
            ->pages([
                Dashboard::class,
            ])
            ->navigationGroups([
                NavigationGroup::make('Atendimento'),
                NavigationGroup::make('Cadastros'),
                NavigationGroup::make('Estoque'),
                NavigationGroup::make('Financeiro'),
                NavigationGroup::make('Vendas'),
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                FinancialOverviewWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
