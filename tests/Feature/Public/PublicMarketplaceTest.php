<?php

namespace Tests\Feature\Public;

use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\LessonStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Course;
use App\Models\GroupEnrollment;
use App\Models\Lesson;
use App\Models\StudyGroup;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_marketplace_returns_real_verified_teachers_and_hides_pii_and_drafts(): void
    {
        $teacher = User::factory()->create([
            'name' => 'أ. كريم الفيزياء',
            'email' => 'karim.private@motafawweq.test',
            'phone' => '01011223344',
            'role' => UserRole::TEACHER,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);

        TeacherProfile::forceCreate([
            'user_id' => $teacher->id,
            'name_ar' => 'أ. كريم الفيزياء',
            'name_en' => 'Mr. Karim Physics',
            'subject_ar' => 'الفيزياء',
            'subject_en' => 'Physics',
            'is_verified_educator' => true,
            'stages_taught' => ['الصف الثالث الثانوي'],
        ]);

        // Unverified teacher must NOT appear
        User::factory()->create([
            'name' => 'معلم غير مفعل',
            'role' => UserRole::TEACHER,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => null,
        ]);

        $publishedCourse = Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'فيزياء الثانوية العامة',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 300,
            'status' => CourseStatus::PUBLISHED,
        ]);

        // Draft course must NOT appear
        Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'مسودة سرية',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 999,
            'status' => CourseStatus::DRAFT,
        ]);

        Lesson::create([
            'teacher_id' => $teacher->id,
            'course_id' => $publishedCourse->id,
            'title_ar' => 'الدرس الأول',
            'status' => LessonStatus::PUBLISHED,
        ]);

        $group = StudyGroup::create([
            'teacher_id' => $teacher->id,
            'course_id' => $publishedCourse->id,
            'name_ar' => 'مجموعة الدقي',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'center_name' => 'سنتر الدقي',
            'join_code' => 'MKT-GRP-1',
            'status' => 'active',
        ]);

        $student = User::factory()->create([
            'role' => UserRole::STUDENT,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);

        GroupEnrollment::create([
            'study_group_id' => $group->id,
            'student_id' => $student->id,
            'student_name_ar' => $student->name,
            'status' => EnrollmentStatus::ENROLLED,
            'enrolled_at' => now(),
        ]);

        $res = $this->getJson('/api/v1/public/marketplace?subject=الفيزياء&search=كريم')
            ->assertOk()
            ->assertJsonPath('data.stats.totalTeachers', 1)
            ->assertJsonPath('data.stats.totalCourses', 1)
            ->assertJsonPath('data.stats.totalStudents', 1)
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.nameAr', 'أ. كريم الفيزياء')
            ->assertJsonPath('data.items.0.studentsCount', 1)
            ->assertJsonPath('data.items.0.coursesCount', 1)
            ->assertJsonPath('data.items.0.lessonsCount', 1)
            ->assertJsonPath('data.items.0.minPriceEgp', 300)
            ->assertJsonCount(1, 'data.items.0.courses');

        // Privacy: teacher email & phone must NEVER be exposed publicly
        $item = $res->json('data.items.0');
        $this->assertArrayNotHasKey('email', $item);
        $this->assertArrayNotHasKey('phone', $item);
    }
}
