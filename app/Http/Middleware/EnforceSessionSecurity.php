<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\SessionSecurity;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionSecurity
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('session_security.enabled') || ! $request->hasSession()) {
            return $next($request);
        }

        $guard = Auth::guard('web');
        $user = $guard->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        $security = app(SessionSecurity::class);

        if (($security->isStaff($user) && $guard->viaRemember())
            || $security->status($request, $user)['remaining_seconds'] <= 0) {
            $login = $security->loginUrl($request, $user);
            $security->logout($request);

            if ($request->expectsJson() || $request->header('X-Livewire')) {
                return response()->json(['message' => 'Session expired.', 'login_url' => $login], 401)
                    ->header('Cache-Control', 'no-store');
            }

            return redirect()->to($login)->with('status', 'Your session expired. Please sign in again.');
        }

        return $next($request);
    }
}
