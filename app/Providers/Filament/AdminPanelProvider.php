<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\LatestOrdersWidget;
use App\Filament\Widgets\StatsOverviewWidget;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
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
            ->login(\App\Filament\Pages\Auth\Login::class)
            ->brandName('KCODE')
            ->brandLogo(fn () => view('filament.hooks.brand_logo'))
            ->brandLogoHeight('2.4rem')
            ->favicon(asset('favicon.svg'))
            ->sidebarCollapsibleOnDesktop()
            ->profile(\App\Filament\Pages\Auth\EditProfile::class, isSimple: false)
            ->userMenuItems([
                'profile' => \Filament\Navigation\MenuItem::make()
                    ->label(fn () => app()->getLocale() === 'en' ? 'Edit Profile' : 'ØªØ¹Ø¯ÙŠÙ„ Ø§Ù„Ø­Ø³Ø§Ø¨ ÙˆØ§Ù„Ù…Ù„Ù Ø§Ù„Ø´Ø®ØµÙŠ')
                    ->icon('heroicon-o-user-circle'),
            ])
            ->navigationItems([
                \Filament\Navigation\NavigationItem::make(fn () => app()->getLocale() === 'en' ? 'View Website' : 'Ø¹Ø±Ø¶ Ø§Ù„Ù…ÙˆÙ‚Ø¹')
                    ->url('https://kcode-pied.vercel.app/', shouldOpenInNewTab: true)
                    ->icon('heroicon-o-globe-alt')
                    ->sort(-1),
                \Filament\Navigation\NavigationItem::make(fn () => app()->getLocale() === 'en' ? 'Edit Profile' : 'ØªØ¹Ø¯ÙŠÙ„ Ø§Ù„Ø­Ø³Ø§Ø¨')
                    ->url(fn (): string => \App\Filament\Pages\Auth\EditProfile::getUrl())
                    ->icon('heroicon-o-user-circle')
                    ->group(fn () => app()->getLocale() === 'en' ? 'Users & Permissions' : 'Ø¥Ø¯Ø§Ø±Ø© Ø§Ù„Ù…Ø³ØªØ®Ø¯Ù…ÙŠÙ† ÙˆØ§Ù„ØµÙ„Ø§Ø­ÙŠØ§Øª')
                    ->isActiveWhen(fn (): bool => request()->is('admin/profile*'))
                    ->sort(1),
            ])
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->colors([
                'primary' => [
                    50 => '#f5f0f3',
                    100 => '#ebdbe3',
                    200 => '#dbb8cb',
                    300 => '#c489ab',
                    400 => '#9d407e',
                    500 => '#6b2f5f',
                    600 => '#5a2147',
                    700 => '#463351',
                    800 => '#2e1633',
                    900 => '#200f24',
                    950 => '#170f1a',
                ],
                'secondary' => [
                    50 => '#fdf4f7',
                    100 => '#fce7f3',
                    200 => '#fbcfe8',
                    300 => '#f472b6',
                    400 => '#e28aab',
                    500 => '#b32c5e',
                    600 => '#93254e',
                    700 => '#761e3e',
                    800 => '#5e1731',
                    900 => '#491024',
                    950 => '#2c0714',
                ],
                'gray' => [
                    50 => '#fbfaf7',
                    100 => '#f5f2ed',
                    200 => '#ede8e4',
                    300 => '#e5deda',
                    400 => '#dcd5d2',
                    500 => '#85787f',
                    600 => '#7a7077',
                    700 => '#5f565c',
                    800 => '#2e1633',
                    900 => '#231826',
                    950 => '#170f1a',
                ],
                'success' => [
                    50 => '#fdf4f7',
                    100 => '#fce7f3',
                    200 => '#fbcfe8',
                    300 => '#f472b6',
                    400 => '#e28aab',
                    500 => '#b32c5e',
                    600 => '#93254e',
                    700 => '#761e3e',
                    800 => '#5e1731',
                    900 => '#491024',
                    950 => '#2c0714',
                ],
                'danger' => [
                    50 => '#fdf2f2',
                    100 => '#fde8e8',
                    200 => '#fbd5d5',
                    300 => '#f8b4b4',
                    400 => '#f98080',
                    500 => '#e05046',
                    600 => '#c0392b',
                    700 => '#9b2c20',
                    800 => '#7a2219',
                    900 => '#5c1a13',
                    950 => '#3a100b',
                ],
                'warning' => [
                    50 => '#fffbeb',
                    100 => '#fef3c7',
                    200 => '#fde68a',
                    300 => '#fcd34d',
                    400 => '#fbbf24',
                    500 => '#d4901a',
                    600 => '#d4821a',
                    700 => '#b45309',
                    800 => '#92400e',
                    900 => '#78350f',
                    950 => '#451a03',
                ],
                'info' => [
                    50 => '#eff6ff',
                    100 => '#dbeafe',
                    200 => '#bfdbfe',
                    300 => '#93c5fd',
                    400 => '#4a8be0',
                    500 => '#3a7bd5',
                    600 => '#2563eb',
                    700 => '#1d4ed8',
                    800 => '#1e40af',
                    900 => '#1e3a8a',
                    950 => '#172554',
                ],
            ])
            ->navigationGroups([
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn () => app()->getLocale() === 'en' ? 'Project & System Settings' : 'Ø¹Ù† Ø§Ù„Ù…Ø´Ø±ÙˆØ¹ ÙˆØ¥Ø¹Ø¯Ø§Ø¯Ø§Øª Ø§Ù„Ù†Ø¸Ø§Ù…'),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn () => app()->getLocale() === 'en' ? 'Products & Catalog' : 'Ø¥Ø¯Ø§Ø±Ø© Ø§Ù„Ù…Ù†ØªØ¬Ø§Øª ÙˆØ§Ù„ÙƒØªØ§Ù„ÙˆØ¬'),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn () => app()->getLocale() === 'en' ? 'Sales & Orders' : 'Ø¥Ø¯Ø§Ø±Ø© Ø§Ù„Ù…Ø¨ÙŠØ¹Ø§Øª ÙˆØ§Ù„Ø·Ù„Ø¨Ø§Øª'),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn () => app()->getLocale() === 'en' ? 'Skin Quiz & Assessment Engine' : 'Ù…Ø­Ø±Ùƒ Ø§Ù„ØªÙ‚ÙŠÙŠÙ… Ùˆ Quiz Ø§Ù„Ø¨Ø´Ø±Ø©'),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn () => app()->getLocale() === 'en' ? 'Routine Engine & Quiz' : 'Ø¥Ø¯Ø§Ø±Ø© Ø§Ù„Ø±ÙˆØªÙŠÙ†Ø§Øª ÙˆØ§Ù„Ù€ Quiz'),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn () => app()->getLocale() === 'en' ? 'Loyalty Program & Settings' : 'Ø¨Ø±Ù†Ø§Ù…Ø¬ Ø§Ù„ÙˆÙ„Ø§Ø¡ ÙˆØ§Ù„Ø¥Ø¹Ø¯Ø§Ø¯Ø§Øª'),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn () => app()->getLocale() === 'en' ? 'Shipping & Locations' : 'Ø¥Ø¯Ø§Ø±Ø© Ø§Ù„Ø´Ø­Ù† ÙˆØ§Ù„Ù…ÙˆØ§Ù‚Ø¹'),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn () => __('admin.navigation.blog_group')),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn () => app()->getLocale() === 'en' ? 'Content & Static Pages' : 'Ø§Ù„Ù…Ø­ØªÙˆÙ‰ ÙˆØ§Ù„ØµÙØ­Ø§Øª Ø§Ù„ØªØ¹Ø±ÙŠÙÙŠØ©'),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn () => app()->getLocale() === 'en' ? 'Customer Support' : 'Ø¯Ø¹Ù… Ø§Ù„Ø¹Ù…Ù„Ø§Ø¡ ÙˆØ§Ù„ØªÙˆØ§ØµÙ„'),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn () => app()->getLocale() === 'en' ? 'Reports & Exporter' : 'Ø§Ù„ØªÙ‚Ø§Ø±ÙŠØ± ÙˆØªØµØ¯ÙŠØ± Ø§Ù„Ø¨ÙŠØ§Ù†Ø§Øª'),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn () => app()->getLocale() === 'en' ? 'Settings & Policies' : 'Ø¥Ø¯Ø§Ø±Ø© Ø§Ù„Ø¥Ø¹Ø¯Ø§Ø¯Ø§Øª ÙˆØ§Ù„Ø³ÙŠØ§Ø³Ø§Øª'),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn () => app()->getLocale() === 'en' ? 'Users & Permissions' : 'Ø¥Ø¯Ø§Ø±Ø© Ø§Ù„Ù…Ø³ØªØ®Ø¯Ù…ÙŠÙ† ÙˆØ§Ù„ØµÙ„Ø§Ø­ÙŠØ§Øª'),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn () => app()->getLocale() === 'en' ? 'Notifications & Messages' : 'Ø¥Ø¯Ø§Ø±Ø© Ø§Ù„Ø¥Ø´Ø¹Ø§Ø±Ø§Øª ÙˆØ§Ù„Ø±Ø³Ø§Ø¦Ù„'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
                \App\Filament\Pages\AIChatbot::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                StatsOverviewWidget::class,
                \App\Filament\Widgets\OrdersChartWidget::class,
                \App\Filament\Widgets\ChatbotAnalyticsWidget::class,
                LatestOrdersWidget::class,
                AccountWidget::class,
            ])
            ->renderHook(
                \Filament\View\PanelsRenderHook::HEAD_END,
                fn (): string => view('filament.hooks.panel_theme')->render()
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::BODY_END,
                fn (): string => \Illuminate\Support\Facades\Blade::render("@include('filament.hooks.floating_chatbot_widget')\n@include('filament.hooks.admin_web_push')")
            )
            ->authenticatedRoutes(function (): void {
                \Illuminate\Support\Facades\Route::post('/fcm-token', [\App\Http\Controllers\Admin\AdminFcmTokenController::class, 'store'])
                    ->name('fcm-token.store');
            })
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
