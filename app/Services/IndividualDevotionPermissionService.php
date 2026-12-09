<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class IndividualDevotionPermissionService
{
    public function save(?User $record, array $data): User
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        return DB::transaction(function () use ($record, $data): User {
            $user = $record ? User::query()->lockForUpdate()->findOrFail($record->getKey()) : new User();
            $before = $user->staff_permissions ?? [];
            $role = $data['role'] ?? $user->role;
            abort_unless(in_array($role, ['admin', 'instructor', 'devotion_admin', 'student'], true), 422);
            $after = array_values(array_diff($before, ['devotions.manage']));
            if ($role === 'instructor' && ($data['individual_devotion_access'] ?? false) === true) {
                $after[] = 'devotions.manage';
            }
            if ($role === 'student') {
                $after = [];
            }
            unset($data['individual_devotion_access'], $data['staff_permissions']);
            $user->fill($data);
            $user->staff_permissions = $after;
            $user->save();

            if ($before !== $after) {
                DB::table('staff_permission_audits')->insert([
                    'actor_id' => auth()->id(),
                    'subject_id' => $user->id,
                    'before' => json_encode($before, JSON_THROW_ON_ERROR),
                    'after' => json_encode($after, JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            }
            return $user;
        });
    }
}
