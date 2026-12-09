<?php

namespace Tests\Feature;

use App\Filament\Pages\DevotionsWorkspace;
use App\Filament\Resources\DevotionResource\Pages\ListDevotions;
use App\Models\Devotion;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UnifiedDevotionsNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_workspace_is_hidden_and_old_url_redirects(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->assertFalse(DevotionsWorkspace::shouldRegisterNavigation());
        $this->get('/admin/devotions-workspace')->assertRedirect('/admin/devotions');
        $this->get('/admin/devotions')->assertOk();
    }

    public function test_legacy_workspace_does_not_expand_instructor_permissions(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'instructor']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->get('/admin/devotions-workspace')->assertForbidden();
        $this->get('/admin/devotions')->assertForbidden();
    }

    public function test_publication_tabs_scope_table_records(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $records = [];
        foreach (['published' => today(), 'scheduled' => today()->addDay(), 'drafts' => null] as $status => $date) {
            $records[$status] = Devotion::query()->create([
                'title' => ucfirst($status).' example',
                'slug' => $status.'-example',
                'content' => '<p>Test</p>',
                'published_at' => $date,
            ]);
        }

        $page = Livewire::test(ListDevotions::class)
            ->assertCanSeeTableRecords(array_values($records));

        foreach ($records as $status => $record) {
            $page->set('activeTab', $status)
                ->assertCanSeeTableRecords([$record])
                ->assertCanNotSeeTableRecords(array_values(array_diff_key($records, [$status => true])));
        }
    }

    public function test_direct_scheduled_url_does_not_render_published_records(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $published = $this->makeDevotion('Published URL example', today());

        $this->get('/admin/devotions?activeTab=scheduled')
            ->assertOk()
            ->assertDontSee($published->title);

        Livewire::withQueryParams(['activeTab' => 'scheduled'])
            ->test(ListDevotions::class)
            ->assertSet('activeTab', 'scheduled')
            ->assertCanNotSeeTableRecords([$published])
            ->set('activeTab', 'invalid-status')
            ->assertSet('activeTab', 'all')
            ->assertCanSeeTableRecords([$published]);
    }

    public function test_scheduled_and_recent_tabs_have_correct_default_order(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $later = $this->makeDevotion('Later publication', today()->addDays(5));
        $sooner = $this->makeDevotion('Sooner publication', today()->addDay());
        $draft = $this->makeDevotion('Newest draft', null);

        Livewire::test(ListDevotions::class)
            ->set('activeTab', 'scheduled')
            ->assertCanSeeTableRecords([$sooner, $later], inOrder: true)
            ->assertCanNotSeeTableRecords([$draft])
            ->set('activeTab', 'recent')
            ->assertCanSeeTableRecords([$draft, $sooner, $later], inOrder: true);
    }

    private function makeDevotion(string $title, $date): Devotion
    {
        return Devotion::query()->create([
            'title' => $title,
            'slug' => \Illuminate\Support\Str::slug($title),
            'content' => '<p>Test</p>',
            'published_at' => $date,
        ]);
    }
}
