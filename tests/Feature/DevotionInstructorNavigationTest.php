<?php

namespace Tests\Feature;

use App\Filament\Resources\DevotionResource;
use App\Filament\Resources\PrayerRequestResource;
use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevotionInstructorNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_granted_instructor_can_open_devotions_inside_existing_panel(): void
    {
        $instructor = User::factory()->create(['role' => 'instructor']);
        $instructor->staff_permissions = ['devotions.manage'];
        $instructor->save();
        $this->actingAs($instructor);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->assertTrue(DevotionResource::canViewAny());
        $this->assertTrue(DevotionResource::canCreate());
        $this->assertTrue(DevotionResource::shouldRegisterNavigation());
        $this->assertFalse(PrayerRequestResource::canViewAny());
        $this->assertFalse(UserResource::canViewAny());

        $url = DevotionResource::getUrl('index', panel: 'admin');
        $this->assertStringContainsString('/admin/devotions', $url);
        $this->get($url)
            ->assertOk()
            ->assertSee('My Lessons')
            ->assertSee('Student Join Links')
            ->assertSee('Assigned Students');
    }

    public function test_ungranted_and_revoked_instructor_cannot_open_devotions(): void
    {
        $instructor = User::factory()->create(['role' => 'instructor']);
        $this->actingAs($instructor);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $url = DevotionResource::getUrl('index', panel: 'admin');

        $this->assertFalse(DevotionResource::shouldRegisterNavigation());
        $this->get($url)->assertForbidden();

        $instructor->staff_permissions = ['devotions.manage'];
        $instructor->save();
        $this->actingAs($instructor->fresh());
        $this->get($url)->assertOk();

        $instructor->staff_permissions = [];
        $instructor->save();
        $this->actingAs($instructor->fresh());
        $this->get($url)->assertForbidden();
    }

    public function test_devotion_administrator_retains_dedicated_workspace(): void
    {
        $user = User::factory()->create(['role' => 'devotion_admin']);
        $this->actingAs($user);
        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
        Filament::setCurrentPanel(Filament::getPanel('devotions'));
        $this->assertTrue(DevotionResource::canViewAny());
        $this->assertTrue($user->canAccessPanel(Filament::getPanel('devotions')));
    }
}
