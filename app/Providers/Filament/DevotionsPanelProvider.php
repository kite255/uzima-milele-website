<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\OverdueStudents;
use App\Filament\Resources\LessonEnrollmentResource;
use App\Filament\Resources\LessonQuestionResource;
use App\Filament\Resources\LessonResource;
use App\Filament\Resources\QuizResultResource;
use App\Filament\Widgets\DashboardStats;
use App\Models\Lesson;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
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

class DevotionsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('devotions')
            ->path('devotions-workspace')
            ->login()
            ->pages([\Filament\Pages\Dashboard::class])
            ->widgets([\Filament\Widgets\AccountWidget::class])
            ->darkMode(false)
            ->brandName('Uzima Milele')
            ->brandLogo(asset('logo.png'))
            ->brandLogoHeight('3rem')
            ->colors(['primary' => Color::hex('#0083CB')])
            ->resources([
                \App\Filament\Resources\DevotionResource::class,
                \App\Filament\Resources\PrayerRequestResource::class,
            ])
            ->navigationItems([
                NavigationItem::make('Teaching Workspace')
                    ->icon('heroicon-o-academic-cap')
                    ->url(fn (): string => route('instructor.dashboard'))
                    ->visible(fn (): bool => auth()->user()?->role === 'instructor'),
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
            ->authMiddleware([Authenticate::class], isPersistent: true);
    }
}
