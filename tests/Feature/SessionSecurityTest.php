<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SessionSecurity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'session_security.enabled' => true,
            'session_security.staff_idle_minutes' => 30,
            'session_security.student_idle_minutes' => 120,
            'session_security.staff_max_minutes' => 480,
            'session_security.warning_seconds' => 120,
            'cache.default' => 'array',
        ]);
    }

    private function start(string $role = 'admin'): array
    {
        $this->actingAs(User::factory()->create(['role' => $role]), 'web');

        return $this->getJson(route('session-security.status'))->assertOk()->json();
    }

    private function activity(string $generation)
    {
        return $this->postJson(route('session-security.activity'), [], ['X-Session-Generation' => $generation]);
    }

    public function test_background_status_requests_do_not_extend_staff_idle_deadline(): void
    {
        $state = $this->start();
        $this->assertSame(1800, $state['remaining_seconds']);
        $this->assertSame(120, $state['warning_seconds']);
        $this->travel(28)->minutes();
        $this->getJson(route('session-security.status'))->assertOk()->assertJsonPath('remaining_seconds', 120);
        $this->travel(2)->minutes();
        $this->getJson(route('session-security.status'))->assertUnauthorized();
        $this->assertGuest('web');
    }

    public function test_activity_renews_idle_deadline_but_not_absolute_staff_limit(): void
    {
        $state = $this->start('instructor');
        for ($i = 0; $i < 16; $i++) {
            $this->travel(29)->minutes();
            $this->activity($state['generation'])->assertOk();
        }
        $this->travel(15)->minutes();
        $this->activity($state['generation'])->assertOk()->assertJsonPath('remaining_seconds', 60)
            ->assertJsonPath('absolute_limit', true);
        $this->travel(1)->minutes();
        $this->activity($state['generation'])->assertUnauthorized();
        $this->assertGuest('web');
    }

    public function test_student_has_two_hour_idle_limit_without_staff_absolute_limit(): void
    {
        $state = $this->start('student');
        $this->assertSame(7200, $state['remaining_seconds']);
        for ($i = 0; $i < 5; $i++) {
            $this->travel(100)->minutes();
            $this->activity($state['generation'])->assertOk()->assertJsonPath('remaining_seconds', 7200)
                ->assertJsonPath('absolute_limit', false);
        }
        $this->travel(120)->minutes();
        $this->getJson(route('session-security.status'))->assertUnauthorized();
        $this->assertGuest('web');
    }

    public function test_expired_administrative_page_redirects_to_its_login(): void
    {
        $this->start('admin');
        $this->travel(30)->minutes();
        $this->get('/admin/devotions')->assertRedirect(route('filament.admin.auth.login'));
        $this->assertGuest('web');
    }

    public function test_expired_devotion_admin_redirects_to_dedicated_login(): void
    {
        $this->start('devotion_admin');
        $this->travel(30)->minutes();
        $this->get('/devotions-workspace/devotions')->assertRedirect(route('filament.devotions.auth.login'));
        $this->assertGuest('web');
    }

    public function test_stale_generation_cannot_renew_or_log_out_current_session(): void
    {
        $state = $this->start();
        $this->activity('old-generation')->assertConflict();
        $this->postJson(route('session-security.logout'), [], ['X-Session-Generation' => 'old-generation'])->assertConflict();
        $this->getJson(route('session-security.status'))->assertOk()->assertJsonPath('generation', $state['generation']);
        $this->assertAuthenticated('web');
    }

    public function test_security_logout_invalidates_session_and_revokes_generation(): void
    {
        $state = $this->start();
        $user = Auth::guard('web')->user();
        $pointer = session(SessionSecurity::KEY);
        $token = session()->token();
        $this->postJson(route('session-security.logout'), [], ['X-Session-Generation' => $state['generation']])
            ->assertOk()->assertSessionMissing(SessionSecurity::KEY);
        $this->assertGuest('web');
        $this->assertNotSame($token, session()->token());
        $this->actingAs($user, 'web')->withSession([SessionSecurity::KEY => $pointer]);
        $this->getJson(route('session-security.status'))->assertUnauthorized();
    }

    public function test_standard_logout_revokes_generation_for_stale_tabs(): void
    {
        $this->start();
        $user = Auth::guard('web')->user();
        $pointer = session(SessionSecurity::KEY);
        $this->post(route('logout'))->assertRedirect('/');
        $this->assertGuest('web');
        $this->actingAs($user, 'web')->withSession([SessionSecurity::KEY => $pointer]);
        $this->getJson(route('session-security.status'))->assertUnauthorized();
    }

    public function test_missing_authoritative_state_requires_fresh_login(): void
    {
        $state = $this->start();
        Cache::forget('web-session-security:v1:'.$state['generation']);
        $this->activity($state['generation'])->assertUnauthorized();
        $this->assertGuest('web');
    }

    public function test_public_login_cannot_issue_persistent_remember_cookie(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'password' => 'password']);
        $response = $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => true]);
        $response->assertRedirect('/admin')->assertCookieExpired(Auth::guard('web')->getRecallerName());
        $this->assertAuthenticatedAs($user, 'web');
        $this->getJson(route('session-security.status'))->assertOk()->assertJsonPath('remaining_seconds', 1800);
    }

    public function test_session_endpoints_require_authentication(): void
    {
        $this->getJson(route('session-security.status'))->assertUnauthorized();
        $this->postJson(route('session-security.activity'))->assertUnauthorized();
        $this->postJson(route('session-security.logout'))->assertUnauthorized();
    }
}
