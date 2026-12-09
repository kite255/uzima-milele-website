<?php

namespace Tests\Feature;

use App\Filament\Resources\DevotionResource;
use App\Filament\Resources\PrayerRequestResource;
use App\Filament\Resources\UserResource;
use App\Models\PrayerRequest;
use App\Models\User;
use Filament\Facades\Filament;
use Tests\TestCase;

class StaffPermissionsTest extends TestCase
{
    public function test_devotion_staff_permissions_are_denied_by_default_and_revocable(): void
    {
        $user = new User(['role' => 'devotion_admin']);
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('devotions'));

        $this->assertTrue(DevotionResource::canCreate());
        $this->assertFalse(PrayerRequestResource::canViewAny());
        $this->assertFalse(UserResource::canViewAny());
        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));

        $user->staff_permissions = ['prayers.manage'];
        $this->assertTrue(PrayerRequestResource::canViewAny());
        $this->assertTrue(PrayerRequestResource::canEdit(new PrayerRequest()));
        $this->assertFalse(UserResource::canViewAny());

        $user->staff_permissions = [];
        $this->assertFalse(PrayerRequestResource::canViewAny());
        $this->assertFalse(PrayerRequestResource::canEdit(new PrayerRequest()));
        $this->assertFalse(PrayerRequestResource::canDeleteAny());
    }

    public function test_permission_is_not_mass_assignable_or_available_to_students(): void
    {
        $user = new User(['role' => 'student', 'staff_permissions' => ['prayers.manage']]);
        $this->assertNull($user->staff_permissions);
        $user->staff_permissions = ['prayers.manage'];
        $this->assertFalse($user->hasStaffPermission('prayers.manage'));
        $this->assertFalse($user->hasStaffPermission('unknown'));
    }

    public function test_admin_retains_access_and_instructor_cannot_manage_prayers(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new User(['role' => 'admin']));
        $this->assertTrue(PrayerRequestResource::canViewAny());
        $this->assertTrue(DevotionResource::canCreate());

        $this->actingAs(new User(['role' => 'instructor']));
        $this->assertFalse(PrayerRequestResource::canViewAny());
        $this->assertFalse(DevotionResource::canCreate());
    }

    public function test_individual_devotion_grant_does_not_change_instructor_role(): void
    {
        $granted = new User(['role' => 'instructor']);
        $granted->staff_permissions = ['devotions.manage'];
        $denied = new User(['role' => 'instructor']);
        $panel = Filament::getPanel('devotions');

        $this->assertTrue($granted->canAccessPanel($panel));
        $this->assertFalse($denied->canAccessPanel($panel));
        $this->assertTrue($granted->canAccessPanel(Filament::getPanel('admin')));
        Filament::setCurrentPanel($panel);
        $this->actingAs($granted);
        $this->assertTrue(DevotionResource::canCreate());
        $this->assertFalse(PrayerRequestResource::canViewAny());
        $this->assertFalse(UserResource::canViewAny());
        $this->assertSame('instructor', $granted->role);
        $granted->staff_permissions = [];
        $this->assertFalse(DevotionResource::canCreate());
        $this->assertFalse($granted->canAccessPanel($panel));
        $this->actingAs($denied);
        $this->assertFalse(DevotionResource::canCreate());
        $denied->role = 'student';
        $denied->staff_permissions = ['devotions.manage'];
        $this->assertFalse($denied->canAccessPanel($panel));
    }
}
