<?php

namespace App\Filament\Resources\DevotionResource\Pages;

use App\Filament\Resources\DevotionResource;
use App\Filament\Resources\DevotionResource\Widgets\DevotionStats;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListDevotions extends ListRecords
{
    protected static string $resource = DevotionResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All Devotions'),
            'published' => Tab::make('Published')
                ->modifyQueryUsing(fn (Builder $query) => $query->published()),
            'scheduled' => Tab::make('Scheduled')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('published_at', '>', today())->orderBy('published_at')),
            'drafts' => Tab::make('Drafts')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('published_at')),
            'recent' => Tab::make('Recently Created')
                ->modifyQueryUsing(fn (Builder $query) => $query->orderByDesc('id')),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [DevotionStats::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New Devotion'),
        ];
    }
}
