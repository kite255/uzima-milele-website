<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SessionSecurity
{
    public const KEY = 'session_security';

    public function isStaff(User $user): bool
    {
        return in_array($user->role, ['admin', 'instructor', 'devotion_admin'], true);
    }

    private function cacheKey(string $generation): string
    {
        return 'web-session-security:v1:'.$generation;
    }

    private function ttl(): int
    {
        return max(1, config('session_security.staff_max_minutes'), config('session_security.staff_idle_minutes'), config('session_security.student_idle_minutes')) * 60 + 300;
    }

    public function revoke(Request $request): void
    {
        $generation = $request->session()->get(self::KEY.'.generation');

        if (is_string($generation)) {
            $key = $this->cacheKey($generation);
            Cache::lock($key.':lock', 10)->block(3, fn () => Cache::forget($key));
        }
    }

    public function start(Request $request, User $user): array
    {
        $this->revoke($request);

        $now = now()->timestamp;
        $state = [
            'user_id' => (string) $user->getAuthIdentifier(),
            'generation' => (string) Str::uuid(),
            'started_at' => $now,
            'activity_at' => $now,
        ];
        Cache::put($this->cacheKey($state['generation']), $state, $this->ttl());
        $request->session()->put(self::KEY, [
            'user_id' => $state['user_id'],
            'generation' => $state['generation'],
        ]);

        return $state;
    }

    public function state(Request $request, User $user): array
    {
        $pointer = $request->session()->get(self::KEY);

        if (! is_array($pointer) || ($pointer['user_id'] ?? null) !== (string) $user->getAuthIdentifier()
            || ! is_string($pointer['generation'] ?? null)) {
            // One-time initialization for sessions created before this release.
            return $this->start($request, $user);
        }

        $state = Cache::get($this->cacheKey($pointer['generation']));

        // Never renew a missing or revoked security record. Cache eviction
        // deliberately requires a fresh login.
        if (! is_array($state) || ($state['user_id'] ?? null) !== $pointer['user_id']) {
            return $pointer + ['started_at' => 0, 'activity_at' => 0];
        }

        return $state;
    }

    private function statusFor(array $state, User $user): array
    {
        $idleMinutes = $this->isStaff($user)
            ? config('session_security.staff_idle_minutes')
            : config('session_security.student_idle_minutes');
        $idleDeadline = $state['activity_at'] + max(1, $idleMinutes) * 60;
        $absoluteDeadline = $this->isStaff($user)
            ? $state['started_at'] + max(1, config('session_security.staff_max_minutes')) * 60
            : PHP_INT_MAX;
        $deadline = min($idleDeadline, $absoluteDeadline);

        return [
            'generation' => $state['generation'],
            'remaining_seconds' => $state['started_at'] <= 0 ? 0 : max(0, $deadline - now()->timestamp),
            'warning_seconds' => max(1, (int) config('session_security.warning_seconds')),
            'absolute_limit' => $absoluteDeadline <= $idleDeadline,
        ];
    }

    public function status(Request $request, User $user): array
    {
        return $this->statusFor($this->state($request, $user), $user);
    }

    public function touch(Request $request, User $user): array
    {
        $state = $this->state($request, $user);
        $key = $this->cacheKey($state['generation']);

        return Cache::lock($key.':lock', 10)->block(3, function () use ($request, $user, $key): array {
            $state = $this->state($request, $user);

            if ($this->statusFor($state, $user)['remaining_seconds'] <= 0) {
                return $this->statusFor($state, $user);
            }

            $state['activity_at'] = now()->timestamp;
            Cache::put($key, $state, $this->ttl());

            return $this->statusFor($state, $user);
        });
    }

    public function logout(Request $request): void
    {
        $this->revoke($request);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function loginUrl(Request $request, User $user): string
    {
        if ($request->is('devotions-workspace', 'devotions-workspace/*') || $user->role === 'devotion_admin') {
            return route('filament.devotions.auth.login');
        }

        if ($request->is('admin', 'admin/*') || $user->role === 'admin' || $user->role === 'instructor') {
            return route('filament.admin.auth.login');
        }

        return route('login');
    }
}
