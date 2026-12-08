<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'google_id',
        'facebook_id',
        'avatar',
        'ministry_name',
        'ministry_bio',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'staff_permissions' => 'array',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Filament Admin Access
    |--------------------------------------------------------------------------
    | Admins can access everything.
    | Instructors can access /admin but resources are restricted by each Resource.
    | Students cannot access /admin.
    */
    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => in_array($this->role, ['admin', 'instructor'], true),
            'devotions' => $this->hasStaffPermission('devotions.manage'),
            default => false,
        };
    }

    public const STAFF_PERMISSIONS = [
        'devotions.manage' => 'Manage and publish devotions',
        'prayers.manage' => 'Manage prayer requests (including private requests and deletion)',
    ];

    public function hasStaffPermission(string $permission): bool
    {
        if ($permission === 'devotions.manage') {
            return in_array($this->role, ['admin', 'devotion_admin'], true)
                || ($this->role === 'instructor'
                    && in_array($permission, $this->staff_permissions ?? [], true));
        }

        return array_key_exists($permission, self::STAFF_PERMISSIONS)
            && ($this->role === 'admin'
                || ($this->role === 'devotion_admin'
                    && in_array($permission, $this->staff_permissions ?? [], true)));
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->isDirty('role') && $user->role === 'student' && $user->staff_permissions !== null) {
                $user->staff_permissions = [];
            }
        });
    }

    public function getFilamentName(): string
    {
        return $this->name ?: 'Admin';
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->avatar
            ? asset('storage/' . $this->avatar)
            : null;
    }

    /*
    |--------------------------------------------------------------------------
    | Lesson / Instructor Relationships
    |--------------------------------------------------------------------------
    */

    // Legacy relationship kept for compatibility with the existing
    // lessons.instructor_id field.
    public function instructorLessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'instructor_id');
    }

    // Lessons where this instructor is the lead/supervising instructor.
    public function ledLessons(): HasMany
    {
        return $this->hasMany(
            Lesson::class,
            'lead_instructor_id'
        );
    }

    // Lessons where this instructor belongs to the follow-up team.
    public function followUpLessons(): BelongsToMany
    {
        return $this->belongsToMany(
            Lesson::class,
            'lesson_follow_up_instructor',
            'instructor_id',
            'lesson_id'
        )->withTimestamps();
    }

    // Student enrollments currently assigned to this instructor.
    public function assignedLessonEnrollments(): HasMany
    {
        return $this->hasMany(
            LessonEnrollment::class,
            'follow_up_instructor_id'
        );
    }

    public function lessonEnrollments(): HasMany
    {
        return $this->hasMany(LessonEnrollment::class);
    }

    public function studentFollowUps(): HasMany
    {
        return $this->hasMany(
            StudentFollowUp::class,
            'instructor_id'
        );
    }

    public function enrolledLessons(): BelongsToMany
    {
        return $this->belongsToMany(Lesson::class, 'lesson_enrollments')
            ->withPivot([
                'enrolled_at',
                'follow_up_instructor_id',
                'instructor_assigned_at',
                'follow_up_status',
                'next_follow_up_at',
                'last_follow_up_at',
            ])
            ->withTimestamps();
    }
}
