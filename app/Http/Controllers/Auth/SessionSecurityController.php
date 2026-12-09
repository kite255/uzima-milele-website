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
        return response()->json($security->touch($request, $request->user()))
            ->header('Cache-Control', 'no-store');
    }

    public function logout(Request $request, SessionSecurity $security): JsonResponse
    {
        $login = $security->loginUrl($request, $request->user());
        $security->logout($request);

        return response()->json(['login_url' => $login])->header('Cache-Control', 'no-store');
    }
}
