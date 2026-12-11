<?php

namespace Tests\Feature;

use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndependentCourseEligibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_courses_do_not_depend_on_each_other(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
        ]);

        $first = Lesson::create([
            'title' => 'Kuomba',
            'slug' => 'independent-prayer',
            'is_published' => true,
        ]);

        $second = Lesson::create([
            'title' => 'Biblia',
            'slug' => 'independent-bible',
            'is_published' => true,
            'prerequisite_lesson_id' => $first->id,
        ]);

        $third = Lesson::create([
            'title' => 'Unabii',
            'slug' => 'independent-prophecy',
            'is_published' => true,
            'prerequisite_lesson_id' => $second->id,
        ]);

        $this->assertFalse(
            $first->isCompletedBy($student)
        );

        $this->assertFalse(
            $second->isCompletedBy($student)
        );

        foreach ([$first, $second, $third] as $lesson) {
            $this->assertTrue(
                $lesson->canBeStartedBy($student)
            );
        }

        $this->assertDatabaseCount(
            'lesson_enrollments', 0
        );

        $this->assertDatabaseCount(
            'lesson_progress', 0
        );

        $this->assertDatabaseCount(
            'certificates', 0
        );
    }
}
