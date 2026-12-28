<?php

namespace App\Services\V1\Center;

use App\Enums\AdminNotificationType;
use App\Enums\BillingPeriod;
use App\Enums\CenterPlanTier;
use App\Enums\EnrollmentStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\CenterBranch;
use App\Models\CenterInvoice;
use App\Models\CenterProfile;
use App\Models\CenterRoom;
use App\Models\CenterStaff;
use App\Models\CenterSubscription;
use App\Models\CenterTeacher;
use App\Models\DiscountCoupon;
use App\Models\GroupEnrollment;
use App\Models\Lesson;
use App\Models\PlatformSubscriptionPlan;
use App\Models\StudyGroup;
use App\Models\User;
use App\Services\BaseService;
use App\Services\V1\Admin\AdminNotificationService;
use App\Services\V1\SubscriptionReceiptService;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class CenterBillingService extends BaseService
{
    public function __construct(
        protected SubscriptionReceiptService $receiptService
    ) {}

    /**
     * Authoritative fallback pricing matrix (EGP) for the 3 center subscription tiers (No AI):
     * Free (0 EGP), Plus (200 / 1,000 / 2,000 EGP), Pro (400 / 2,000 / 4,000 EGP).
     * Live DB values (including Super Admin discounts & temporary free promos) always take precedence.
     */
    public const PRICING = [
        'free' => [
            'monthly' => 0.0,
            'term' => 0.0,
            'annual' => 0.0,
        ],
        'plus' => [
            'monthly' => 200.0,
            'term' => 1000.0,
            'annual' => 2000.0,
        ],
        'pro' => [
            'monthly' => 400.0,
            'term' => 2000.0,
            'annual' => 4000.0,
        ],
    ];

    public const STORAGE_COST_PER_LESSON_EGP = 0.30;

    /**
     * Authoritative 3-tier center subscription plans catalog matching frontend centerData.js.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPlansCatalog(): array
    {
        return PlatformSubscriptionPlan::overlayRoleCatalog('center', [
            [
                'id' => 'plan-center-free',
                'tier' => CenterPlanTier::FREE->value,
                'nameAr' => 'باقة السنتر المجانية',
                'nameEn' => 'Center Free',
                'taglineAr' => '100 مستخدم · 3 مدرسين · بدون AI',
                'taglineEn' => '100 users · 3 teachers · No AI',
                'usersLimitAr' => 'حتى 100 مستخدم نشط · 3 مدرسين · بدون AI',
                'usersLimitEn' => 'Up to 100 active users · 3 teachers · No AI',
                'monthlyAiCredits' => 0,
                'popular' => false,
                'pricing' => [
                    'monthly' => ['priceEgp' => 0, 'originalPriceEgp' => null, 'periodAr' => 'دائم مجاناً', 'periodEn' => 'Free Forever', 'badgeAr' => '100 مستخدم • 3 مدرسين • بدون AI', 'badgeEn' => '100 Users • 3 Teachers • No AI'],
                    'term' => ['priceEgp' => 0, 'originalPriceEgp' => null, 'periodAr' => 'دائم مجاناً', 'periodEn' => 'Free Forever', 'badgeAr' => 'مجانية 100%', 'badgeEn' => '100% Free'],
                    'annual' => ['priceEgp' => 0, 'originalPriceEgp' => null, 'periodAr' => 'دائم مجاناً', 'periodEn' => 'Free Forever', 'badgeAr' => 'مجانية 100%', 'badgeEn' => '100% Free'],
                ],
                'featuresAr' => [
                    'سعة استيعاب حتى 100 مستخدم نشط (طلاب ومعلمون)',
                    'إدارة حتى 3 مدرسين ومجموعاتهم الدراسية',
                    'فرع واحد رئيسي وقاعة دراسية واحدة وتسجيل حضور يدوي',
                    'لوحة تحكم أساسية لمتابعة المجموعات والامتحانات',
                    'باقة إدارية بالكامل بدون أدوات ذكاء اصطناعي (AI)',
                ],
                'featuresEn' => [
                    'Up to 100 active users (students & teachers)',
                    'Manage up to 3 teachers and their study cohorts',
                    '1 main branch, 1 classroom & manual attendance tracking',
                    'Essential center overview dashboard',
                    'Management-focused plan — No AI tools included',
                ],
                'limitationsAr' => [
                    'بوابة ولي الأمر وماسح الباركود والجدول الشامل',
                    'إدارة الموظفين والماليات وتسويات المعلمين',
                    'White-label وإشعارات واتساب (بدون AI على جميع باقات السنتر)',
                ],
                'limitationsEn' => [
                    'Parent Portal, QR Scanner & Master Schedule',
                    'Staff management, Financials ERP & settlements',
                    'White-Label & WhatsApp alerts (No AI on Center plans)',
                ],
            ],
            [
                'id' => 'plan-center-plus',
                'tier' => CenterPlanTier::PLUS->value,
                'nameAr' => 'باقة السنتر بلس',
                'nameEn' => 'Center Plus',
                'taglineAr' => '500 مستخدم · 12 مدرس · بوابة ولي الأمر · بدون AI',
                'taglineEn' => '500 users · 12 teachers · Parent Portal · No AI',
                'usersLimitAr' => 'حتى 500 مستخدم · 12 مدرس · بوابة ولي الأمر · بدون AI',
                'usersLimitEn' => 'Up to 500 users · 12 teachers · Parent Portal · No AI',
                'monthlyAiCredits' => 0,
                'popular' => false,
                'pricing' => [
                    'monthly' => ['priceEgp' => 200, 'originalPriceEgp' => null, 'periodAr' => 'شهرياً (30 يوماً)', 'periodEn' => 'Monthly (30 days)', 'badgeAr' => '500 مستخدم • 12 مدرس • بدون AI', 'badgeEn' => '500 Users • 12 Teachers • No AI'],
                    'term' => ['priceEgp' => 1000, 'originalPriceEgp' => null, 'periodAr' => 'للترم (5 شهور)', 'periodEn' => 'Semester (5 mo)', 'badgeAr' => '5 شهور متصلة', 'badgeEn' => '5 Months'],
                    'annual' => ['priceEgp' => 2000, 'originalPriceEgp' => null, 'periodAr' => 'سنة دراسية (10 شهور)', 'periodEn' => 'Full Year (10 mo)', 'badgeAr' => '10 شهور متصلة', 'badgeEn' => '10 Months'],
                ],
                'featuresAr' => [
                    'سعة حتى 500 مستخدم نشط مسجل بالسنتر',
                    'حتى 12 معلماً، 5 فروع، 8 قاعات دراسية، 15 موظفاً و 20 مجموعة',
                    'بوابة ولي الأمر لمتابعة الحضور والدرجات والمدفوعات',
                    'ماسح الباركود و QR الفوري (USB + كاميرا) والجدول الأسبوعي الشامل',
                    'نظام الماليات وتسويات المعلمين (بدون AI • متابعة تخزين الحصص)',
                ],
                'featuresEn' => [
                    'Up to 500 active center users capacity',
                    'Up to 12 teachers, 5 branches, 8 classrooms, 15 staff & 20 cohorts',
                    'Parent Portal access for attendance, grades & payment tracking',
                    'High-speed QR / Barcode scanner & conflict-free master schedule',
                    'Financials ERP & settlements (No AI • session storage tracking)',
                ],
                'limitationsAr' => [
                    'مستخدمون ومدرسون بلا حدود (متاح في برو)',
                    'الهوية المخصصة (White-label) وإشعارات واتساب وسجل الرقابة',
                ],
                'limitationsEn' => [
                    'Unlimited users & teachers (Center Pro)',
                    'White-Label branding, WhatsApp alerts & Audit Logs',
                ],
            ],
            [
                'id' => 'plan-center-pro',
                'tier' => CenterPlanTier::PRO->value,
                'nameAr' => 'باقة السنتر برو',
                'nameEn' => 'Center Pro',
                'taglineAr' => 'مستخدمون ومدرسون بلا حد · White-label وواتساب · بدون AI',
                'taglineEn' => 'Unlimited users & teachers · White-label & WhatsApp · No AI',
                'usersLimitAr' => 'مستخدمون ومدرسون بلا حد · White-label وواتساب · بدون AI',
                'usersLimitEn' => 'Unlimited users & teachers · White-Label & WhatsApp · No AI',
                'monthlyAiCredits' => 0,
                'popular' => true,
                'pricing' => [
                    'monthly' => ['priceEgp' => 400, 'originalPriceEgp' => null, 'periodAr' => 'شهرياً (30 يوماً)', 'periodEn' => 'Monthly (30 days)', 'badgeAr' => 'مفتوح بالكامل • White-label وواتساب', 'badgeEn' => 'Unlimited • White-Label & WhatsApp'],
                    'term' => ['priceEgp' => 2000, 'originalPriceEgp' => null, 'periodAr' => 'للترم (5 شهور)', 'periodEn' => 'Semester (5 mo)', 'badgeAr' => '5 شهور متصلة', 'badgeEn' => '5 Months'],
                    'annual' => ['priceEgp' => 4000, 'originalPriceEgp' => null, 'periodAr' => 'سنة دراسية (10 شهور)', 'periodEn' => 'Full Year (10 mo)', 'badgeAr' => '10 شهور متصلة', 'badgeEn' => '10 Months'],
                ],
                'featuresAr' => [
                    'عدد غير محدود من المستخدمين، الطلاب، المعلمين، الفروع والقاعات',
                    'الهوية المخصصة بالكامل (White-label) وإشعارات واتساب لأولياء الأمور',
                    'بوابة ولي الأمر الكاملة، سجل الرقابة والأمان (Audit Log) والتقرير التنفيذي',
                    'ماسح الباركود، الجدول الشامل، الماليات والنسخ الاحتياطي السحابي',
                    'باقة إدارية متكاملة بدون AI (متابعة تخزين الحصص 0.3 ج.م/حصة فقط)',
                ],
                'featuresEn' => [
                    'Unlimited active users, students, teachers, branches & classrooms',
                    'Full White-Label branding & automated WhatsApp parent alerts',
                    'Parent Portal, Security Audit Logs & Executive Performance Reports',
                    'QR scanner, master schedule, financials ERP & cloud backups',
                    'Complete management suite — No AI (0.3 EGP/session storage tracking)',
                ],
                'limitationsAr' => [],
                'limitationsEn' => [],
            ],
        ]);
    }

    /**
     * Resolve the center's authoritative active plan tier (auto-expiring past-due paid plans to Free).
     */
    public function resolveActivePlanTier(User $center): CenterPlanTier
    {
        /** @var CenterSubscription|null $active */
        $active = CenterSubscription::where('center_id', $center->id)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        if ($active) {
            $tier = $active->plan_tier instanceof CenterPlanTier
                ? $active->plan_tier
                : (CenterPlanTier::tryFrom((string) $active->plan_tier) ?? CenterPlanTier::FREE);

            if ($tier !== CenterPlanTier::FREE && $active->renews_at && $active->renews_at->isPast()) {
                $active->update(['status' => 'expired']);
                $this->syncProfilePlanTier($center, CenterPlanTier::FREE);

                return CenterPlanTier::FREE;
            }

            return $tier;
        }

        if (CenterSubscription::where('center_id', $center->id)->exists()) {
            return CenterPlanTier::FREE;
        }

        $profileTier = $center->relationLoaded('centerProfile') && $center->centerProfile
            ? $center->centerProfile->plan_tier
            : DB::table('center_profiles')->where('user_id', $center->id)->value('plan_tier');

        if ($profileTier instanceof CenterPlanTier) {
            return $profileTier;
        }

        return CenterPlanTier::tryFrom((string) $profileTier) ?? CenterPlanTier::FREE;
    }

    /**
     * Fast single-resource usage count for quota middleware (avoids running all 8 getUsageStats queries).
     */
    public function getResourceUsageCount(User $center, string $resource): int
    {
        return match ($resource) {
            'branches' => (int) CenterBranch::where('center_id', $center->id)->count(),
            'rooms' => (int) CenterRoom::where('center_id', $center->id)->count(),
            'groups' => (int) StudyGroup::where('center_id', $center->id)->where('status', 'active')->count(),
            'teachers' => (int) CenterTeacher::where('center_id', $center->id)->count(),
            'staff' => (int) CenterStaff::where('center_id', $center->id)->count(),
            'users' => (int) GroupEnrollment::query()
                ->join('study_groups', 'study_groups.id', '=', 'group_enrollments.study_group_id')
                ->where('study_groups.center_id', $center->id)
                ->whereNull('study_groups.deleted_at')
                ->whereNull('group_enrollments.deleted_at')
                ->where('group_enrollments.status', EnrollmentStatus::ENROLLED->value)
                ->distinct('group_enrollments.student_id')
                ->count('group_enrollments.student_id')
                + (int) CenterTeacher::where('center_id', $center->id)->count()
                + (int) CenterStaff::where('center_id', $center->id)->count(),
            default => 0,
        };
    }

    /**
     * Return live quota consumption counts for the center.
     *
     * @return array<string, int>
     */
    public function getUsageStats(User $center): array
    {
        $branchesCount = CenterBranch::where('center_id', $center->id)->count();
        $roomsCount = CenterRoom::where('center_id', $center->id)->count();
        $groupsCount = StudyGroup::where('center_id', $center->id)->where('status', 'active')->count();
        $teachersCount = CenterTeacher::where('center_id', $center->id)->count();
        $staffCount = CenterStaff::where('center_id', $center->id)->count();

        $studentsCount = (int) GroupEnrollment::query()
            ->join('study_groups', 'study_groups.id', '=', 'group_enrollments.study_group_id')
            ->where('study_groups.center_id', $center->id)
            ->whereNull('study_groups.deleted_at')
            ->whereNull('group_enrollments.deleted_at')
            ->where('group_enrollments.status', EnrollmentStatus::ENROLLED->value)
            ->distinct('group_enrollments.student_id')
            ->count('group_enrollments.student_id');

        $activeUsersCount = $studentsCount + $teachersCount + $staffCount;

        // Track hosted sessions/lessons storage cost for Center (0.30 EGP per stored lesson; No AI on Center plans)
        $centerTeacherIds = CenterTeacher::where('center_id', $center->id)
            ->whereNotNull('teacher_user_id')
            ->pluck('teacher_user_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $storedLessonsCount = ! empty($centerTeacherIds)
            ? (int) Lesson::whereIn('teacher_id', $centerTeacherIds)
                ->where(fn ($q) => $q->whereNotNull('media_path')->orWhereHas('attachments'))
                ->count()
            : 0;

        $estimatedStorageCostEgp = round($storedLessonsCount * self::STORAGE_COST_PER_LESSON_EGP, 2);

        return [
            'branchesCount' => (int) $branchesCount,
            'roomsCount' => (int) $roomsCount,
            'groupsCount' => (int) $groupsCount,
            'teachersCount' => (int) $teachersCount,
            'staffCount' => (int) $staffCount,
            'studentsCount' => $studentsCount,
            'activeUsersCount' => $activeUsersCount,
            'storedLessonsCount' => $storedLessonsCount,
            'storageCostPerLessonEgp' => self::STORAGE_COST_PER_LESSON_EGP,
            'estimatedStorageCostEgp' => $estimatedStorageCostEgp,
            'aiEnabled' => false,
        ];
    }

    /**
     * Enforce center user capacity quota when adding students, teachers, or staff.
     *
     * @throws ValidationException
     */
    public function assertUsersQuotaAvailable(User $center, int $additionalUsers = 1): void
    {
        $tier = $this->resolveActivePlanTier($center);
        $maxUsers = $tier->maxUsers();
        if ($maxUsers === null) {
            return;
        }

        $usage = $this->getUsageStats($center);
        if (($usage['activeUsersCount'] + $additionalUsers) > $maxUsers) {
            throw ValidationException::withMessages([
                'quota' => [__('messages.center.quota_users_exceeded', [
                    'max' => $maxUsers,
                    'plan' => $tier->label(),
                ])],
            ]);
        }
    }

    /**
     * Resolve center's active subscription summary without ever fabricating a paid plan.
     *
     * @return array<string, mixed>
     */
    public function getActiveSubscription(User $center): array
    {
        $tier = $this->resolveActivePlanTier($center);

        /** @var CenterSubscription|null $active */
        $active = CenterSubscription::where('center_id', $center->id)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        $isFree = $tier === CenterPlanTier::FREE;
        $period = ($active && $active->billing_period instanceof BillingPeriod)
            ? $active->billing_period
            : BillingPeriod::MONTHLY;

        $daysRemaining = (! $isFree && $active?->renews_at)
            ? max(0, (int) ceil(Carbon::now()->diffInHours($active->renews_at, false) / 24))
            : null;

        $highlightsAr = match ($tier) {
            CenterPlanTier::PRO => ['مستخدمون ومدرسون بلا حدود', 'White-label وإشعارات واتساب', 'بوابة ولي الأمر والرقابة (بدون AI)'],
            CenterPlanTier::PLUS => ['حتى 500 مستخدم و 12 مدرس', 'بوابة ولي الأمر وماسح الباركود', 'الماليات والجدول الشامل (بدون AI)'],
            default => ['حتى 100 مستخدم نشط', 'حتى 3 مدرسين', 'بدون AI'],
        };

        $highlightsEn = match ($tier) {
            CenterPlanTier::PRO => ['Unlimited Users & Teachers', 'White-Label & WhatsApp Alerts', 'Parent Portal & Audit Logs (No AI)'],
            CenterPlanTier::PLUS => ['Up to 500 Users & 12 Teachers', 'Parent Portal & QR Scanner', 'Financials & Master Schedule (No AI)'],
            default => ['Up to 100 Active Users', 'Up to 3 Teachers', 'No AI'],
        };

        return [
            'id' => $active?->uuid,
            'planId' => 'plan-center-'.$tier->value,
            'planTier' => $tier->value,
            'planNameAr' => $active?->plan_name_ar ?: $tier->labelAr(),
            'planNameEn' => $active?->plan_name_en ?: $tier->labelEn(),
            'billingPeriod' => $period->value,
            'status' => $active?->status ?? 'active',
            'isFree' => $isFree,
            'isFreePromo' => (bool) ($active?->is_free_promo ?? false),
            'canCancel' => ! $isFree,
            'mustCancelToSwitch' => ! $isFree,
            'startsAt' => $active?->starts_at?->toDateString() ?? $center->created_at?->toDateString(),
            'renewalDate' => $isFree ? null : $active?->renews_at?->toDateString(),
            'daysRemaining' => $daysRemaining,
            'amountEgp' => $isFree ? 0.0 : (float) ($active?->amount_egp ?? self::PRICING[$tier->value]['monthly']),
            'highlightsAr' => $highlightsAr,
            'highlightsEn' => $highlightsEn,
            'unlockedFeatures' => $tier->unlockedFeatures(),
            'quotas' => $tier->quotas(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function formatSubscriptionRequest(?CenterSubscription $sub): ?array
    {
        if (! $sub) {
            return null;
        }

        $tierVal = $sub->plan_tier instanceof CenterPlanTier ? $sub->plan_tier->value : (string) $sub->plan_tier;
        $periodVal = $sub->billing_period instanceof BillingPeriod ? $sub->billing_period->value : (string) $sub->billing_period;
        $pmEnum = PaymentMethod::tryFrom((string) ($sub->payment_method ?? ''));

        return [
            'id' => $sub->uuid,
            'planTier' => $tierVal,
            'planNameAr' => $sub->plan_name_ar,
            'planNameEn' => $sub->plan_name_en ?: $sub->plan_name_ar,
            'billingPeriod' => $periodVal,
            'amountEgp' => (float) $sub->amount_egp,
            'baseAmountEgp' => (float) ($sub->base_amount_egp ?? $sub->amount_egp),
            'discountAmountEgp' => (float) ($sub->discount_amount_egp ?? 0),
            'couponCode' => $sub->coupon_code,
            'paymentMethod' => (string) ($sub->payment_method ?? ''),
            'paymentMethodLabelAr' => $pmEnum?->label() ?? (string) ($sub->payment_method ?? ''),
            'transactionReference' => $sub->transaction_reference,
            'senderReference' => $sub->sender_reference,
            'hasReceipt' => ! empty($sub->receipt_path),
            'status' => (string) $sub->status,
            'rejectionReason' => $sub->rejection_reason,
            'submittedAt' => $sub->created_at?->toIso8601String(),
            'submittedDate' => $sub->created_at?->format('Y-m-d H:i'),
            'reviewedAt' => $sub->reviewed_at?->toIso8601String(),
        ];
    }

    /**
     * @return array{pendingRequest: array<string, mixed>|null, latestRejectedRequest: array<string, mixed>|null}
     */
    protected function resolvePendingAndRejectedRequests(User $center): array
    {
        $pending = CenterSubscription::where('center_id', $center->id)
            ->where('status', 'pending_review')
            ->latest('id')
            ->first();

        $latestActiveOrPendingId = CenterSubscription::where('center_id', $center->id)
            ->whereIn('status', ['active', 'pending_review'])
            ->max('id') ?? 0;

        $rejected = CenterSubscription::where('center_id', $center->id)
            ->where('status', 'rejected')
            ->where('id', '>', (int) $latestActiveOrPendingId)
            ->latest('id')
            ->first();

        return [
            'pendingRequest' => $this->formatSubscriptionRequest($pending),
            'latestRejectedRequest' => $this->formatSubscriptionRequest($rejected),
        ];
    }

    /**
     * Get full billing overview for the center.
     *
     * @return array<string, mixed>
     */
    public function getBillingSummary(User $center): array
    {
        $activeSub = $this->getActiveSubscription($center);
        $requestState = $this->resolvePendingAndRejectedRequests($center);
        $usage = $this->getUsageStats($center);
        $plans = $this->getPlansCatalog();

        $invoices = CenterInvoice::where('center_id', $center->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (CenterInvoice $inv) {
                $methodValue = $inv->payment_method?->value ?? 'instapay';
                $methodAr = $inv->payment_method?->label() ?? 'إنستاباي (InstaPay)';
                $rawStatus = $inv->status?->value ?? 'paid';
                $statusValue = $rawStatus === 'failed' ? 'rejected' : $rawStatus;
                $amountNum = (float) $inv->final_amount_egp;

                return [
                    'id' => $inv->invoice_number,
                    'uuid' => $inv->uuid,
                    'invoiceNumber' => $inv->invoice_number,
                    'date' => ($inv->paid_at ?? $inv->created_at)?->format('Y-m-d'),
                    'descriptionAr' => $inv->description_ar,
                    'descriptionEn' => $inv->description_en ?: $inv->description_ar,
                    'baseAmountEgp' => (float) $inv->base_amount_egp,
                    'discountAmountEgp' => (float) $inv->discount_amount_egp,
                    'finalAmountEgp' => $amountNum,
                    'amount' => "{$amountNum} ج.م",
                    'amountEn' => "{$amountNum} EGP",
                    'couponCode' => $inv->coupon_code,
                    'paymentMethod' => $methodValue,
                    'methodAr' => $methodAr,
                    'methodEn' => ucfirst($methodValue),
                    'transactionReference' => $inv->transaction_reference,
                    'status' => $statusValue,
                    'statusLabelAr' => $inv->status?->label() ?? 'مدفوع',
                    'rejectionReason' => $inv->rejection_reason,
                    'paidAt' => $inv->paid_at?->format('Y-m-d H:i') ?? $inv->created_at?->format('Y-m-d H:i'),
                ];
            })
            ->values()
            ->all();

        return [
            'activeSub' => $activeSub,
            'pendingRequest' => $requestState['pendingRequest'],
            'latestRejectedRequest' => $requestState['latestRejectedRequest'],
            'plans' => $plans,
            'pricingMatrix' => self::PRICING,
            'usage' => $usage,
            'invoices' => $invoices,
        ];
    }

    /**
     * Validate a coupon code against database coupons and default center promotional codes.
     */
    public function validateCoupon(string $code, float $orderAmount = 0.0): array
    {
        $clean = strtoupper(trim($code));

        if ($clean === '') {
            return [
                'isValid' => false,
                'messageAr' => 'يرجى إدخال كود الخصم',
                'discountPercent' => 0,
                'discountAmount' => 0.0,
                'finalAmountEgp' => $orderAmount,
            ];
        }

        $coupon = DiscountCoupon::where('code', $clean)->first();
        if ($coupon) {
            if (! $coupon->isValid($orderAmount)) {
                return [
                    'isValid' => false,
                    'messageAr' => 'كود الخصم غير صالح أو منتهي الصلاحية أو تجاوز الحد الأقصى للاستخدام',
                    'discountPercent' => 0,
                    'discountAmount' => 0.0,
                    'finalAmountEgp' => $orderAmount,
                ];
            }

            $discountAmt = $coupon->calculateDiscount($orderAmount);
            $finalAmt = max(0.0, round($orderAmount - $discountAmt, 2));

            return [
                'isValid' => true,
                'code' => $coupon->code,
                'couponCode' => $coupon->code,
                'discountPercent' => (int) $coupon->discount_percent,
                'discountAmount' => $discountAmt,
                'finalAmountEgp' => $finalAmt,
                'messageAr' => "تم تطبيق كود الخصم بنجاح ({$coupon->discount_percent}%)",
            ];
        }

        return [
            'isValid' => false,
            'messageAr' => 'كود الخصم غير صحيح أو منتهي الصلاحية.',
            'discountPercent' => 0,
            'discountAmount' => 0.0,
            'finalAmountEgp' => $orderAmount,
        ];
    }

    /**
     * Subscribe to a center tier (Plus / Pro).
     * - STRICT rule: active paid plan OR pending request must be cancelled first.
     * - Free effective price (Super Admin temporary free promo / 100% coupon): activates immediately without receipt.
     * - Paid effective price (> 0 EGP): requires transaction reference + payment receipt & waits for Super Admin approval.
     */
    public function subscribeOrUpgrade(User $center, array $data): array
    {
        $rawTier = strtolower(trim((string) ($data['plan_tier'] ?? $data['planTier'] ?? '')));
        // Accept frontend plan IDs seamlessly (e.g. 'plan-center-plus' -> 'plus')
        if (str_starts_with($rawTier, 'plan-center-')) {
            $rawTier = substr($rawTier, strlen('plan-center-'));
        }

        $tier = CenterPlanTier::tryFrom($rawTier);
        if (! $tier) {
            throw ValidationException::withMessages([
                'plan_tier' => ['الباقة المحددة غير صالحة.'],
            ]);
        }

        if ($tier === CenterPlanTier::FREE) {
            throw ValidationException::withMessages([
                'plan_tier' => [__('messages.billing.cannot_subscribe_free')],
            ]);
        }

        $existingPending = CenterSubscription::where('center_id', $center->id)
            ->where('status', 'pending_review')
            ->latest('id')
            ->first();

        if ($existingPending) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'لديك طلب اشتراك قيد المراجعة حالياً. يرجى انتظار اعتماد الإدارة أو إلغاء الطلب المعلّق أولاً.',
                'error_code' => 'PENDING_SUBSCRIPTION_EXISTS',
                'pending_request' => $this->formatSubscriptionRequest($existingPending),
            ], Response::HTTP_CONFLICT));
        }

        $currentTier = $this->resolveActivePlanTier($center);
        if ($currentTier !== CenterPlanTier::FREE) {
            $isEn = app()->getLocale() === 'en';
            $currentLabel = $isEn ? $currentTier->labelEn() : $currentTier->labelAr();

            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => __('messages.billing.must_cancel_first', ['plan' => $currentLabel]),
                'error_code' => 'ACTIVE_SUBSCRIPTION_EXISTS',
                'current_plan' => $currentTier->value,
                'current_plan_name_ar' => $currentTier->labelAr(),
                'current_plan_name_en' => $currentTier->labelEn(),
            ], Response::HTTP_CONFLICT));
        }

        $rawPeriod = strtolower(trim((string) ($data['billing_period'] ?? $data['billingPeriod'] ?? 'monthly')));
        $period = BillingPeriod::tryFrom($rawPeriod) ?? BillingPeriod::MONTHLY;

        $fallbackPrice = (float) (self::PRICING[$tier->value][$period->value] ?? 200.0);
        $resolvedPricing = PlatformSubscriptionPlan::resolveAuthoritativePrice(
            'center',
            $tier->value,
            $period->value,
            $fallbackPrice
        );
        $basePrice = (float) $resolvedPricing['basePrice'];
        $isFreePromo = (bool) $resolvedPricing['isFreePromo'];

        $paymentMethodRaw = strtolower(trim((string) ($data['payment_method'] ?? 'instapay')));
        $paymentMethod = PaymentMethod::tryFrom($paymentMethodRaw) ?? PaymentMethod::INSTAPAY;

        $transactionRef = trim(strip_tags((string) ($data['transaction_ref'] ?? $data['transaction_reference'] ?? '')));
        $senderRefParts = array_filter([
            ! empty($data['sender_phone']) ? trim(strip_tags((string) $data['sender_phone'])) : null,
            ! empty($data['sender_ipa']) ? trim(strip_tags((string) $data['sender_ipa'])) : null,
            $transactionRef !== '' ? $transactionRef : null,
        ]);
        $senderReference = ! empty($senderRefParts) ? implode(' | ', $senderRefParts) : null;

        /** @var UploadedFile|null $receiptFile */
        $receiptFile = ($data['receipt_file'] ?? null) instanceof UploadedFile ? $data['receipt_file'] : null;

        $periodLabelAr = match ($period) {
            BillingPeriod::MONTHLY => 'شهرياً',
            BillingPeriod::TERM => 'نصف سنوي (5 شهور)',
            BillingPeriod::ANNUAL => 'سنة دراسية كاملة (10 شهور)',
        };

        $displayTierAr = $resolvedPricing['planNameAr'] ?: $tier->labelAr();
        $displayTierEn = $resolvedPricing['planNameEn'] ?: $tier->labelEn();
        $planNameAr = "{$displayTierAr} — {$periodLabelAr}";
        $planNameEn = "{$displayTierEn} ({$period->value})";

        $startsAt = Carbon::now();
        $renewsAt = $isFreePromo && $resolvedPricing['freePromoUntil'] instanceof Carbon && $resolvedPricing['freePromoUntil']->isFuture()
            ? $resolvedPricing['freePromoUntil']->copy()
            : $startsAt->copy()->addDays($period->durationDays());

        /** @var CenterSubscription $subscription */
        /** @var CenterInvoice $invoice */
        /** @var bool $requiresApproval */
        [$subscription, $invoice, $requiresApproval] = $this->transaction(function () use (
            $center,
            $tier,
            $period,
            $basePrice,
            $isFreePromo,
            $startsAt,
            $renewsAt,
            $planNameAr,
            $planNameEn,
            $paymentMethod,
            $transactionRef,
            $senderReference,
            $receiptFile,
            $data
        ) {
            $discountAmount = 0.0;
            $appliedCoupon = null;

            if ($basePrice > 0 && ! empty($data['coupon_code'])) {
                $cleanCode = strtoupper(trim(strip_tags((string) $data['coupon_code'])));
                /** @var DiscountCoupon|null $dbCoupon */
                $dbCoupon = DiscountCoupon::where('code', $cleanCode)->lockForUpdate()->first();

                if ($dbCoupon && $dbCoupon->isValid($basePrice)) {
                    $discountAmount = $dbCoupon->calculateDiscount($basePrice);
                    $appliedCoupon = $dbCoupon->code;
                    $dbCoupon->increment('used_count');
                }
            }

            $finalPrice = max(0.0, round($basePrice - $discountAmount, 2));
            $needsReview = $finalPrice > 0.0;

            if ($needsReview) {
                if (mb_strlen($transactionRef) < 3) {
                    throw ValidationException::withMessages([
                        'transaction_ref' => ['يرجى إدخال كود العملية / الرقم المرجعي للتحويل (3 أحرف على الأقل).'],
                    ]);
                }
                if (! $receiptFile) {
                    throw ValidationException::withMessages([
                        'receipt' => ['يرجى إرفاق صورة أو ملف إيصال التحويل ليتم مراجعته واعتماده من إدارة المنصة.'],
                    ]);
                }
            }

            $receiptMeta = $receiptFile
                ? $this->receiptService->storeReceipt($receiptFile, 'center', (int) $center->id)
                : null;

            if (! $needsReview) {
                CenterSubscription::where('center_id', $center->id)
                    ->where('status', 'active')
                    ->update(['status' => 'superseded']);
            }

            $sub = CenterSubscription::create([
                'center_id' => $center->id,
                'plan_tier' => $tier,
                'plan_name_ar' => $planNameAr,
                'plan_name_en' => $planNameEn,
                'billing_period' => $period,
                'amount_egp' => $finalPrice,
                'base_amount_egp' => $basePrice,
                'discount_amount_egp' => $discountAmount,
                'coupon_code' => $appliedCoupon,
                'payment_method' => $needsReview ? $paymentMethod->value : 'free_promo',
                'transaction_reference' => $transactionRef !== '' ? $transactionRef : null,
                'sender_reference' => $senderReference,
                'receipt_path' => $receiptMeta['path'] ?? null,
                'receipt_disk' => $receiptMeta['disk'] ?? 'local',
                'receipt_original_name' => $receiptMeta['original_name'] ?? null,
                'receipt_mime_type' => $receiptMeta['mime_type'] ?? null,
                'is_free_promo' => $isFreePromo,
                'starts_at' => $startsAt,
                'renews_at' => $renewsAt,
                'status' => $needsReview ? 'pending_review' : 'active',
            ]);

            if (! $needsReview) {
                $this->syncProfilePlanTier($center, $tier, true);
            }

            $inv = CenterInvoice::create([
                'invoice_number' => CenterInvoice::generateUniqueInvoiceNumber(),
                'center_id' => $center->id,
                'subscription_id' => $sub->id,
                'description_ar' => "اشتراك {$planNameAr}",
                'description_en' => "Subscription: {$planNameEn}",
                'base_amount_egp' => $basePrice,
                'discount_amount_egp' => $discountAmount,
                'final_amount_egp' => $finalPrice,
                'coupon_code' => $appliedCoupon,
                'payment_method' => $paymentMethod,
                'sender_reference' => $senderReference,
                'transaction_reference' => $transactionRef !== '' ? $transactionRef : null,
                'receipt_path' => $receiptMeta['path'] ?? null,
                'status' => $needsReview ? InvoiceStatus::PENDING : InvoiceStatus::PAID,
                'paid_at' => $needsReview ? null : $startsAt,
            ]);

            return [$sub, $inv, $needsReview];
        });

        $this->logSecurityEvent(
            $requiresApproval ? 'center.subscription.submitted_for_review' : 'center.plan_subscribed',
            [
                'center_id' => $center->id,
                'tier' => $tier->value,
                'period' => $period->value,
                'invoice_number' => $invoice->invoice_number,
                'final_price' => $invoice->final_amount_egp,
                'is_free_promo' => $isFreePromo,
                'payment_method' => $paymentMethod->value,
                'transaction_reference' => $transactionRef !== '' ? $transactionRef : null,
                'coupon_code' => $invoice->coupon_code,
            ],
            'info',
            $subscription
        );

        // A1 (ALARM): Ring Super Admin continuous alarm whenever a paid center subscription request awaits approval
        if ($requiresApproval) {
            app(AdminNotificationService::class)->notifySubscriptionRequest(
                'center',
                $center,
                (string) $subscription->uuid,
                $planNameAr,
                $planNameEn,
                (float) $invoice->final_amount_egp,
                $paymentMethod->value,
            );
        }

        return [
            'subscription' => $subscription,
            'invoice' => $invoice,
            'activeSub' => $this->getActiveSubscription($center),
            'pendingRequest' => $requiresApproval ? $this->formatSubscriptionRequest($subscription) : null,
            'requiresApproval' => $requiresApproval,
            'status' => $subscription->status,
            'usage' => $this->getUsageStats($center),
            'daysRemaining' => $period->durationDays(),
            'messageAr' => $requiresApproval
                ? "تم إرسال طلب اشتراك {$planNameAr} وإيصال الدفع للمراجعة بنجاح — سيتم تفعيل الباقة فور اعتماد الإدارة."
                : "تم تفعيل {$planNameAr} مجاناً بنجاح فوراً بدون انتظار!",
        ];
    }

    /**
     * Cancel either a pending approval subscription request OR the center's active paid subscription.
     */
    public function cancelSubscription(User $center): array
    {
        $pending = CenterSubscription::where('center_id', $center->id)
            ->where('status', 'pending_review')
            ->latest('id')
            ->first();

        if ($pending) {
            $this->transaction(function () use ($pending): void {
                $pending->update([
                    'status' => 'cancelled',
                    'cancelled_at' => Carbon::now(),
                ]);

                CenterInvoice::where('subscription_id', $pending->id)
                    ->where('status', InvoiceStatus::PENDING->value)
                    ->update(['status' => InvoiceStatus::FAILED->value]);

                if (! empty($pending->coupon_code)) {
                    DiscountCoupon::where('code', $pending->coupon_code)
                        ->where('used_count', '>', 0)
                        ->decrement('used_count');
                }
            });

            $this->logSecurityEvent('center.subscription.request_cancelled', [
                'center_id' => $center->id,
                'subscription_uuid' => $pending->uuid,
            ], 'info', $pending);

            $adminNotif = app(AdminNotificationService::class);
            $adminNotif->resolveSubscriptionAlarm((string) $pending->uuid);
            $planLabel = (string) ($pending->plan_name_ar ?: 'باقة السنتر');
            $adminNotif->notifyAllAdmins(AdminNotificationType::SUBSCRIPTION_CANCELLED, [
                'title_ar' => 'إلغاء طلب اشتراك سنتر تعليمي',
                'title_en' => 'Center Subscription Request Cancelled',
                'body_ar' => "قام السنتر التعليمي «{$center->name}» بإلغاء طلب اشتراكه المعلّق ({$planLabel}).",
                'body_en' => "Educational center \"{$center->name}\" cancelled their pending subscription request ({$planLabel}).",
                'action_url' => '/admin/dashboard?tab=financials&sub=approvals',
                'actor_name' => $center->name,
                'metadata' => ['role' => 'center', 'subscriptionUuid' => $pending->uuid],
                'dedupe_key' => "a2:sub-cancel:center:{$pending->uuid}",
            ]);

            return [
                'activeSub' => $this->getActiveSubscription($center),
                'pendingRequest' => null,
                'usage' => $this->getUsageStats($center),
                'previousPlan' => is_object($pending->plan_tier) ? $pending->plan_tier->value : (string) $pending->plan_tier,
                'cancelledType' => 'pending_request',
                'messageAr' => 'تم إلغاء طلب الاشتراك المعلّق بنجاح. يمكنك الآن اختيار باقة أخرى.',
            ];
        }

        $currentTier = $this->resolveActivePlanTier($center);

        if ($currentTier === CenterPlanTier::FREE) {
            throw ValidationException::withMessages([
                'subscription' => [__('messages.billing.no_active_paid_subscription')],
            ]);
        }

        $cancelledSub = $this->transaction(function () use ($center) {
            /** @var CenterSubscription|null $active */
            $active = CenterSubscription::where('center_id', $center->id)
                ->where('status', 'active')
                ->latest('id')
                ->first();

            CenterSubscription::where('center_id', $center->id)
                ->where('status', 'active')
                ->update([
                    'status' => 'cancelled',
                    'cancelled_at' => Carbon::now(),
                ]);

            $this->syncProfilePlanTier($center, CenterPlanTier::FREE, true);

            return $active;
        });

        $this->logSecurityEvent(
            'center.plan_cancelled',
            [
                'center_id' => $center->id,
                'previous_plan' => $currentTier->value,
                'subscription_uuid' => $cancelledSub?->uuid,
            ],
            'info',
            $cancelledSub
        );

        return [
            'activeSub' => $this->getActiveSubscription($center),
            'pendingRequest' => null,
            'usage' => $this->getUsageStats($center),
            'previousPlan' => $currentTier->value,
            'cancelledType' => 'active_subscription',
            'messageAr' => __('messages.billing.cancelled_successfully'),
        ];
    }

    /**
     * Ensure CenterProfile exists for this user and keep plan_tier synchronized.
     */
    public function syncProfilePlanTier(User $center, CenterPlanTier $tier, bool $createIfMissing = false): void
    {
        if ($createIfMissing) {
            $profile = CenterProfile::firstOrCreate(
                ['user_id' => $center->id],
                [
                    'name_ar' => $center->name ?: 'السنتر التعليمي',
                    'name_en' => $center->name ?: 'Educational Center',
                    'phone' => $center->phone,
                ]
            );
            $profile->forceFill(['plan_tier' => $tier])->save();
            $center->setRelation('centerProfile', $profile);

            return;
        }

        CenterProfile::where('user_id', $center->id)->update([
            'plan_tier' => $tier->value,
        ]);

        if ($center->relationLoaded('centerProfile') && $center->centerProfile) {
            $center->centerProfile->forceFill(['plan_tier' => $tier]);
        }
    }
}
