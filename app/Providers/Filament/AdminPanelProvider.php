<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Filament\Widgets\FinancialOverviewWidget;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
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
            ->font('Instrument Sans')
            ->darkMode(false)
            ->topbar(false)
            ->sidebarWidth('16rem')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->tenant(Company::class, ownershipRelationship: 'company')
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
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                FinancialOverviewWidget::class,
                Widgets\AccountWidget::class,
                Widgets\FilamentInfoWidget::class,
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
