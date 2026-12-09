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

    public function test_narrow_row_preserves_publication_and_email_details(): void
    {
        Storage::fake('public');
        $record = new Devotion([
            'title' => 'Responsive devotion',
            'scripture_reference' => 'John 14:27',
            'published_at' => today()->addDay(),
        ]);
        $record->setRelation('latestDevotionCampaign', new \App\Models\EmailCampaign([
            'status' => 'completed',
            'total_recipients' => 269,
            'sent_count' => 267,
            'failed_count' => 2,
        ]));

        $html = view('filament.tables.columns.devotion-thumbnail', [
            'getRecord' => fn () => $record,
        ])->render();

        $this->assertStringContainsString('xl:hidden', $html);
        $this->assertStringContainsString('Responsive devotion', $html);
        $this->assertStringContainsString('John 14:27', $html);
        $this->assertStringContainsString('Scheduled', $html);
        $this->assertStringContainsString(today()->addDay()->format('d M Y'), $html);
        $this->assertStringContainsString('Email campaign', $html);
        $this->assertStringContainsString('267 / 269 sent', $html);
        $this->assertStringContainsString('2 failed', $html);
        $this->assertStringContainsString('Completed with failures', $html);
    }
}
