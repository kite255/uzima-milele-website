<?php

namespace App\Filament\Pages;

use App\Filament\Resources\DevotionResource;
use Filament\Pages\Page;

class DevotionsWorkspace extends Page
{
    protected static string $view = 'filament.pages.devotions-workspace';

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->redirect(DevotionResource::getUrl('index', panel: 'admin'));
    }
}
