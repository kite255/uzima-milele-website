<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Auth\GoogleStudentIdentityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnifiedGoogleIdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_google_student_has_one_account_across_platforms(): void
    {
        $service = app(GoogleStudentIdentityService::class);

        $website = $service->resolve(
            subject: 'shared-google-subject',
            email: 'shared@gmail.com',
            name: 'Test Student',
            studentsOnly: false,
        );

        $this->assertNotNull($website);

        $mobile = $service->resolve(
            subject: 'shared-google-subject',
            email: 'shared@gmail.com',
        );

        $this->assertNotNull($mobile);
        $this->assertSame($website->id, $mobile->id);
        $this->assertSame('student', $mobile->role);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_linked_staff_can_use_website_but_not_student_api(): void
    {
        foreach (['admin', 'instructor'] as $role) {
            $staff = User::factory()->create([
                'role' => $role,
                'google_id' => 'linked-'.$role,
                'email_verified_at' => now(),
            ]);

            $service = app(GoogleStudentIdentityService::class);

            $website = $service->resolve(
                subject: $staff->google_id,
                email: $staff->email,
                studentsOnly: false,
            );

            $this->assertNotNull($website);
            $this->assertSame($staff->id, $website->id);
            $this->assertSame($role, $website->role);

            $this->assertNull(
                $service->resolve(
                    subject: $staff->google_id,
                    email: $staff->email,
                )
            );
        }
    }

    public function test_unlinked_staff_cannot_be_linked_by_email_alone(): void
    {
        $staff = User::factory()->create([
            'email' => 'staff@gmail.com',
            'role' => 'admin',
            'email_verified_at' => now(),
            'google_id' => null,
        ]);

        $result = app(GoogleStudentIdentityService::class)
            ->resolve(
                subject: 'new-staff-subject',
                email: $staff->email,
                studentsOnly: false,
            );

        $this->assertNull($result);
        $this->assertNull($staff->fresh()->google_id);
        $this->assertSame('admin', $staff->fresh()->role);
    }

    public function test_conflicting_google_identity_cannot_replace_existing_link(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'email' => 'existing@gmail.com',
            'email_verified_at' => now(),
            'google_id' => 'original-subject',
        ]);

        $result = app(GoogleStudentIdentityService::class)
            ->resolve(
                subject: 'conflicting-subject',
                email: $student->email,
                studentsOnly: false,
            );

        $this->assertNull($result);

        $this->assertSame(
            'original-subject',
            $student->fresh()->google_id
        );

        $this->assertDatabaseCount('users', 1);
    }

    public function test_unverified_existing_student_is_not_automatically_linked(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'email' => 'unverified@gmail.com',
            'email_verified_at' => null,
            'google_id' => null,
        ]);

        $result = app(GoogleStudentIdentityService::class)
            ->resolve(
                subject: 'unverified-subject',
                email: $student->email,
                studentsOnly: false,
            );

        $this->assertNull($result);
        $this->assertNull($student->fresh()->google_id);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_google_callback_without_state_cannot_authenticate(): void
    {
        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
        ]);

        $this->get(route('google.callback', [
            'code' => 'test-authorization-code',
        ]))->assertRedirect(route('login'))
          ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_callback_with_invalid_state_cannot_authenticate(): void
    {
        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
        ]);

        $this->withSession([
            'state' => 'expected-state',
        ])->get(route('google.callback', [
            'code' => 'test-authorization-code',
            'state' => 'incorrect-state',
        ]))->assertRedirect(route('login'))
          ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }
}
