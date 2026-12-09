<?php

namespace App\Filament\Pages;

use App\Filament\Resources\DevotionResource;
use App\Models\Devotion;
use Filament\Pages\Page;

class DevotionsWorkspace extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Content Management';

    protected static ?string $navigationLabel = 'Devotions Workspace';

    protected static ?string $title = 'Devotions Workspace';

    protected static ?int $navigationSort = 0;

    protected static string $view = 'filament.pages.devotions-workspace';

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);

        $today = today();

        return [
            'total' => Devotion::query()->count(),
            'undated' => Devotion::query()->whereNull('published_at')->count(),
            'scheduled' => Devotion::query()->whereDate('published_at', '>', $today)->count(),
            'published' => Devotion::query()->published()->count(),
            'upcoming' => Devotion::query()->whereDate('published_at', '>', $today)
                ->orderBy('published_at')->orderBy('id')->limit(5)->get(),
            'recent' => Devotion::query()->latest('id')->limit(8)->get(),
            'listUrl' => DevotionResource::getUrl('index'),
            'createUrl' => DevotionResource::getUrl('create'),
        ];
    }
}
