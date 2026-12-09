<?php

namespace App\Filament\Resources\DevotionResource\Pages;

use App\Filament\Resources\DevotionResource;
use App\Models\Devotion;
use App\Services\DevotionEmailAutomationService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDevotion extends EditRecord
{
    protected static string $resource = DevotionResource::class;

    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($record, $data) {
            $locked = Devotion::query()->lockForUpdate()->findOrFail($record->getKey());
            if ($locked->published_at !== null && array_key_exists('published_at', $data) && blank($data['published_at'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'data.published_at' => 'An existing published or scheduled devotion cannot be reverted to a draft here.',
                ]);
            }
            return parent::handleRecordUpdate($locked, $data);
        });
    }

    protected function afterSave(): void
    {
        /** @var Devotion $devotion */
        $devotion = $this->record;

        app(
            DevotionEmailAutomationService::class
        )->sync(
            $devotion
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}