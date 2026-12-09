<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SessionSecurity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionSecurityController extends Controller
{
    public function status(Request $request, SessionSecurity $security): JsonResponse
    {
        return response()->json($security->status($request, $request->user()))
            ->header('Cache-Control', 'no-store');
    }

    public function activity(Request $request, SessionSecurity $security): JsonResponse
    {
        $this->verifyGeneration($request, $security);

        return response()->json($security->touch($request, $request->user()))
            ->header('Cache-Control', 'no-store');
    }

    public function logout(Request $request, SessionSecurity $security): JsonResponse
    {
        $this->verifyGeneration($request, $security);

        $login = $security->loginUrl($request, $request->user());
        $security->logout($request);

        return response()->json(['login_url' => $login])->header('Cache-Control', 'no-store');
    }
    private function verifyGeneration(Request $request, SessionSecurity $security): void
    {
        $current = $security->status($request, $request->user())['generation'];
        abort_unless($request->header('X-Session-Generation') === $current, 409);
    }
}
