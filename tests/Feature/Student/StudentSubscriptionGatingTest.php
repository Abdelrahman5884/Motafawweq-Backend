<?php

namespace Tests\Feature\Student;

use App\Enums\BillingPeriod;
use App\Enums\StudentPlanTier;
use App\Enums\TokenType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\StudentSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentSubscriptionGatingTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(string $email = 'gated.student@motafawweq.me'): User
    {
        return User::factory()->create([
            'name' => 'أحمد علاء',
            'email' => $email,
            'role' => UserRole::STUDENT,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);
    }

    private function activatePlan(User $student, StudentPlanTier $tier, int $daysFromNow = 30): StudentSubscription
    {
        StudentSubscription::where('student_id', $student->id)
            ->where('status', 'active')
            ->update(['status' => 'superseded']);

        return StudentSubscription::create([
            'student_id' => $student->id,
            'plan_tier' => $tier,
            'plan_name_ar' => $tier->labelAr(),
            'plan_name_en' => $tier->labelEn(),
            'billing_period' => BillingPeriod::MONTHLY,
            'amount_egp' => match ($tier) {
                StudentPlanTier::PRO => 149,
                StudentPlanTier::PLUS => 75,
                StudentPlanTier::FREE => 0,
            },
            'starts_at' => now()->subDay(),
            'renews_at' => $tier === StudentPlanTier::FREE ? null : now()->addDays($daysFromNow),
            'status' => 'active',
        ]);
    }

    public function test_free_student_unlocks_all_former_plus_features_and_is_blocked_only_from_pro_ai_features(): void
    {
        $student = $this->createStudent();
        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        // Auth /me exposes free plan tier with all Leagues, Gamification, Certificates, Analytics & Quizzes unlocked
        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.plan_tier', 'free')
            ->assertJsonPath('data.unlocked_features.leagues', true)
            ->assertJsonPath('data.unlocked_features.gamification', true)
            ->assertJsonPath('data.unlocked_features.certificates', true)
            ->assertJsonPath('data.unlocked_features.analytics', true)
            ->assertJsonPath('data.unlocked_features.quizzes', false)
            ->assertJsonPath('data.unlocked_features.smart_lecture', false)
            ->assertJsonPath('data.unlocked_features.converted_lectures', false);

        // Billing catalog exposes all 3 plans (free, plus 150 credits, pro 300 credits)
        $billingRes = $this->getJson('/api/v1/student/billing')->assertOk();
        $tiers = collect($billingRes->json('data.plans'))->pluck('tier')->all();
        $this->assertSame(['free', 'plus', 'pro'], $tiers);

        // Subscribing to paid 'plus' tier without manual receipt is rejected cleanly with 422
        $this->postJson('/api/v1/student/billing/subscribe', [
            'plan_tier' => 'plus',
            'billing_period' => 'monthly',
        ], ['Idempotency-Key' => 'sub-plus-missing-receipt'])->assertStatus(422);

        // All core + former Plus endpoints are now accessible on Free
        foreach ([
            '/api/v1/student/dashboard',
            '/api/v1/student/profile',
            '/api/v1/student/groups',
            '/api/v1/student/schedule',
            '/api/v1/student/courses',
            '/api/v1/student/exams',
            '/api/v1/student/homeworks',
            '/api/v1/student/billing',
            '/api/v1/student/leagues',
            '/api/v1/student/leagues/general/leaderboard',
            '/api/v1/student/leagues/history',
            '/api/v1/student/gamification',
            '/api/v1/student/gamification/workspace',
            '/api/v1/student/gamification/heatmap',
            '/api/v1/student/gamification/challenges',
            '/api/v1/student/certificates',
            '/api/v1/student/certificates/workspace',
            '/api/v1/student/certificates/eligibility',
            '/api/v1/student/analytics',
        ] as $endpoint) {
            $this->getJson($endpoint)->assertOk();
        }

        // Plus/Pro-gated AI endpoints remain strictly locked on Free when credits = 0
        foreach ([
            '/api/v1/student/converted-lectures',
            '/api/v1/student/revision',
            '/api/v1/student/mistake-bank',
        ] as $endpoint) {
            $this->getJson($endpoint)
                ->assertForbidden()
                ->assertJsonPath('error_code', 'SUBSCRIPTION_REQUIRED')
                ->assertJsonPath('current_plan', 'free')
                ->assertJsonPath('required_plan', 'plus')
                ->assertJsonPath('required_plan_name_ar', StudentPlanTier::PLUS->labelAr());
        }
    }

    public function test_plus_student_unlocks_ai_features_with_150_monthly_credits(): void
    {
        $student = $this->createStudent('plus.student@motafawweq.me');
        $this->activatePlan($student, StudentPlanTier::PLUS);
        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.plan_tier', 'plus')
            ->assertJsonPath('data.unlocked_features.leagues', true)
            ->assertJsonPath('data.unlocked_features.gamification', true)
            ->assertJsonPath('data.unlocked_features.certificates', true)
            ->assertJsonPath('data.unlocked_features.smart_lecture', true)
            ->assertJsonPath('data.ai_credits.planCreditsTotal', 150);

        $this->getJson('/api/v1/student/leagues')->assertOk();
        $this->getJson('/api/v1/student/gamification/workspace')->assertOk();
        $this->getJson('/api/v1/student/certificates/workspace')->assertOk();
        $this->getJson('/api/v1/student/analytics')->assertOk();
        $this->getJson('/api/v1/student/converted-lectures')->assertOk();
    }

    public function test_pro_student_unlocks_all_ai_features_and_expired_pro_relocks_ai_while_keeping_free_features(): void
    {
        $student = $this->createStudent('pro.student@motafawweq.me');
        $sub = $this->activatePlan($student, StudentPlanTier::PRO, 30);
        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        // All Free + Pro AI endpoints succeed
        $this->getJson('/api/v1/student/leagues')->assertOk();
        $this->getJson('/api/v1/student/gamification/workspace')->assertOk();
        $this->getJson('/api/v1/student/certificates/workspace')->assertOk();
        $this->getJson('/api/v1/student/converted-lectures')->assertOk();
        $this->getJson('/api/v1/student/revision')->assertOk();
        $this->getJson('/api/v1/student/mistake-bank')->assertOk();

        // Expire Pro -> auto-downgrades to Free, locks AI immediately, keeps Leagues/Certificates unlocked
        $sub->update(['renews_at' => now()->subMinute()]);

        $this->getJson('/api/v1/student/converted-lectures')
            ->assertForbidden()
            ->assertJsonPath('error_code', 'SUBSCRIPTION_REQUIRED')
            ->assertJsonPath('current_plan', 'free')
            ->assertJsonPath('required_plan', 'plus');

        $this->getJson('/api/v1/student/leagues')->assertOk();
        $this->getJson('/api/v1/student/certificates/workspace')->assertOk();

        $this->assertSame('expired', $sub->fresh()->status);
    }
}
