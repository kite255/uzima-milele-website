<?php

namespace App\Filament\Resources\DevotionResource\Pages;

use App\Filament\Resources\DevotionResource;
use App\Filament\Resources\DevotionResource\Widgets\DevotionStats;
use App\Models\Devotion;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Table;
use Livewire\Attributes\Url;

class ListDevotions extends ListRecords
{
    protected static string $resource = DevotionResource::class;

    #[Url(as: 'activeTab', history: true)]
    public ?string $activeTab = null;

    public function mount(): void
    {
        $requestedTab = request()->query('activeTab');

        if (is_string($requestedTab)) {
            $this->activeTab = $requestedTab;
        }

        parent::mount();

        $this->activeTab = $this->normalizeTab($this->activeTab);
    }

    private function normalizeTab(?string $tab): string
    {
        return in_array($tab, ['all', 'published', 'scheduled', 'drafts', 'recent'], true)
            ? $tab : 'all';
    }

    public function updatedActiveTab(): void
    {
        $this->activeTab = $this->normalizeTab($this->activeTab);
        $this->resetPage();
    }

    public function getTabs(): array
    {
        abort_unless(DevotionResource::canViewAny(), 403);

        $today = today()->toDateString();
        $counts = Devotion::query()->selectRaw(
            'COUNT(*) AS total, SUM(CASE WHEN published_at IS NULL THEN 1 ELSE 0 END) AS drafts, SUM(CASE WHEN DATE(published_at) > ? THEN 1 ELSE 0 END) AS scheduled, SUM(CASE WHEN DATE(published_at) <= ? THEN 1 ELSE 0 END) AS published',
            [$today, $today]
        )->first();

        return [
            'all' => Tab::make('All Devotions')->badge((int) $counts->total),
            'published' => Tab::make('Published')->badge((int) $counts->published)
                ->modifyQueryUsing(fn (Builder $query) => $query->published()),
            'scheduled' => Tab::make('Scheduled')->badge((int) $counts->scheduled)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('published_at', '>', today())),
            'drafts' => Tab::make('Drafts')->badge((int) $counts->drafts)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('published_at')),
            'recent' => Tab::make('Recently Created'),
        ];
    }

    public function table(Table $table): Table
    {
        return parent::table($table)->defaultSort(fn (Builder $query): Builder => match ($this->activeTab) {
            'scheduled' => $query->orderBy('published_at')->orderBy('id'),
            'recent' => $query->orderByDesc('id'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        });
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
