<?php

namespace App\Filament\Resources\DevotionResource\Pages;

use App\Filament\Resources\DevotionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDevotions extends ListRecords
{
    protected static string $resource = DevotionResource::class;

    protected function getHeaderWidgets(): array
    {
        return [\App\Filament\Resources\DevotionResource\Widgets\DevotionStats::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
