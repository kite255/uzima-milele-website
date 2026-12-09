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
}
