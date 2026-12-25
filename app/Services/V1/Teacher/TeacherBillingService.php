<?php

namespace App\Services\V1\Teacher;

use App\Enums\AdminNotificationType;
use App\Enums\BillingPeriod;
use App\Enums\DirectPaymentStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\TeacherPlanTier;
use App\Models\Course;
use App\Models\DiscountCoupon;
use App\Models\GroupEnrollment;
use App\Models\Lesson;
use App\Models\PlatformSubscriptionPlan;
use App\Models\StudentDirectPayment;
use App\Models\StudyGroup;
use App\Models\TeacherInvoice;
use App\Models\TeacherProfile;
use App\Models\TeacherSubscription;
use App\Models\User;
use App\Repositories\Contracts\TeacherProfileRepositoryInterface;
use App\Services\V1\Admin\AdminNotificationService;
use App\Services\V1\AI\AiCreditService;
use App\Services\V1\SubscriptionReceiptService;
use App\Traits\HasSecurityAudit;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class TeacherBillingService
{
    use HasSecurityAudit;

    /**
     * Authoritative fallback pricing matrix (EGP) for the 3 teacher subscription tiers:
     * Free (0 EGP, 0 AI credits), Plus (199 EGP/mo, 150 AI credits), Pro (299 EGP/mo, 300 AI credits).
     * Live DB values (including Super Admin discounts & temporary free promos) always take precedence.
     */
    public const PRICING = [
        'free' => [
            'monthly' => 0.0,
            'term' => 0.0,
            'annual' => 0.0,
        ],
        'plus' => [
            'monthly' => 199.0,
            'term' => 995.0,
            'annual' => 1990.0,
        ],
        'pro' => [
            'monthly' => 299.0,
            'term' => 1495.0,
            'annual' => 2990.0,
        ],
    ];

    public function __construct(
        protected TeacherProfileRepositoryInterface $profileRepository,
        protected SubscriptionReceiptService $receiptService
    ) {}

    /**
     * Authoritative 3-tier teacher subscription plans catalog (Free, Plus, Pro).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPlansCatalog(): array
    {
        return PlatformSubscriptionPlan::overlayRoleCatalog('teacher', [
            [
                'id' => 'teacher-plan-free',
                'tier' => TeacherPlanTier::FREE->value,
                'nameAr' => 'الباقة المجانية للمعلم',
                'nameEn' => 'Teacher Free',
                'subtitleAr' => 'ابدأ تجربتك على المنصة بإنشاء كورس واحد ومجموعة واحدة مجاناً (0 كريدت AI).',
                'subtitleEn' => 'Start on the platform with 1 course, up to 3 lessons, and 1 study group for free (0 AI credits).',
                'monthlyAiCredits' => 0,
                'popular' => false,
                'pricing' => [
                    'monthly' => [
                        'priceEgp' => 0,
                        'originalPriceEgp' => null,
                        'periodAr' => 'مجاناً مدى الحياة',
                        'periodEn' => 'Forever Free',
                        'badgeAr' => 'مجانية 100% • 0 كريدت AI',
                        'badgeEn' => '100% Free • 0 AI Credits',
                    ],
                    'term' => [
                        'priceEgp' => 0,
                        'originalPriceEgp' => null,
                        'periodAr' => 'مجاناً مدى الحياة',
                        'periodEn' => 'Forever Free',
                        'badgeAr' => 'مجانية 100%',
                        'badgeEn' => '100% Free',
                    ],
                    'annual' => [
                        'priceEgp' => 0,
                        'originalPriceEgp' => null,
                        'periodAr' => 'مجاناً مدى الحياة',
                        'periodEn' => 'Forever Free',
                        'badgeAr' => 'مجانية 100%',
                        'badgeEn' => '100% Free',
                    ],
                ],
                'featuresAr' => [
                    'إنشاء كورس دراسي واحد (حتى 3 حصص بدون AI)',
                    'إنشاء مجموعة دراسية واحدة فقط بحد أقصى 50 طالب',
                    'إدارة قائمة طلاب المجموعة وتسجيل الحضور والغياب بالباركود',
                    '0 كريدت ذكاء اصطناعي (الترقية أو شحن كريدت يفتح أدوات AI فوراً)',
                ],
                'featuresEn' => [
                    'Create 1 active course (up to 3 lessons without AI)',
                    'Create 1 study group with up to 50 students max',
                    'Student roster management and QR attendance tracking',
                    '0 AI credits (upgrade or top up credits to unlock AI tools)',
                ],
                'limitationsAr' => [
                    'الجدول الأسبوعي المنظّم للمجموعات والحصص',
                    'الامتحانات الإلكترونية والواجبات ودوري الكورس والشهادات والماليات',
                    'رصيد كريدت الذكاء الاصطناعي (AI) على الحصص',
                ],
                'limitationsEn' => [
                    'Weekly timetable organizer for groups & sessions',
                    'Exams, Homework grading, Course Leagues, Certificates & Financials',
                    'AI credits allowance for lesson transcription & analysis',
                ],
            ],
            [
                'id' => 'teacher-plan-plus',
                'tier' => TeacherPlanTier::PLUS->value,
                'nameAr' => 'باقة المعلم بلس (Plus)',
                'nameEn' => 'Teacher Plus',
                'subtitleAr' => '150 كريدت ذكاء اصطناعي شهرياً + كل أدوات التدريس والامتحانات والماليات (حتى 12 مجموعة).',
                'subtitleEn' => '150 monthly AI credits + full teaching suite (up to 12 groups, unlimited courses & lessons, exams & financials).',
                'monthlyAiCredits' => 150,
                'popular' => true,
                'pricing' => [
                    'monthly' => [
                        'priceEgp' => 199,
                        'originalPriceEgp' => null,
                        'periodAr' => 'اشتراك شهري (30 يوماً)',
                        'periodEn' => 'Monthly (30 days)',
                        'badgeAr' => '150 كريدت AI شهرياً',
                        'badgeEn' => '150 AI Credits / mo',
                    ],
                    'term' => [
                        'priceEgp' => 995,
                        'originalPriceEgp' => null,
                        'periodAr' => 'نصف سنة دراسية (5 شهور)',
                        'periodEn' => 'Semester Pass (5 Months)',
                        'badgeAr' => '150 كريدت / شهر × 5 شهور',
                        'badgeEn' => '150 credits/mo × 5 mo',
                    ],
                    'annual' => [
                        'priceEgp' => 1990,
                        'originalPriceEgp' => null,
                        'periodAr' => 'سنة دراسية كاملة (10 شهور)',
                        'periodEn' => 'Full Academic Year (10 Mo)',
                        'badgeAr' => '150 كريدت / شهر × 10 شهور',
                        'badgeEn' => '150 credits/mo × 10 mo',
                    ],
                ],
                'featuresAr' => [
                    '150 كريدت ذكاء اصطناعي شهرياً (التفريغ النصي، الملخصات، خرائط المفاهيم والفصول الذكية)',
                    'إنشاء حتى 12 مجموعة دراسية بعدد طلاب مفتوح وكورسات وحصص غير محدودة',
                    'الجدول الأسبوعي الكامل لتنظيم مواعيد المجموعات والملاحظات بدون تعارض',
                    'الامتحانات الإلكترونية وبنك الأسئلة + الواجبات والتصحيح الكامل',
                    'دوري الكورس التنافسي، الشهادات المعتمدة بكود QR، وإدارة المدفوعات والماليات',
                    'إمكانية شراء كريدت إضافي في أي وقت (150 كريدت بـ 69 ج.م أو 600 كريدت بـ 249 ج.م)',
                ],
                'featuresEn' => [
                    '150 AI credits/month (AI Transcript, Summaries, Concept Maps & Smart Chapters)',
                    'Create up to 12 study groups with unlimited students, courses & lessons',
                    'Full Weekly Schedule organizer with conflict detection & notes',
                    'Online Exams, Question Bank & Homework grading workflows',
                    'Course Leagues, QR-verified Certificates & Direct Financials',
                    'Buy extra credit packs anytime (150 for 69 EGP or 600 for 249 EGP)',
                ],
                'limitationsAr' => [
                    'الحد الأقصى 12 مجموعة دراسية (أكثر من ذلك متاح في برو)',
                ],
                'limitationsEn' => [
                    'Up to 12 study groups (unlimited in Teacher Pro)',
                ],
            ],
            [
                'id' => 'teacher-plan-pro',
                'tier' => TeacherPlanTier::PRO->value,
                'nameAr' => 'باقة المعلم برو (Pro)',
                'nameEn' => 'Teacher Pro',
                'subtitleAr' => '300 كريدت ذكاء اصطناعي شهرياً + مجموعات غير محدودة + كافة أدوات التدريس والـ AI.',
                'subtitleEn' => '300 monthly AI credits + unlimited study groups + complete AI lesson studio & teaching workspace.',
                'monthlyAiCredits' => 300,
                'popular' => false,
                'pricing' => [
                    'monthly' => [
                        'priceEgp' => 299,
                        'originalPriceEgp' => null,
                        'periodAr' => 'اشتراك شهري (30 يوماً)',
                        'periodEn' => 'Monthly (30 days)',
                        'badgeAr' => '300 كريدت AI • مجموعات مفتوحة',
                        'badgeEn' => '300 AI Credits • Unlimited Groups',
                    ],
                    'term' => [
                        'priceEgp' => 1495,
                        'originalPriceEgp' => null,
                        'periodAr' => 'نصف سنة دراسية (5 شهور)',
                        'periodEn' => 'Semester Pass (5 Months)',
                        'badgeAr' => '300 كريدت / شهر × 5 شهور',
                        'badgeEn' => '300 credits/mo × 5 mo',
                    ],
                    'annual' => [
                        'priceEgp' => 2990,
                        'originalPriceEgp' => null,
                        'periodAr' => 'سنة دراسية كاملة (10 شهور)',
                        'periodEn' => 'Full Academic Year (10 Mo)',
                        'badgeAr' => '300 كريدت / شهر × 10 شهور',
                        'badgeEn' => '300 credits/mo × 10 mo',
                    ],
                ],
                'featuresAr' => [
                    '300 كريدت ذكاء اصطناعي شهرياً (ضعف رصيد بلس — مع إمكانية شراء كريدت زيادة)',
                    'إنشاء عدد غير محدود من المجموعات الدراسية والكورسات والحصص',
                    'التفريغ النصي الذكي المتزامن للحصص بالذكاء الاصطناعي (AI Speech-to-Text)',
                    'توليد خرائط المفاهيم التفاعلية (NotebookLM Concept Graph) وفهرسة الفصول الذكية',
                    'أقل عمولة منصة (5%) + حماية العلامة المائية وتنبيهات أولياء الأمور',
                ],
                'featuresEn' => [
                    '300 AI credits/month (2x Plus allowance + extra credit packs anytime)',
                    'Unlimited study groups, courses and lesson uploads',
                    'AI Synchronized Lesson Transcript (Speech-to-Text)',
                    'AI Interactive Concept Mind Maps & Smart Chapter Indexing',
                    'Lowest platform commission (5%), dynamic DRM watermark & parent alerts',
                ],
                'limitationsAr' => [],
                'limitationsEn' => [],
            ],
        ]);
    }

    /**
     * Resolve the teacher's authoritative active plan tier (auto-expiring past-due paid plans to Free).
     */
    public function resolveActivePlanTier(User $teacher): TeacherPlanTier
    {
        /** @var TeacherSubscription|null $active */
        $active = TeacherSubscription::where('teacher_id', $teacher->id)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        if ($active) {
            $tier = $active->plan_tier instanceof TeacherPlanTier
                ? $active->plan_tier
                : (TeacherPlanTier::tryFrom((string) $active->plan_tier) ?? TeacherPlanTier::FREE);

            if ($tier !== TeacherPlanTier::FREE && $active->renews_at && $active->renews_at->isPast()) {
                $active->update(['status' => 'expired']);
                $this->syncProfilePlanTier($teacher, TeacherPlanTier::FREE);

                return TeacherPlanTier::FREE;
            }

            return $tier;
        }

        // If the teacher had any prior paid/cancelled/expired subscription and none is active now, they are Free.
        $hasSubscriptionHistory = TeacherSubscription::where('teacher_id', $teacher->id)->exists();
        if ($hasSubscriptionHistory) {
            return TeacherPlanTier::FREE;
        }

        // Fallback to explicitly persisted teacher_profiles.plan_tier (which defaults to FREE for new teachers).
        $profileTier = $teacher->relationLoaded('teacherProfile') && $teacher->teacherProfile
            ? $teacher->teacherProfile->plan_tier
            : DB::table('teacher_profiles')->where('user_id', $teacher->id)->value('plan_tier');

        if ($profileTier instanceof TeacherPlanTier) {
            return $profileTier;
        }

        return TeacherPlanTier::tryFrom((string) $profileTier) ?? TeacherPlanTier::FREE;
    }

    /**
     * Return live quota consumption counts for the teacher.
     *
     * @return array<string, int>
     */
    public function getUsageStats(User $teacher): array
    {
        $coursesCount = Course::where('teacher_id', $teacher->id)->count();
        $lessonsCount = Lesson::where('teacher_id', $teacher->id)
            ->where(fn ($q) => $q->whereNull('course_id')->orWhereHas('course'))
            ->count();
        $groupsCount = StudyGroup::where('teacher_id', $teacher->id)->count();

        $groupStudentIds = GroupEnrollment::query()
            ->join('study_groups', 'study_groups.id', '=', 'group_enrollments.study_group_id')
            ->where('study_groups.teacher_id', $teacher->id)
            ->whereNull('study_groups.deleted_at')
            ->whereNull('group_enrollments.deleted_at')
            ->where('group_enrollments.status', EnrollmentStatus::ENROLLED->value)
            ->distinct()
            ->pluck('group_enrollments.student_id');

        $directPaidStudentIds = StudentDirectPayment::query()
            ->where('teacher_id', $teacher->id)
            ->where('status', DirectPaymentStatus::CONFIRMED)
            ->distinct()
            ->pluck('student_id');

        $studentsCount = $groupStudentIds->merge($directPaidStudentIds)->unique()->count();

        return [
            'coursesCount' => (int) $coursesCount,
            'lessonsCount' => (int) $lessonsCount,
            'groupsCount' => (int) $groupsCount,
            'studentsCount' => (int) $studentsCount,
        ];
    }

    /**
     * Resolve teacher's active subscription summary without ever fabricating a paid plan.
     *
     * @return array<string, mixed>
     */
    public function getActiveSubscription(User $teacher): array
    {
        $tier = $this->resolveActivePlanTier($teacher);

        /** @var TeacherSubscription|null $active */
        $active = TeacherSubscription::where('teacher_id', $teacher->id)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        $isFree = $tier === TeacherPlanTier::FREE;
        $period = ($active && $active->billing_period instanceof BillingPeriod)
            ? $active->billing_period
            : BillingPeriod::MONTHLY;

        $daysRemaining = (! $isFree && $active?->renews_at)
            ? max(0, (int) ceil(Carbon::now()->diffInHours($active->renews_at, false) / 24))
            : null;

        $highlightsAr = match ($tier) {
            TeacherPlanTier::PRO => [
                '300 كريدت ذكاء اصطناعي شهرياً + شحن كريدت إضافي',
                'مجموعات وكورسات وحصص غير محدودة',
                'الجدول الأسبوعي + الامتحانات والواجبات والماليات',
                'كامل أدوات الذكاء الاصطناعي (AI) على الحصص',
            ],
            TeacherPlanTier::PLUS => [
                '150 كريدت ذكاء اصطناعي شهرياً + شحن كريدت إضافي',
                'حتى 12 مجموعة دراسية بطلاب مفتوحين وكورسات وحصص غير محدودة',
                'كامل أدوات الذكاء الاصطناعي (AI) على الحصص',
                'الجدول الأسبوعي + الامتحانات والواجبات والماليات',
            ],
            TeacherPlanTier::FREE => [
                'كورس واحد (حتى 3 حصص بدون AI)',
                'مجموعة دراسية واحدة (حتى 50 طالب)',
                'الحضور والغياب وإدارة قائمة الطلاب (0 كريدت AI)',
            ],
        };

        $highlightsEn = match ($tier) {
            TeacherPlanTier::PRO => [
                '300 monthly AI credits + extra credit top-ups',
                'Unlimited Groups, Courses & Lessons',
                'Weekly Schedule, Exams, Homework & Financials',
                'Full Lesson AI Suite (Transcript & Mind Maps)',
            ],
            TeacherPlanTier::PLUS => [
                '150 monthly AI credits + extra credit top-ups',
                'Up to 12 Study Groups & Unlimited Courses/Lessons',
                'Full Lesson AI Suite (Transcript & Mind Maps)',
                'Weekly Schedule, Exams, Homework & Financials',
            ],
            TeacherPlanTier::FREE => [
                '1 Course (Up to 3 Lessons, No AI)',
                '1 Study Group (Up to 50 Students)',
                'Student Roster & QR Attendance (0 AI Credits)',
            ],
        };

        return [
            'id' => $active?->uuid,
            'planTier' => $tier->value,
            'planNameAr' => $active?->plan_name_ar ?: $tier->labelAr(),
            'planNameEn' => $active?->plan_name_en ?: $tier->labelEn(),
            'billingPeriod' => $period->value,
            'status' => $active?->status ?? 'active',
            'isFree' => $isFree,
            'isFreePromo' => (bool) ($active?->is_free_promo ?? false),
            'canCancel' => ! $isFree,
            'mustCancelToSwitch' => ! $isFree,
            'startsAt' => $active?->starts_at?->toDateString() ?? $teacher->created_at?->toDateString(),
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
    protected function formatSubscriptionRequest(?TeacherSubscription $sub): ?array
    {
        if (! $sub) {
            return null;
        }

        $tierVal = $sub->plan_tier instanceof TeacherPlanTier ? $sub->plan_tier->value : (string) $sub->plan_tier;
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
    protected function resolvePendingAndRejectedRequests(User $teacher): array
    {
        $pending = TeacherSubscription::where('teacher_id', $teacher->id)
            ->where('status', 'pending_review')
            ->latest('id')
            ->first();

        $latestActiveOrPendingId = TeacherSubscription::where('teacher_id', $teacher->id)
            ->whereIn('status', ['active', 'pending_review'])
            ->max('id') ?? 0;

        $rejected = TeacherSubscription::where('teacher_id', $teacher->id)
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
     * Get active plan, plan catalog, usage quotas, and invoice history for the teacher.
     *
     * @return array<string, mixed>
     */
    public function getBillingSummary(User $teacher): array
    {
        $activeSub = $this->getActiveSubscription($teacher);
        $requestState = $this->resolvePendingAndRejectedRequests($teacher);
        $usage = $this->getUsageStats($teacher);
        $plans = $this->getPlansCatalog();

        $invoices = TeacherInvoice::where('teacher_id', $teacher->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (TeacherInvoice $inv) {
                $methodValue = $inv->payment_method?->value ?? 'vodafone';
                $methodAr = $inv->payment_method?->label() ?? 'فودافون كاش';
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
                    'discountEgp' => (float) $inv->discount_amount_egp,
                    'discountAmountEgp' => (float) $inv->discount_amount_egp,
                    'finalAmountEgp' => $amountNum,
                    'amountEgp' => $amountNum,
                    'amount' => "{$amountNum} ج.م",
                    'amountEn' => "{$amountNum} EGP",
                    'couponCode' => $inv->coupon_code,
                    'paymentMethod' => $methodValue,
                    'method' => $methodValue,
                    'methodLabelAr' => $methodAr,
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
            'aiCredits' => app(AiCreditService::class)->getFullWalletOverview($teacher),
            'creditPacks' => AiCreditService::extraCreditPacksCatalog(),
            'plans' => $plans,
            'pricingMatrix' => self::PRICING,
            'usage' => $usage,
            'invoices' => $invoices,
        ];
    }

    /**
     * Validate coupon code against database and default promotional codes.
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
                'discountEgp' => 0.0,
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
                    'discountEgp' => 0.0,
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
                'discountEgp' => $discountAmt,
                'finalAmountEgp' => $finalAmt,
                'messageAr' => "تم تطبيق كود الخصم بنجاح ({$coupon->discount_percent}%)",
            ];
        }

        return [
            'isValid' => false,
            'messageAr' => 'كود الخصم غير صحيح أو غير مفعّل.',
            'discountPercent' => 0,
            'discountAmount' => 0.0,
            'discountEgp' => 0.0,
            'finalAmountEgp' => $orderAmount,
        ];
    }

    /**
     * Subscribe to a teacher tier (Plus / Pro).
     * - STRICT rule: active paid plan OR pending request must be cancelled first.
     * - Free effective price (Super Admin temporary free promo / 100% coupon): activates immediately without receipt.
     * - Paid effective price (> 0 EGP): requires transaction reference + payment receipt & waits for Super Admin approval.
     */
    public function subscribeOrUpgrade(User $teacher, array $data): array
    {
        $rawTier = strtolower(trim((string) ($data['plan_tier'] ?? $data['planTier'] ?? '')));
        $tier = TeacherPlanTier::tryFrom($rawTier);

        if (! $tier) {
            throw ValidationException::withMessages([
                'plan_tier' => ['الباقة المحددة غير صالحة.'],
            ]);
        }

        if ($tier === TeacherPlanTier::FREE) {
            throw ValidationException::withMessages([
                'plan_tier' => [__('messages.billing.cannot_subscribe_free')],
            ]);
        }

        $existingPending = TeacherSubscription::where('teacher_id', $teacher->id)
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

        // Enforce mandatory cancel-before-switch rule
        $currentTier = $this->resolveActivePlanTier($teacher);
        if ($currentTier !== TeacherPlanTier::FREE) {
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

        $fallbackPrice = (float) (self::PRICING[$tier->value][$period->value] ?? 199.0);
        $resolvedPricing = PlatformSubscriptionPlan::resolveAuthoritativePrice(
            'teacher',
            $tier->value,
            $period->value,
            $fallbackPrice
        );
        $basePrice = (float) $resolvedPricing['basePrice'];
        $isFreePromo = (bool) $resolvedPricing['isFreePromo'];

        $paymentMethodRaw = strtolower(trim((string) ($data['payment_method'] ?? 'vodafone')));
        $paymentMethod = PaymentMethod::tryFrom($paymentMethodRaw) ?? PaymentMethod::VODAFONE;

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
            BillingPeriod::TERM => 'نصف سنوي (ترم دراسي)',
            BillingPeriod::ANNUAL => 'سنة دراسية كاملة',
        };

        $displayTierAr = $resolvedPricing['planNameAr'] ?: $tier->labelAr();
        $displayTierEn = $resolvedPricing['planNameEn'] ?: $tier->labelEn();
        $planNameAr = "{$displayTierAr} — {$periodLabelAr}";
        $planNameEn = "{$displayTierEn} ({$period->value})";

        $startsAt = Carbon::now();
        $renewsAt = $isFreePromo && $resolvedPricing['freePromoUntil'] instanceof Carbon && $resolvedPricing['freePromoUntil']->isFuture()
            ? $resolvedPricing['freePromoUntil']->copy()
            : $startsAt->copy()->addDays($period->durationDays());

        /** @var TeacherSubscription $subscription */
        /** @var TeacherInvoice $invoice */
        /** @var bool $requiresApproval */
        [$subscription, $invoice, $requiresApproval] = DB::transaction(function () use (
            $teacher,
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
                ? $this->receiptService->storeReceipt($receiptFile, 'teacher', (int) $teacher->id)
                : null;

            if (! $needsReview) {
                TeacherSubscription::where('teacher_id', $teacher->id)
                    ->where('status', 'active')
                    ->update(['status' => 'superseded']);
            }

            $sub = TeacherSubscription::create([
                'teacher_id' => $teacher->id,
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
                $this->syncProfilePlanTier($teacher, $tier, true);
                app(AiCreditService::class)->syncPlanCreditsOnSubscriptionChange($teacher, 'teacher', $tier->value, $startsAt);
            }

            $inv = TeacherInvoice::create([
                'invoice_number' => TeacherInvoice::generateUniqueInvoiceNumber(),
                'teacher_id' => $teacher->id,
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
            $requiresApproval ? 'teacher.subscription.submitted_for_review' : 'teacher.plan_subscribed',
            [
                'teacher_id' => $teacher->id,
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

        // A1 (ALARM): Ring Super Admin continuous alarm whenever a paid teacher subscription request awaits approval
        if ($requiresApproval) {
            app(AdminNotificationService::class)->notifySubscriptionRequest(
                'teacher',
                $teacher,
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
            'activeSub' => $this->getActiveSubscription($teacher),
            'pendingRequest' => $requiresApproval ? $this->formatSubscriptionRequest($subscription) : null,
            'requiresApproval' => $requiresApproval,
            'status' => $subscription->status,
            'usage' => $this->getUsageStats($teacher),
            'daysRemaining' => $period->durationDays(),
            'messageAr' => $requiresApproval
                ? "تم إرسال طلب اشتراك {$planNameAr} وإيصال الدفع للمراجعة بنجاح — سيتم تفعيل الباقة فور اعتماد الإدارة."
                : "تم تفعيل {$planNameAr} مجاناً بنجاح فوراً بدون انتظار!",
        ];
    }

    /**
     * Cancel either a pending approval subscription request OR the teacher's active paid subscription.
     */
    public function cancelSubscription(User $teacher): array
    {
        $pending = TeacherSubscription::where('teacher_id', $teacher->id)
            ->where('status', 'pending_review')
            ->latest('id')
            ->first();

        if ($pending) {
            DB::transaction(function () use ($pending): void {
                $pending->update([
                    'status' => 'cancelled',
                    'cancelled_at' => Carbon::now(),
                ]);

                TeacherInvoice::where('subscription_id', $pending->id)
                    ->where('status', InvoiceStatus::PENDING->value)
                    ->update(['status' => InvoiceStatus::FAILED->value]);

                if (! empty($pending->coupon_code)) {
                    DiscountCoupon::where('code', $pending->coupon_code)
                        ->where('used_count', '>', 0)
                        ->decrement('used_count');
                }
            });

            $this->logSecurityEvent('teacher.subscription.request_cancelled', [
                'teacher_id' => $teacher->id,
                'subscription_uuid' => $pending->uuid,
            ], 'info', $pending);

            $adminNotif = app(AdminNotificationService::class);
            $adminNotif->resolveSubscriptionAlarm((string) $pending->uuid);
            $planLabel = (string) ($pending->plan_name_ar ?: 'باقة المعلم');
            $adminNotif->notifyAllAdmins(AdminNotificationType::SUBSCRIPTION_CANCELLED, [
                'title_ar' => 'إلغاء طلب اشتراك معلم',
                'title_en' => 'Teacher Subscription Request Cancelled',
                'body_ar' => "قام المعلم «{$teacher->name}» بإلغاء طلب اشتراكه المعلّق ({$planLabel}).",
                'body_en' => "Teacher \"{$teacher->name}\" cancelled their pending subscription request ({$planLabel}).",
                'action_url' => '/admin/dashboard?tab=financials&sub=approvals',
                'actor_name' => $teacher->name,
                'metadata' => ['role' => 'teacher', 'subscriptionUuid' => $pending->uuid],
                'dedupe_key' => "a2:sub-cancel:teacher:{$pending->uuid}",
            ]);

            return [
                'activeSub' => $this->getActiveSubscription($teacher),
                'pendingRequest' => null,
                'usage' => $this->getUsageStats($teacher),
                'previousPlan' => is_object($pending->plan_tier) ? $pending->plan_tier->value : (string) $pending->plan_tier,
                'cancelledType' => 'pending_request',
                'messageAr' => 'تم إلغاء طلب الاشتراك المعلّق بنجاح. يمكنك الآن اختيار باقة أخرى.',
            ];
        }

        $currentTier = $this->resolveActivePlanTier($teacher);

        if ($currentTier === TeacherPlanTier::FREE) {
            throw ValidationException::withMessages([
                'subscription' => [__('messages.billing.no_active_paid_subscription')],
            ]);
        }

        $cancelledSub = DB::transaction(function () use ($teacher) {
            /** @var TeacherSubscription|null $active */
            $active = TeacherSubscription::where('teacher_id', $teacher->id)
                ->where('status', 'active')
                ->latest('id')
                ->first();

            TeacherSubscription::where('teacher_id', $teacher->id)
                ->where('status', 'active')
                ->update([
                    'status' => 'cancelled',
                    'cancelled_at' => Carbon::now(),
                ]);

            $this->syncProfilePlanTier($teacher, TeacherPlanTier::FREE, true);
            app(AiCreditService::class)->syncPlanCreditsOnSubscriptionChange($teacher, 'teacher', TeacherPlanTier::FREE->value);

            return $active;
        });

        $this->logSecurityEvent(
            'teacher.plan_cancelled',
            [
                'teacher_id' => $teacher->id,
                'previous_plan' => $currentTier->value,
                'subscription_uuid' => $cancelledSub?->uuid,
            ],
            'info',
            $cancelledSub
        );

        return [
            'activeSub' => $this->getActiveSubscription($teacher),
            'pendingRequest' => null,
            'usage' => $this->getUsageStats($teacher),
            'previousPlan' => $currentTier->value,
            'cancelledType' => 'active_subscription',
            'messageAr' => __('messages.billing.cancelled_successfully'),
        ];
    }

    /**
     * Keep teacher_profiles.plan_tier synchronized with the authoritative subscription state.
     */
    protected function syncProfilePlanTier(User $teacher, TeacherPlanTier $tier, bool $createIfMissing = false): void
    {
        if ($createIfMissing) {
            $profile = $this->profileRepository->firstOrCreateForTeacher($teacher);
            $profile->forceFill(['plan_tier' => $tier])->save();
            $teacher->setRelation('teacherProfile', $profile);

            return;
        }

        TeacherProfile::where('user_id', $teacher->id)->update([
            'plan_tier' => $tier->value,
        ]);

        if ($teacher->relationLoaded('teacherProfile') && $teacher->teacherProfile) {
            $teacher->teacherProfile->forceFill(['plan_tier' => $tier]);
        }
    }
}
