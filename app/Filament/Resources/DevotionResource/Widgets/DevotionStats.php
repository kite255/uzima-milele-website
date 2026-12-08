<?php

namespace App\Filament\Resources\DevotionResource\Widgets;

use App\Filament\Resources\DevotionResource;
use App\Models\Devotion;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DevotionStats extends StatsOverviewWidget
{
    protected static ?string $pollingInterval = '30s';

    public static function canView(): bool
    {
        return DevotionResource::canViewAny();
    }

    protected function getStats(): array
    {
        abort_unless(static::canView(), 403);

        return [
            Stat::make('Published', Devotion::query()->published()->count())->icon('heroicon-o-book-open'),
            Stat::make('Scheduled', Devotion::query()->whereDate('published_at', '>', today())->count())->icon('heroicon-o-calendar-days'),
            Stat::make('Drafts', Devotion::query()->whereNull('published_at')->count())->icon('heroicon-o-document-text'),
        ];
    }
}
