<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\IndividualDevotionPermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class IndividualDevotionPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_grant_and_revoke_individual_access_with_audit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $service = app(IndividualDevotionPermissionService::class);
        $user = $service->save(null, [
            'name' => 'Devotion Editor',
            'email' => 'devotion-editor@example.test',
            'password' => 'test-password',
            'role' => 'instructor',
            'individual_devotion_access' => true,
        ]);
        $other = User::factory()->create(['role' => 'instructor']);
        $this->assertSame('instructor', $user->fresh()->role);
        $this->assertTrue($user->fresh()->hasStaffPermission('devotions.manage'));
        $this->assertFalse($other->fresh()->hasStaffPermission('devotions.manage'));
        $this->assertFalse($user->fresh()->hasStaffPermission('prayers.manage'));
        $service->save($user, ['role' => 'instructor', 'individual_devotion_access' => false]);
        $this->assertFalse($user->fresh()->hasStaffPermission('devotions.manage'));
        $audits = DB::table('staff_permission_audits')->where('subject_id', $user->id)->orderBy('id')->get();
        $this->assertCount(2, $audits);
        $this->assertEquals($admin->id, $audits[0]->actor_id);
        $this->assertSame(['devotions.manage'], json_decode($audits[0]->after, true));
        $this->assertSame([], json_decode($audits[1]->after, true));
    }

    public function test_student_demotion_clears_grants_and_forged_input_cannot_grant_prayer_access(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $user = User::factory()->create(['role' => 'instructor']);
        $service = app(IndividualDevotionPermissionService::class);
        $service->save($user, [
            'role' => 'instructor',
            'individual_devotion_access' => true,
            'staff_permissions' => ['prayers.manage'],
        ]);
        $this->assertSame(['devotions.manage'], $user->fresh()->staff_permissions);
        $service->save($user, ['role' => 'student', 'individual_devotion_access' => true]);
        $this->assertSame([], $user->fresh()->staff_permissions);
        $service->save($user, ['role' => 'instructor', 'individual_devotion_access' => false]);
        $this->assertFalse($user->fresh()->hasStaffPermission('devotions.manage'));
    }

    public function test_instructor_cannot_grant_permissions(): void
    {
        $user = User::factory()->create(['role' => 'instructor']);
        $this->actingAs($user);
        $this->expectException(HttpException::class);
        app(IndividualDevotionPermissionService::class)->save($user, ['individual_devotion_access' => true]);
    }
}
