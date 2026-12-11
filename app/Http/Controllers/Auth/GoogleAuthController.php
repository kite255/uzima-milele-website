<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\GoogleStudentIdentityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request)
    {
        $request->session()->forget('lesson_auth_redirect');

        if ($request->filled('redirect')) {
            $redirect = (string) $request->query('redirect');

            if ($this->isSafeRedirect($redirect)) {
                $request->session()->put(
                    'lesson_auth_redirect',
                    $redirect
                );
            }
        }

        try {
            return Socialite::driver('google')
                ->scopes(['openid', 'profile', 'email'])
                ->with([
                    'prompt' => 'select_account',
                ])
                ->redirect();
        } catch (Throwable $e) {
            Log::error('Google redirect failed', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Imeshindikana kuanzisha Google login. Tafadhali jaribu tena.',
                ]);
        }
    }

    public function callback(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | Secure fix for hosting/proxy losing Google OAuth query parameters
        |--------------------------------------------------------------------------
        | Only runs on /auth/google/callback.
        | Only restores expected OAuth parameters.
        | Does not log sensitive OAuth code values.
        */
        if (
            $request->is('auth/google/callback') &&
            ! $request->filled('code') &&
            isset($_SERVER['REQUEST_URI']) &&
            str_contains($_SERVER['REQUEST_URI'], '?')
        ) {
            $queryString = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);

            if (! empty($queryString)) {
                parse_str($queryString, $rawQueryParams);

                $allowedKeys = [
                    'code',
                    'state',
                    'scope',
                    'authuser',
                    'prompt',
                    'error',
                    'error_description',
                ];

                $queryParams = array_intersect_key(
                    $rawQueryParams,
                    array_flip($allowedKeys)
                );

                if (! empty($queryParams)) {
                    $_SERVER['QUERY_STRING'] = http_build_query($queryParams);
                    $_GET = array_merge($_GET, $queryParams);
                    $_REQUEST = array_merge($_REQUEST, $queryParams);

                    $request->query->add($queryParams);
                }
            }
        }

        Log::info('Google callback received', [
            'has_code' => $request->filled('code'),
            'has_error' => $request->has('error'),
            'callback_path' => $request->path(),
            'query_keys' => array_keys($request->query()),
        ]);

        if ($request->has('error')) {
            Log::warning('Google login cancelled or denied', [
                'error' => $request->get('error'),
                'error_description' => $request->get('error_description'),
            ]);

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Umeghairi au umekataa kuingia kwa kutumia Google. Tafadhali jaribu tena.',
                ]);
        }

        if (! $request->filled('code')) {
            Log::warning('Google login callback missing code', [
                'callback_path' => $request->path(),
                'query_keys' => array_keys($request->query()),
                'request_uri_has_query' => isset($_SERVER['REQUEST_URI']) && str_contains($_SERVER['REQUEST_URI'], '?'),
            ]);

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Kuingia kwa kutumia Google hakukamilika. Tafadhali bonyeza tena kitufe cha Google au tumia dirisha jipya.',
                ]);
        }

        try {
            $googleUser = Socialite::driver('google')
                ->user();

            $email = $googleUser->getEmail();
            $subject = $googleUser->getId();
            $claims = $googleUser->getRaw();

            $verified = $claims['email_verified']
                ?? $claims['verified_email']
                ?? false;

            if (
                ! is_string($email) ||
                ! filter_var($email, FILTER_VALIDATE_EMAIL) ||
                ! is_string($subject) ||
                $subject === '' ||
                $verified !== true
            ) {
                return redirect()
                    ->route('login')
                    ->withErrors([
                        'email' => 'Utambulisho wa Google haujathibitishwa.',
                    ]);
            }

            $user = app(GoogleStudentIdentityService::class)
                ->resolve(
                    subject: $subject,
                    email: $email,
                    name: $googleUser->getName(),
                    studentsOnly: false,
                );

            if (! $user) {
                return redirect()
                    ->route('login')
                    ->withErrors([
                        'email' => 'Imeshindikana kuthibitisha akaunti yako. Tafadhali ingia kwa barua pepe na nenosiri au tumia huduma ya kurejesha nenosiri.',
                    ]);
            }

            Auth::login($user, ! config('session_security.enabled'));

            $request->session()->regenerate();

            $redirect = $request->session()->pull(
                'lesson_auth_redirect'
            );

            if ($this->isSafeRedirect($redirect)) {
                return redirect()->to($redirect);
            }

            return redirect()->intended('/dashboard');
        } catch (Throwable $e) {
            Log::error('Google login failed', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'callback_path' => $request->path(),
                'query_keys' => array_keys($request->query()),
            ]);

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Kuingia kwa kutumia Google kumeshindikana. Tafadhali jaribu tena au tumia barua pepe na nenosiri.',
                ]);
        }
    }

    private function isSafeRedirect(?string $redirect): bool
    {
        if (
            ! $redirect ||
            preg_match('/[\x00-\x20\x7f]/', $redirect) ||
            str_contains($redirect, '\\') ||
            Str::startsWith($redirect, '//')
        ) {
            return false;
        }

        if (Str::startsWith($redirect, '/')) {
            return true;
        }

        $base = rtrim(url('/'), '/');

        return $redirect === $base ||
            Str::startsWith($redirect, $base . '/');
    }
}
