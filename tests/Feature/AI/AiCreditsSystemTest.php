<?php

namespace Tests\Feature\AI;

use App\Enums\CenterPlanTier;
use App\Enums\StudentPlanTier;
use App\Enums\TeacherPlanTier;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AiCreditPurchase;
use App\Models\AiProcessingJob;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\PlatformSubscriptionPlan;
use App\Models\StudentAiCourse;
use App\Models\StudentConvertedLecture;
use App\Models\StudentSubscription;
use App\Models\TeacherSubscription;
use App\Models\User;
use App\Models\UserAiCreditWallet;
use App\Services\V1\AI\AiCreditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AiCreditsSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function createActiveUser(UserRole $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);
    }

    public function test_pricing_catalog_matches_dec_2026_credit_plans_for_all_roles(): void
    {
        $response = $this->getJson('/api/v1/public/pricing-plans');
        $response->assertOk();

        $plans = collect($response->json('data'));

        // Student: Free 0/0, Plus 75/150, Pro 149/300
        $studentFree = $plans->first(fn ($p) => $p['targetRole'] === 'student' && $p['tierKey'] === 'free');
        $studentPlus = $plans->first(fn ($p) => $p['targetRole'] === 'student' && $p['tierKey'] === 'plus');
        $studentPro = $plans->first(fn ($p) => $p['targetRole'] === 'student' && $p['tierKey'] === 'pro');

        $this->assertNotNull($studentFree);
        $this->assertNotNull($studentPlus);
        $this->assertNotNull($studentPro);
        $this->assertEquals(0, $studentFree['priceEgp']);
        $this->assertEquals(0, $studentFree['monthlyAiCredits']);
        $this->assertEquals(75, $studentPlus['priceEgp']);
        $this->assertEquals(150, $studentPlus['monthlyAiCredits']);
        $this->assertEquals(149, $studentPro['priceEgp']);
        $this->assertEquals(300, $studentPro['monthlyAiCredits']);

        // Teacher: Free 0/0, Plus 199/150, Pro 299/300
        $teacherFree = $plans->first(fn ($p) => $p['targetRole'] === 'teacher' && $p['tierKey'] === 'free');
        $teacherPlus = $plans->first(fn ($p) => $p['targetRole'] === 'teacher' && $p['tierKey'] === 'plus');
        $teacherPro = $plans->first(fn ($p) => $p['targetRole'] === 'teacher' && $p['tierKey'] === 'pro');

        $this->assertEquals(0, $teacherFree['priceEgp']);
        $this->assertEquals(0, $teacherFree['monthlyAiCredits']);
        $this->assertEquals(199, $teacherPlus['priceEgp']);
        $this->assertEquals(150, $teacherPlus['monthlyAiCredits']);
        $this->assertEquals(299, $teacherPro['priceEgp']);
        $this->assertEquals(300, $teacherPro['monthlyAiCredits']);

        // Center: Free 0 (100u/3t/No AI), Plus 200 (No AI), Pro 400 (No AI)
        $centerFree = $plans->first(fn ($p) => $p['targetRole'] === 'center' && $p['tierKey'] === 'free');
        $centerPlus = $plans->first(fn ($p) => $p['targetRole'] === 'center' && $p['tierKey'] === 'plus');
        $centerPro = $plans->first(fn ($p) => $p['targetRole'] === 'center' && $p['tierKey'] === 'pro');

        $this->assertEquals(0, $centerFree['priceEgp']);
        $this->assertEquals(0, $centerFree['monthlyAiCredits']);
        $this->assertEquals(200, $centerPlus['priceEgp']);
        $this->assertEquals(0, $centerPlus['monthlyAiCredits']);
        $this->assertEquals(400, $centerPro['priceEgp']);
        $this->assertEquals(0, $centerPro['monthlyAiCredits']);

        // Center quotas check
        $this->assertSame(100, CenterPlanTier::FREE->maxUsers());
        $this->assertSame(3, CenterPlanTier::FREE->maxTeachers());
        $this->assertFalse(CenterPlanTier::PRO->allowsAiFeatures());
    }

    public function test_credit_calculation_rates_match_spec_audio_and_text(): void
    {
        // 1 credit = 1 audio minute = 0.31 EGP
        $this->assertEquals(1.0, AiCreditService::calculateAudioCredits(60));
        $this->assertEquals(50.0, AiCreditService::calculateAudioCredits(50 * 60));
        $this->assertEquals(0.5, AiCreditService::calculateAudioCredits(30));

        // 100-word page = 0.13 credit = 0.04 EGP; never zero
        $this->assertEquals(0.13, AiCreditService::calculateTextCredits(100));
        $this->assertEquals(0.13, AiCreditService::calculateTextCredits(5));
        $this->assertEquals(1.3, AiCreditService::calculateTextCredits(1000));
    }

    public function test_80_percent_warning_and_100_percent_hard_stop(): void
    {
        $teacher = $this->createActiveUser(UserRole::TEACHER);
        TeacherSubscription::create([
            'teacher_id' => $teacher->id,
            'plan_tier' => TeacherPlanTier::PLUS,
            'plan_name_ar' => 'باقة المعلم بلس',
            'plan_name_en' => 'Teacher Plus',
            'billing_period' => 'monthly',
            'amount_egp' => 199,
            'starts_at' => now(),
            'renews_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        /** @var AiCreditService $credits */
        $credits = app(AiCreditService::class);
        $initial = $credits->getFullWalletOverview($teacher);
        $this->assertEquals(150.0, $initial['remainingCredits']);
        $this->assertFalse($initial['isWarning80']);
        $this->assertFalse($initial['isExhausted']);

        // Deduct 120 credits -> 80% used -> warning flag triggered
        $res80 = $credits->deductCredits(
            $teacher,
            120.0,
            'audio_minute',
            120.0,
            'تفريغ حصص',
            'Lesson STT',
            'ai_processing_job',
            'job-1'
        );
        $this->assertEquals(30.0, $res80['wallet']['remainingCredits']);
        $this->assertEquals(80.0, $res80['wallet']['usagePercent']);
        $this->assertTrue($res80['wallet']['isWarning80']);
        $this->assertFalse($res80['wallet']['isExhausted']);

        // Idempotent duplicate deduction does not double charge
        $dup = $credits->deductCredits(
            $teacher,
            120.0,
            'audio_minute',
            120.0,
            'تفريغ حصص',
            'Lesson STT',
            'ai_processing_job',
            'job-1'
        );
        $this->assertTrue($dup['alreadyCharged']);
        $this->assertEquals(30.0, $dup['wallet']['remainingCredits']);

        // Deduct remaining 30 credits -> 100% exhausted -> hard stop
        $res100 = $credits->deductCredits(
            $teacher,
            30.0,
            'audio_minute',
            30.0,
            'تفريغ حصة أخيرة',
            'Final STT',
            'ai_processing_job',
            'job-2'
        );
        $this->assertEquals(0.0, $res100['wallet']['remainingCredits']);
        $this->assertTrue($res100['wallet']['isExhausted']);

        // Attempting to start AI now must throw 402 INSUFFICIENT_AI_CREDITS
        try {
            $credits->assertCanStartAi($teacher, 1.0, 'test_action');
            $this->fail('Expected hard stop HttpResponseException was not thrown.');
        } catch (HttpResponseException $e) {
            $this->assertSame(402, $e->getResponse()->getStatusCode());
            $payload = json_decode((string) $e->getResponse()->getContent(), true);
            $this->assertSame('INSUFFICIENT_AI_CREDITS', $payload['error_code']);
        }
    }

    public function test_manual_extra_credit_pack_purchase_and_admin_approval_flow(): void
    {
        Storage::fake('local');

        $student = $this->createActiveUser(UserRole::STUDENT);
        $admin = $this->createActiveUser(UserRole::ADMIN);

        Sanctum::actingAs($student, ['access']);

        // Student starts on Free (0 credits) and cannot buy standalone extra credits without a Plus/Pro plan
        $before = $this->getJson('/api/v1/student/billing/credits')->assertOk();
        $this->assertEquals(0.0, $before->json('data.remainingCredits'));
        $this->assertTrue($before->json('data.isExhausted'));
        $this->assertFalse($before->json('data.canPurchaseExtra'));

        $this->post('/api/v1/student/billing/credits/purchase', [
            'pack_key' => 'pack_150',
            'payment_method' => 'instapay',
            'sender_ipa' => 'student@instapay',
            'transaction_ref' => 'IPN-FREE-BLOCKED',
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 120, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // Activate Student Plus (150 monthly plan credits) -> extra credit add-on is now unlocked
        StudentSubscription::create([
            'student_id' => $student->id,
            'plan_tier' => StudentPlanTier::PLUS,
            'plan_name_ar' => 'باقة الطالب بلس (Plus)',
            'plan_name_en' => 'Student Plus',
            'billing_period' => 'monthly',
            'amount_egp' => 75,
            'starts_at' => now(),
            'renews_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        // Student submits 150-credit add-on pack purchase (69 EGP) via InstaPay + receipt
        $purchaseRes = $this->post('/api/v1/student/billing/credits/purchase', [
            'pack_key' => 'pack_150',
            'payment_method' => 'instapay',
            'sender_ipa' => 'student@instapay',
            'transaction_ref' => 'IPN-998877',
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 120, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $purchaseRes->assertCreated();
        $purchaseUuid = $purchaseRes->json('data.purchase.id');
        $this->assertNotEmpty($purchaseUuid);
        $this->assertEquals(69.0, $purchaseRes->json('data.purchase.amountEgp'));
        $this->assertSame('pending_review', $purchaseRes->json('data.status'));

        // Admin views pending credit purchases & approves
        Sanctum::actingAs($admin, ['access']);

        $listRes = $this->getJson('/api/v1/admin/financials/credit-purchases?status=pending_review')
            ->assertOk();
        $this->assertCount(1, $listRes->json('data'));
        $this->assertSame($purchaseUuid, $listRes->json('data.0.id'));

        $approveRes = $this->postJson("/api/v1/admin/financials/credit-purchases/{$purchaseUuid}/approve")
            ->assertOk();
        $this->assertEquals(150, $approveRes->json('data.creditsAdded'));
        $this->assertEquals(300.0, $approveRes->json('data.newRemainingCredits'));

        // Student now has 150 plan credits + 150 extra credits = 300 total remaining!
        Sanctum::actingAs($student, ['access']);
        $after = $this->getJson('/api/v1/student/billing/credits')->assertOk();
        $this->assertEquals(150.0, $after->json('data.planCreditsTotal'));
        $this->assertEquals(150.0, $after->json('data.extraCreditsBalance'));
        $this->assertEquals(300.0, $after->json('data.remainingCredits'));
        $this->assertFalse($after->json('data.isExhausted'));
        $this->assertTrue($after->json('data.canPurchaseExtra'));
    }

    public function test_admin_can_reject_credit_purchase_and_student_can_subscribe_to_plus_75(): void
    {
        Storage::fake('local');

        $student = $this->createActiveUser(UserRole::STUDENT);
        $admin = $this->createActiveUser(UserRole::ADMIN);

        Sanctum::actingAs($student, ['access']);

        // 1. Student subscribes to Student Plus (75 EGP / 150 credits) -> Admin approves -> Wallet gets 150 credits
        Sanctum::actingAs($student, ['access']);
        $subRes = $this->post('/api/v1/student/billing/subscribe', [
            'plan_tier' => 'plus',
            'billing_period' => 'monthly',
            'payment_method' => 'vodafone',
            'sender_phone' => '01099887766',
            'transaction_ref' => 'VF-PLUS-75',
            'receipt' => UploadedFile::fake()->create('plus.jpg', 100, 'image/jpeg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $subUuid = $subRes->json('data.pendingRequest.id');
        $this->assertEquals(75.0, $subRes->json('data.pendingRequest.amountEgp'));

        Sanctum::actingAs($admin, ['access']);
        $this->postJson("/api/v1/admin/financials/subscription-requests/student/{$subUuid}/approve")
            ->assertOk();

        Sanctum::actingAs($student, ['access']);
        $creditsAfter = $this->getJson('/api/v1/student/billing/credits')->assertOk();
        $this->assertSame('plus', $creditsAfter->json('data.planTier'));
        $this->assertEquals(150.0, $creditsAfter->json('data.planCreditsTotal'));
        $this->assertEquals(150.0, $creditsAfter->json('data.remainingCredits'));

        // 2. Now on Plus, student submits 600-credit add-on pack (249 EGP) and admin rejects
        $purchaseRes = $this->post('/api/v1/student/billing/credits/purchase', [
            'pack_key' => 'pack_600',
            'payment_method' => 'vodafone',
            'sender_phone' => '01012345678',
            'transaction_ref' => 'VF-112233',
            'receipt' => UploadedFile::fake()->create('receipt.jpg', 100, 'image/jpeg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $purchaseUuid = $purchaseRes->json('data.purchase.id');
        $this->assertEquals(249.0, $purchaseRes->json('data.purchase.amountEgp'));

        Sanctum::actingAs($admin, ['access']);
        $this->postJson("/api/v1/admin/financials/credit-purchases/{$purchaseUuid}/reject", [
            'reason' => 'صورة الإيصال غير واضحة',
        ])->assertOk();

        $this->assertSame('rejected', AiCreditPurchase::where('uuid', $purchaseUuid)->value('status'));
    }

    public function test_zero_credits_blocks_real_ai_endpoints_with_402(): void
    {
        $student = $this->createActiveUser(UserRole::STUDENT);
        StudentSubscription::create([
            'student_id' => $student->id,
            'plan_tier' => StudentPlanTier::PLUS,
            'plan_name_ar' => 'باقة الطالب بلس (Plus)',
            'plan_name_en' => 'Student Plus',
            'billing_period' => 'monthly',
            'amount_egp' => 75,
            'starts_at' => now(),
            'renews_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        // Exhaust all 150 credits on the active Plus plan
        /** @var AiCreditService $credits */
        $credits = app(AiCreditService::class);
        $credits->deductCredits(
            $student,
            150.0,
            'audio_minute',
            150.0,
            'استهلاك كامل',
            'Full usage',
            'test',
            'exhaust-student'
        );

        Sanctum::actingAs($student, ['access']);

        $aiCourse = StudentAiCourse::create([
            'student_id' => $student->id,
            'title_ar' => 'فيزياء',
            'subject_ar' => 'فيزياء',
        ]);

        // Calling real Smart Lecture AI endpoint must fail immediately with 402 INSUFFICIENT_AI_CREDITS
        $this->postJson('/api/v1/student/converted-lectures', [
            'title_ar' => 'محاضرة تجريبية',
            'ai_course_uuid' => $aiCourse->uuid,
            'source_url' => 'https://example.com/lecture.mp3',
        ])
            ->assertStatus(402)
            ->assertJsonPath('error_code', 'INSUFFICIENT_AI_CREDITS')
            ->assertJsonPath('remaining_credits', 0);

        // Teacher with active Plus plan & 0 remaining credits is also hard-stopped with 402 on AI endpoints
        $teacher = $this->createActiveUser(UserRole::TEACHER);
        TeacherSubscription::create([
            'teacher_id' => $teacher->id,
            'plan_tier' => TeacherPlanTier::PLUS,
            'plan_name_ar' => 'باقة المعلم بلس (Plus)',
            'plan_name_en' => 'Teacher Plus',
            'billing_period' => 'monthly',
            'amount_egp' => 199,
            'starts_at' => now(),
            'renews_at' => now()->addDays(30),
            'status' => 'active',
        ]);
        $credits->deductCredits(
            $teacher,
            150.0,
            'audio_minute',
            150.0,
            'استهلاك كامل',
            'Full usage',
            'test',
            'exhaust-teacher'
        );

        $course = Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'فيزياء',
            'title_en' => 'Physics',
            'subject_ar' => 'فيزياء',
            'grade_ar' => '3 ثانوي',
            'status' => 'published',
        ]);
        $lesson = Lesson::create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title_ar' => 'حصة 1',
            'title_en' => 'Lesson 1',
            'embed_url' => 'https://example.com/video.mp4',
            'duration_seconds' => 600,
            'status' => 'published',
        ]);

        Sanctum::actingAs($teacher, ['access']);
        $this->postJson("/api/v1/teacher/workspace/lessons/{$lesson->uuid}/ai/transcribe")
            ->assertStatus(402)
            ->assertJsonPath('error_code', 'INSUFFICIENT_AI_CREDITS')
            ->assertJsonPath('remaining_credits', 0);
    }

    public function test_super_admin_updating_plan_credits_updates_catalog_and_active_wallets_live(): void
    {
        $admin = $this->createActiveUser(UserRole::ADMIN);
        $student = $this->createActiveUser(UserRole::STUDENT);

        StudentSubscription::create([
            'student_id' => $student->id,
            'plan_tier' => StudentPlanTier::PLUS,
            'plan_name_ar' => 'باقة الطالب بلس (Plus)',
            'plan_name_en' => 'Student Plus',
            'billing_period' => 'monthly',
            'amount_egp' => 75,
            'starts_at' => now(),
            'renews_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        // Initialize student's wallet (150 credits)
        Sanctum::actingAs($student, ['access']);
        $this->getJson('/api/v1/student/billing/credits')
            ->assertOk()
            ->assertJsonPath('data.planCreditsTotal', 150)
            ->assertJsonPath('data.remainingCredits', 150);

        // Super Admin updates Student Plus plan to 225 monthly AI credits
        $plusPlan = PlatformSubscriptionPlan::where('target_role', 'student')
            ->where('tier_key', 'plus')
            ->firstOrFail();

        Sanctum::actingAs($admin, ['access']);
        $this->putJson("/api/v1/admin/financials/plans/{$plusPlan->uuid}", [
            'nameAr' => $plusPlan->name_ar,
            'targetRole' => 'student',
            'tierKey' => 'plus',
            'priceEgp' => 75,
            'termPriceEgp' => 375,
            'annualPriceEgp' => 750,
            'monthlyAiCredits' => 225,
        ])
            ->assertOk()
            ->assertJsonPath('data.monthlyAiCredits', 225);

        // Active Plus student's wallet & billing catalog immediately reflect 225 credits
        Sanctum::actingAs($student, ['access']);
        $this->getJson('/api/v1/student/billing/credits')
            ->assertOk()
            ->assertJsonPath('data.planCreditsTotal', 225)
            ->assertJsonPath('data.remainingCredits', 225);

        $billing = $this->getJson('/api/v1/student/billing')->assertOk();
        $plusCard = collect($billing->json('data.plans'))->firstWhere('tier', 'plus');
        $this->assertEquals(225, $plusCard['monthlyAiCredits']);
    }

    public function test_middleware_blocks_zero_credit_student_before_creating_any_lecture_record(): void
    {
        $student = $this->createActiveUser(UserRole::STUDENT);
        StudentSubscription::create([
            'student_id' => $student->id,
            'plan_tier' => StudentPlanTier::PLUS,
            'plan_name_ar' => 'باقة الطالب بلس (Plus)',
            'plan_name_en' => 'Student Plus',
            'billing_period' => 'monthly',
            'amount_egp' => 75,
            'starts_at' => now(),
            'renews_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        /** @var AiCreditService $credits */
        $credits = app(AiCreditService::class);
        $credits->deductCredits(
            $student,
            150.0,
            'audio_minute',
            150.0,
            'استهلاك كامل',
            'Full usage',
            'test',
            'exhaust-middleware-student'
        );

        Sanctum::actingAs($student, ['access']);

        $this->postJson('/api/v1/student/converted-lectures', [
            'title_ar' => 'محاضرة بدون رصيد',
            'embed_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])
            ->assertStatus(402)
            ->assertJsonPath('error_code', 'INSUFFICIENT_AI_CREDITS')
            ->assertJsonPath('remaining_credits', 0);

        // Middleware MUST fail closed before any lecture DB record is created
        $this->assertSame(0, StudentConvertedLecture::count());

        $this->postJson('/api/v1/student/ai/weak-areas/diagnose', [])
            ->assertStatus(402)
            ->assertJsonPath('error_code', 'INSUFFICIENT_AI_CREDITS');
    }

    public function test_paid_teacher_with_zero_credits_cannot_create_ai_lesson_but_can_publish_non_ai_lesson(): void
    {
        $teacher = $this->createActiveUser(UserRole::TEACHER);
        TeacherSubscription::create([
            'teacher_id' => $teacher->id,
            'plan_tier' => TeacherPlanTier::PLUS,
            'plan_name_ar' => 'باقة المعلم بلس (Plus)',
            'plan_name_en' => 'Teacher Plus',
            'billing_period' => 'monthly',
            'amount_egp' => 199,
            'starts_at' => now(),
            'renews_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        /** @var AiCreditService $credits */
        $credits = app(AiCreditService::class);
        $credits->deductCredits(
            $teacher,
            150.0,
            'audio_minute',
            150.0,
            'استهلاك كامل',
            'Full usage',
            'test',
            'exhaust-studio-teacher'
        );

        $course = Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'كيمياء 3 ثانوي',
            'title_en' => 'Chemistry G12',
            'subject_ar' => 'كيمياء',
            'grade_ar' => '3 ثانوي',
            'status' => 'published',
        ]);

        Sanctum::actingAs($teacher, ['access']);

        // Requesting AI features on lesson creation with 0 credits MUST hard-stop with 402
        $this->postJson('/api/v1/teacher/lessons', [
            'title_ar' => 'حصة عضوية بالذكاء',
            'course_uuid' => $course->uuid,
            'media_mode' => 'audio',
            'ai_features_requested' => [
                'speechToText' => true,
                'conceptGraph' => false,
                'chapterIndexing' => false,
            ],
        ])
            ->assertStatus(402)
            ->assertJsonPath('error_code', 'INSUFFICIENT_AI_CREDITS');

        $this->assertSame(0, Lesson::count());

        // Publishing a normal non-AI lesson still succeeds
        $this->postJson('/api/v1/teacher/lessons', [
            'title_ar' => 'حصة عضوية بدون ذكاء',
            'course_uuid' => $course->uuid,
            'media_mode' => 'audio',
            'ai_features_requested' => [
                'speechToText' => false,
                'conceptGraph' => false,
                'chapterIndexing' => false,
            ],
        ])->assertCreated();

        $this->assertSame(1, Lesson::count());
    }

    public function test_security_blocks_dangerous_uploads_ssrf_urls_and_concurrent_credit_drain(): void
    {
        Storage::fake('local');

        $student = $this->createActiveUser(UserRole::STUDENT);
        StudentSubscription::create([
            'student_id' => $student->id,
            'plan_tier' => StudentPlanTier::PLUS,
            'plan_name_ar' => 'باقة الطالب بلس (Plus)',
            'plan_name_en' => 'Student Plus',
            'billing_period' => 'monthly',
            'amount_egp' => 75,
            'starts_at' => now(),
            'renews_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        Sanctum::actingAs($student, ['access']);

        // 1. Disguised dangerous file extensions (SVG/PHP/HTML) must be rejected with 422
        $svgFile = UploadedFile::fake()->create('xss.svg', 10, 'image/svg+xml');
        $this->post('/api/v1/student/converted-lectures', [
            'title_ar' => 'ملف ضار',
            'files' => [$svgFile],
        ], ['Accept' => 'application/json'])->assertStatus(422);

        $phpFile = UploadedFile::fake()->create('shell.php', 10, 'application/x-httpd-php');
        $this->post('/api/v1/student/converted-lectures', [
            'title_ar' => 'ملف php',
            'files' => [$phpFile],
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // Polyglot disguised HTML/JS renamed as .png must also be rejected via magic-bytes image validation
        $spoofedPng = UploadedFile::fake()->createWithContent('fake.png', '<script>alert(1)</script>');
        $this->post('/api/v1/student/converted-lectures', [
            'title_ar' => 'صورة مزيفة',
            'files' => [$spoofedPng],
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // 2. SSRF & credential-injected / non-443 embed URLs must be rejected with 422
        foreach ([
            'https://127.0.0.1/internal.mp4',
            'https://169.254.169.254/latest/meta-data',
            'https://attacker:secret@www.youtube.com/watch?v=abc123',
            'https://www.youtube.com:8443/watch?v=abc123',
        ] as $maliciousUrl) {
            $this->postJson('/api/v1/student/converted-lectures', [
                'title_ar' => 'رابط غير آمن',
                'embed_url' => $maliciousUrl,
            ])->assertStatus(422);
        }

        $this->assertSame(0, StudentConvertedLecture::count());

        // 3. Concurrent credit-drain & active job flood protection
        /** @var AiCreditService $credits */
        $credits = app(AiCreditService::class);
        // Leave exactly 1.0 credit remaining
        $credits->deductCredits($student, 149.0, 'audio_minute', 149.0, 'استهلاك', 'Usage', 'test', 'leave-1');

        // Simulate 1 active in-flight job reserving 1.0 credit
        AiProcessingJob::create([
            'user_id' => $student->id,
            'task_type' => AiProcessingJob::TASK_LESSON_ANALYSIS,
            'status' => AiProcessingJob::STATUS_PROCESSING,
            'progress' => 25,
            'stage' => 'transcribing',
            'meta' => ['estimatedCredits' => 1.0],
        ]);

        // Second parallel request must be blocked with 402 because the 1.0 remaining credit is already reserved
        try {
            $credits->assertCanStartAi($student, 0.5, 'parallel_drain_attempt');
            $this->fail('Expected concurrent credit reservation hard stop (402).');
        } catch (HttpResponseException $e) {
            $this->assertSame(402, $e->getResponse()->getStatusCode());
            $payload = json_decode((string) $e->getResponse()->getContent(), true);
            $this->assertSame('INSUFFICIENT_AI_CREDITS', $payload['error_code']);
        }

        // Top up credits, then reach MAX_CONCURRENT_AI_JOBS active jobs -> next must hit 429 TOO_MANY_CONCURRENT_AI_JOBS
        $wallet = UserAiCreditWallet::where('user_id', $student->id)->firstOrFail();
        $wallet->update(['extra_credits_balance' => 100.0]);

        for ($i = 0; $i < AiCreditService::MAX_CONCURRENT_AI_JOBS - 1; $i++) {
            AiProcessingJob::create([
                'user_id' => $student->id,
                'task_type' => AiProcessingJob::TASK_LESSON_ANALYSIS,
                'status' => AiProcessingJob::STATUS_QUEUED,
                'progress' => 5,
                'stage' => 'queued',
                'meta' => ['estimatedCredits' => 1.0],
            ]);
        }

        try {
            $credits->assertCanStartAi($student, 1.0, 'concurrent_flood_attempt');
            $this->fail('Expected 429 TOO_MANY_CONCURRENT_AI_JOBS.');
        } catch (HttpResponseException $e) {
            $this->assertSame(429, $e->getResponse()->getStatusCode());
            $payload = json_decode((string) $e->getResponse()->getContent(), true);
            $this->assertSame('TOO_MANY_CONCURRENT_AI_JOBS', $payload['error_code']);
        }
    }
}
