<?php

namespace App\Providers\Filament;

use App\Filament\Auth\GlobalLogin;
use App\Filament\Pages\Dashboard;
use Filament\Navigation\NavigationItem;
use Filament\Navigation\NavigationGroup;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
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
            ->login(GlobalLogin::class)
            ->navigationItems(config('auth.global_accounts') && config('auth.global_accounts_url') ? [
                NavigationItem::make('Manajemen Pengguna Global')
                    ->url(config('auth.global_accounts_url'))
                    ->icon('heroicon-o-users'),
            ] : [])
            ->navigationGroups([
                NavigationGroup::make('Sales'),
                NavigationGroup::make('Catalog')->collapsed(),
                NavigationGroup::make('KATEGORI')->collapsed(),
                NavigationGroup::make('Parts')->collapsed(),
                NavigationGroup::make('Banners')->collapsed(),
                NavigationGroup::make('Content')->collapsed(),
                NavigationGroup::make('Homepage')->collapsed(),
                NavigationGroup::make('Inbox')->collapsed(),
                NavigationGroup::make('Laporan')->collapsed(),
                NavigationGroup::make('Settings')->collapsed(),
            ])
            ->renderHook(\Filament\View\PanelsRenderHook::PAGE_HEADER_HEADING_AFTER,
                fn () => view('filament.partials.menu-guide'))
            ->brandName('JOMOTO CENTER')
            ->colors([
                'primary' => Color::Orange,
            ])
            ->darkMode(false)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                ValidateCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
