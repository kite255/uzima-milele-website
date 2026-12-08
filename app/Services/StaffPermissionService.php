<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class StaffPermissionService
{
    public function save(?User $record, array $data): User
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        return DB::transaction(function () use ($record, $data): User {
            $user = $record ? User::query()->lockForUpdate()->findOrFail($record->getKey()) : new User();
            $before = $user->staff_permissions ?? [];
            $oldRole = $user->role;
            $role = $data['role'] ?? $oldRole;
            abort_unless(in_array($role, ['admin', 'student', ...User::ASSIGNABLE_STAFF_ROLES], true), 422);
            abort_if($user->exists && $user->id === auth()->id() && $role !== $oldRole, 403);
            $requested = $data['staff_permissions'] ?? $before;
            abort_unless(is_array($requested), 422);
            $after = in_array($role, User::ASSIGNABLE_STAFF_ROLES, true)
                ? array_values(array_intersect(array_keys(User::STAFF_PERMISSIONS), array_filter($requested, 'is_string')))
                : [];
            unset($data['staff_permissions']);
            $user->fill($data);
            $user->staff_permissions = $after;
            $user->save();

            if ($before !== $after || $oldRole !== $role) {
                DB::table('staff_permission_audits')->insert([
                    'actor_id' => auth()->id(),
                    'subject_id' => $user->id,
                    'before' => json_encode(['role' => $oldRole, 'permissions' => $before], JSON_THROW_ON_ERROR),
                    'after' => json_encode(['role' => $role, 'permissions' => $after], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            }

            return $user;
        });
    }
}
