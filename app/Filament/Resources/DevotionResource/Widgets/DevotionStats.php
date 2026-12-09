<?php

namespace App\Filament\Resources\DevotionResource\Widgets;

use App\Filament\Resources\DevotionResource;
use App\Models\Devotion;
use Filament\Widgets\Widget;

class DevotionStats extends Widget
{
    protected static string $view = 'filament.widgets.devotion-stats';

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return DevotionResource::canViewAny();
    }

    protected function getViewData(): array
    {
        abort_unless(static::canView(), 403);

        return [
            'stats' => [
                ['label' => 'Published', 'count' => Devotion::query()->published()->count(), 'icon' => 'heroicon-o-book-open'],
                ['label' => 'Scheduled', 'count' => Devotion::query()->whereDate('published_at', '>', today())->count(), 'icon' => 'heroicon-o-calendar-days'],
                ['label' => 'Drafts', 'count' => Devotion::query()->whereNull('published_at')->count(), 'icon' => 'heroicon-o-document-text'],
            ],
        ];
    }
}
