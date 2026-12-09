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

        $today = today()->toDateString();
        $counts = Devotion::query()->selectRaw(
            'COUNT(*) AS total, SUM(CASE WHEN published_at IS NULL THEN 1 ELSE 0 END) AS drafts, SUM(CASE WHEN DATE(published_at) > ? THEN 1 ELSE 0 END) AS scheduled, SUM(CASE WHEN DATE(published_at) <= ? THEN 1 ELSE 0 END) AS published',
            [$today, $today]
        )->first();

        return [
            'stats' => [
                ['label' => 'Total Devotions', 'count' => (int) $counts->total, 'icon' => 'heroicon-o-rectangle-stack'],
                ['label' => 'Published', 'count' => (int) $counts->published, 'icon' => 'heroicon-o-book-open'],
                ['label' => 'Scheduled', 'count' => (int) $counts->scheduled, 'icon' => 'heroicon-o-calendar-days'],
                ['label' => 'Drafts', 'count' => (int) $counts->drafts, 'icon' => 'heroicon-o-document-text'],
            ],
            'upcoming' => Devotion::query()->whereDate('published_at', '>', $today)
                ->orderBy('published_at')->orderBy('id')->first(['id', 'title', 'published_at']),
        ];
    }
}
