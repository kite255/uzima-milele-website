<?php

namespace Tests\Feature;

use App\Models\Devotion;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DevotionThumbnailTest extends TestCase
{
    public function test_thumbnail_uses_public_image_when_available(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('devotions/example.jpg', 'test-image');
        $record = new Devotion(['title' => 'Example', 'image' => 'storage/devotions/example.jpg']);

        $html = view('filament.tables.columns.devotion-thumbnail', [
            'getRecord' => fn () => $record,
        ])->render();

        $this->assertStringContainsString(Storage::disk('public')->url('devotions/example.jpg'), $html);
        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringContainsString('x-on:error.once', $html);
        $this->assertStringContainsString('naturalWidth > 0', $html);
        $this->assertStringContainsString('visibility:hidden', $html);
    }

    public function test_thumbnail_uses_placeholder_for_missing_image(): void
    {
        Storage::fake('public');
        foreach ([null, 'devotions/missing.jpg'] as $image) {
            $record = new Devotion(['title' => 'Missing image', 'image' => $image]);
            $html = view('filament.tables.columns.devotion-thumbnail', [
                'getRecord' => fn () => $record,
            ])->render();

            $this->assertStringContainsString('<svg viewBox="0 0 44 44"', $html);
            $this->assertStringNotContainsString('<img', $html);
        }

        $this->assertFileExists(public_path('images/devotion-placeholder.svg'));
    }
}
