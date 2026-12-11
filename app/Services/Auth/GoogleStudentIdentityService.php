<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class GoogleStudentIdentityService
{
    public function resolve(
        string $subject,
        string $email,
        ?string $name = null,
    ): ?User {
        $email = strtolower(trim($email));

        if (
            $subject === '' ||
            strlen($subject) > 255 ||
            strlen($email) > 255 ||
            ! filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            return null;
        }

        // The caller must verify the Google identity before
        // invoking this service.
        try {
            return $this->resolveIdentity(
                $subject, $email, $name
            );
        } catch (UniqueConstraintViolationException) {
            // A simultaneous registration may have created
            // the account. Resolve again without duplication.
            return $this->resolveIdentity(
                $subject, $email, $name
            );
        }
    }

    private function resolveIdentity(
        string $subject,
        string $email,
        ?string $name,
    ): ?User {
        return DB::transaction(function () use (
            $subject, $email, $name
        ) {
            $linked = User::query()
                ->where('google_id', $subject)
                ->lockForUpdate()
                ->first();

            if ($linked) {
                return $linked->role === 'student'
                    ? $linked : null;
            }

            $matches = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->lockForUpdate()
                ->limit(2)
                ->get();

            if ($matches->count() > 1) {
                return null;
            }

            $existing = $matches->first();

            if ($existing) {
                if (
                    $existing->role !== 'student' ||
                    $existing->email_verified_at === null ||
                    ! str_ends_with($email, '@gmail.com') ||
                    $existing->google_id !== null
                ) {
                    return null;
                }

                $existing->update([
                    'google_id' => $subject,
                ]);

                return $existing;
            }

            // Limit seamless registration to Gmail identities.
            // Other email providers require separate verification.
            if (! str_ends_with($email, '@gmail.com')) {
                return null;
            }

            $student = new User();

            $student->forceFill([
                'name' => Str::limit(
                    trim($name ?? '') ?: 'Mwanafunzi',
                    255,
                    ''
                ),
                'email' => $email,
                'password' => Hash::make(Str::random(64)),
                'role' => 'student',
                'google_id' => $subject,
                'email_verified_at' => now(),
            ]);

            $student->save();

            return $student;
        }, 3);
    }
}
