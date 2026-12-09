<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SessionSecurity
{
    public const KEY = 'session_security';

    public function isStaff(User $user): bool
    {
        return in_array($user->role, ['admin', 'instructor', 'devotion_admin'], true);
    }

    public function start(Request $request, User $user): array
    {
        $now = now()->timestamp;
        $state = [
            'user_id' => (string) $user->getAuthIdentifier(),
            'generation' => (string) Str::uuid(),
            'started_at' => $now,
            'activity_at' => $now,
        ];
        $request->session()->put(self::KEY, $state);

        return $state;
    }

    public function state(Request $request, User $user): array
    {
        $state = $request->session()->get(self::KEY);

        if (! is_array($state) || ($state['user_id'] ?? null) !== (string) $user->getAuthIdentifier()) {
            return $this->start($request, $user);
        }

        return $state;
    }

    public function status(Request $request, User $user): array
    {
        $state = $this->state($request, $user);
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
            'remaining_seconds' => max(0, $deadline - now()->timestamp),
            'warning_seconds' => max(1, (int) config('session_security.warning_seconds')),
            'absolute_limit' => $absoluteDeadline <= $idleDeadline,
        ];
    }

    public function touch(Request $request, User $user): array
    {
        $state = $this->state($request, $user);
        $state['activity_at'] = now()->timestamp;
        $request->session()->put(self::KEY, $state);

        return $this->status($request, $user);
    }

    public function logout(Request $request): void
    {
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
