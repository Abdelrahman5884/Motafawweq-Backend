<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add monthly_ai_credits to platform_subscription_plans
        if (Schema::hasTable('platform_subscription_plans') && ! Schema::hasColumn('platform_subscription_plans', 'monthly_ai_credits')) {
            Schema::table('platform_subscription_plans', function (Blueprint $table): void {
                $table->unsignedInteger('monthly_ai_credits')->default(0)->after('commission_percent');
            });
        }

        // 2. Add credit metering columns to ai_processing_jobs
        if (Schema::hasTable('ai_processing_jobs')) {
            Schema::table('ai_processing_jobs', function (Blueprint $table): void {
                if (! Schema::hasColumn('ai_processing_jobs', 'credits_charged')) {
                    $table->decimal('credits_charged', 10, 2)->default(0)->after('segments_count');
                }
                if (! Schema::hasColumn('ai_processing_jobs', 'word_count')) {
                    $table->unsignedInteger('word_count')->default(0)->after('credits_charged');
                }
            });
        }

        // 3. Create user_ai_credit_wallets
        if (! Schema::hasTable('user_ai_credit_wallets')) {
            Schema::create('user_ai_credit_wallets', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('plan_tier', 20)->default('free');
                $table->decimal('plan_credits_total', 10, 2)->default(0);
                $table->decimal('plan_credits_used', 10, 2)->default(0);
                $table->decimal('extra_credits_balance', 10, 2)->default(0);
                $table->decimal('extra_credits_used_cycle', 10, 2)->default(0);
                $table->decimal('lifetime_credits_used', 12, 2)->default(0);
                $table->timestamp('cycle_starts_at')->nullable();
                $table->timestamp('cycle_resets_at')->nullable();
                $table->string('warning_80_sent_cycle', 40)->nullable();
                $table->string('exhausted_sent_cycle', 40)->nullable();
                $table->timestamps();
            });
        }

        // 4. Create ai_credit_transactions (immutable audit ledger)
        if (! Schema::hasTable('ai_credit_transactions')) {
            Schema::create('ai_credit_transactions', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('wallet_id')->constrained('user_ai_credit_wallets')->cascadeOnDelete();
                $table->string('type', 30)->index(); // plan_grant, cycle_reset, topup_approved, ai_deduction, ai_refund, admin_adjustment
                $table->decimal('amount', 10, 2); // signed (+/-)
                $table->decimal('balance_after', 10, 2)->default(0);
                $table->decimal('plan_credits_delta', 10, 2)->default(0);
                $table->decimal('extra_credits_delta', 10, 2)->default(0);
                $table->decimal('cost_egp', 10, 2)->default(0);
                $table->string('unit_type', 24)->nullable(); // audio_minute, text_words, pack, plan
                $table->decimal('unit_value', 10, 2)->nullable();
                $table->string('reference_type', 60)->nullable();
                $table->string('reference_id', 80)->nullable();
                $table->string('description_ar', 255);
                $table->string('description_en', 255)->nullable();
                $table->json('meta')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['user_id', 'created_at']);
                $table->index(['reference_type', 'reference_id']);
            });
        }

        // 5. Create ai_credit_purchases (manual top-up requests: InstaPay / Vodafone Cash / Fawry + receipt)
        if (! Schema::hasTable('ai_credit_purchases')) {
            Schema::create('ai_credit_purchases', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('role', 20)->index(); // student | teacher
                $table->string('pack_key', 30); // pack_150 | pack_600
                $table->unsignedInteger('credits_amount');
                $table->decimal('base_amount_egp', 10, 2);
                $table->decimal('discount_amount_egp', 10, 2)->default(0);
                $table->decimal('amount_egp', 10, 2);
                $table->string('coupon_code', 50)->nullable();
                $table->string('payment_method', 30)->default('vodafone');
                $table->string('transaction_reference', 150)->nullable();
                $table->string('sender_reference', 200)->nullable();
                $table->string('receipt_path', 500)->nullable();
                $table->string('receipt_disk', 30)->default('local');
                $table->string('receipt_original_name', 255)->nullable();
                $table->string('receipt_mime_type', 100)->nullable();
                $table->string('invoice_number', 60)->nullable();
                $table->string('status', 30)->default('pending_review')->index(); // pending_review, approved, rejected, cancelled
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
                $table->index(['status', 'created_at']);
            });
        }

        // 6. Sync platform_subscription_plans to the authoritative Dec 2026 credit-based pricing catalog
        if (Schema::hasTable('platform_subscription_plans')) {
            $now = now();
            $canonicalPlans = [
                // ── Students ──
                [
                    'slug' => 'plan-student-free',
                    'target_role' => 'student',
                    'tier_key' => 'free',
                    'name_ar' => 'باقة الطالب المجانية',
                    'name_en' => 'Student Free',
                    'billing_cycle' => 'monthly',
                    'price_egp' => 0,
                    'term_price_egp' => 0,
                    'annual_price_egp' => 0,
                    'commission_percent' => null,
                    'monthly_ai_credits' => 0,
                    'badge_ar' => 'مجانية 100% • بدون AI',
                    'badge_en' => '100% Free • No AI',
                    'is_popular' => false,
                    'display_order' => 1,
                    'features_ar' => [
                        'الوصول للحصص المنشورة في مجموعاتك، الجدول الأسبوعي، الحضور والواجبات والامتحانات',
                        'المنافسة الكاملة في دوري المعلمين ودوري أبطال الجمهورية ونظام النقاط والترتيب',
                        'لوحة إنجازاتي الكاملة: التحديات الأسبوعية، شارات التميز، وخريطة الالتزام اليومي',
                        'شهادات إتمام وتفوق رسمية موثّقة برقم تسلسلي وكود QR',
                        '0 كريدت ذكاء اصطناعي (يمكنك الترقية أو شراء باقة كريدت في أي وقت)',
                    ],
                    'features_en' => [
                        'Full access to published lessons, weekly schedule, attendance, homework & exams',
                        'Full access to Teacher Course Leagues, Republic League & rankings',
                        'Achievements hub: weekly challenges, badges & 52-week activity heatmap',
                        'Official verified certificates with serial ID and QR verification',
                        '0 AI credits (upgrade or top up AI credits anytime)',
                    ],
                ],
                [
                    'slug' => 'plan-student-plus',
                    'target_role' => 'student',
                    'tier_key' => 'plus',
                    'name_ar' => 'باقة الطالب بلس (Plus)',
                    'name_en' => 'Student Plus',
                    'billing_cycle' => 'monthly',
                    'price_egp' => 75,
                    'term_price_egp' => 375,
                    'annual_price_egp' => 750,
                    'commission_percent' => null,
                    'monthly_ai_credits' => 150,
                    'badge_ar' => '150 كريدت AI شهرياً',
                    'badge_en' => '150 AI Credits / mo',
                    'is_popular' => true,
                    'display_order' => 2,
                    'features_ar' => [
                        '150 كريدت ذكاء اصطناعي شهرياً (1 كريدت = دقيقة صوت / 0.13 كريدت لكل 100 كلمة)',
                        'تحويل المحاضرات الذكي بالـ AI (تفريغ صوت وفيديو وPDF إلى ملخصات وخرائط مفاهيم)',
                        'توليد كويزات البابل شيت الفورية من أي محاضرة أو درس مع شرح الإجابات',
                        'مركز تقوية نقاط الضعف بالـ AI وخطة المراجعة الذكية',
                        'إمكانية شراء كريدت إضافي في أي وقت (150 كريدت بـ 69 ج.م أو 600 كريدت بـ 249 ج.م)',
                    ],
                    'features_en' => [
                        '150 AI credits/month (1 credit = 1 audio min / 0.13 credit per 100 words)',
                        'AI Smart Lecture Converter (Audio, Video & PDF to summaries & concept maps)',
                        'Instant Bubble-Sheet quiz generator from lessons with explanations',
                        'AI Weak-Areas Diagnostics Hub & Smart Revision Planner',
                        'Buy extra credit packs anytime (150 for 69 EGP or 600 for 249 EGP)',
                    ],
                ],
                [
                    'slug' => 'plan-student-pro',
                    'target_role' => 'student',
                    'tier_key' => 'pro',
                    'name_ar' => 'باقة الطالب برو (Pro)',
                    'name_en' => 'Student Pro',
                    'billing_cycle' => 'monthly',
                    'price_egp' => 149,
                    'term_price_egp' => 745,
                    'annual_price_egp' => 1490,
                    'commission_percent' => null,
                    'monthly_ai_credits' => 300,
                    'badge_ar' => '300 كريدت AI شهرياً • الأقوى',
                    'badge_en' => '300 AI Credits / mo • Best Value',
                    'is_popular' => false,
                    'display_order' => 3,
                    'features_ar' => [
                        '300 كريدت ذكاء اصطناعي شهرياً (ضعف رصيد بلس — حتى 5 ساعات صوت كاملة شهرياً)',
                        'كافة أدوات الذكاء الاصطناعي: تحويل المحاضرات، الملخصات، الكويزات وخرائط المفاهيم',
                        'مركز تقوية نقاط الضعف بالـ AI وبنك الأخطاء التفاعلي وخطة المراجعة الشخصية',
                        'كل مزايا الباقة المجانية (الدوريات والأوسمة والشهادات المعتمدة) بلا حدود',
                        'أولوية في معالجة الـ AI والدعم الفني السريع + شحن كريدت إضافي في أي وقت',
                    ],
                    'features_en' => [
                        '300 AI credits/month (2x Plus allowance — up to 5 hours of audio processing)',
                        'Full AI Study Suite: Smart Lectures, summaries, quizzes & concept maps',
                        'AI Weak-Areas Hub, interactive mistake bank & personalized revision planner',
                        'Everything in Student Free (Leagues, Badges & QR Certificates) unlimited',
                        'Priority AI processing, fast support & extra credit top-ups anytime',
                    ],
                ],
                // ── Teachers ──
                [
                    'slug' => 'plan-teacher-free',
                    'target_role' => 'teacher',
                    'tier_key' => 'free',
                    'name_ar' => 'الباقة المجانية للمعلم',
                    'name_en' => 'Teacher Free',
                    'billing_cycle' => 'monthly',
                    'price_egp' => 0,
                    'term_price_egp' => 0,
                    'annual_price_egp' => 0,
                    'commission_percent' => 15,
                    'monthly_ai_credits' => 0,
                    'badge_ar' => 'مجانية 100% • 0 كريدت AI',
                    'badge_en' => '100% Free • 0 AI Credits',
                    'is_popular' => false,
                    'display_order' => 1,
                    'features_ar' => [
                        'إنشاء كورس دراسي واحد (حتى 3 حصص بدون AI)',
                        'إنشاء مجموعة دراسية واحدة بحد أقصى 50 طالب',
                        'إدارة قائمة طلاب المجموعة وتسجيل الحضور بالباركود',
                        '0 كريدت ذكاء اصطناعي (الترقية أو شحن كريدت يفتح أدوات AI فوراً)',
                    ],
                    'features_en' => [
                        'Create 1 active course (up to 3 lessons without AI)',
                        'Create 1 study group with up to 50 students max',
                        'Student roster management and QR attendance tracking',
                        '0 AI credits (upgrade or top up credits to unlock AI tools)',
                    ],
                ],
                [
                    'slug' => 'plan-teacher-plus',
                    'target_role' => 'teacher',
                    'tier_key' => 'plus',
                    'name_ar' => 'باقة المعلم بلس (Plus)',
                    'name_en' => 'Teacher Plus',
                    'billing_cycle' => 'monthly',
                    'price_egp' => 199,
                    'term_price_egp' => 995,
                    'annual_price_egp' => 1990,
                    'commission_percent' => 10,
                    'monthly_ai_credits' => 150,
                    'badge_ar' => '150 كريدت AI شهرياً',
                    'badge_en' => '150 AI Credits / mo',
                    'is_popular' => true,
                    'display_order' => 2,
                    'features_ar' => [
                        '150 كريدت ذكاء اصطناعي شهرياً (التفريغ النصي، الملخصات، خرائط المفاهيم والفصول الذكية)',
                        'إنشاء حتى 12 مجموعة دراسية بعدد طلاب مفتوح وكورسات وحصص غير محدودة',
                        'الجدول الأسبوعي الكامل، الامتحانات الإلكترونية، الواجبات والتصحيح الكامل',
                        'دوري الكورس التنافسي، الشهادات المعتمدة بكود QR، والماليات والتحصيل المباشر',
                        'إمكانية شراء كريدت إضافي في أي وقت (150 كريدت بـ 69 ج.م أو 600 كريدت بـ 249 ج.م)',
                    ],
                    'features_en' => [
                        '150 AI credits/month (AI Transcript, Summaries, Concept Maps & Smart Chapters)',
                        'Up to 12 study groups with unlimited students, courses & lessons',
                        'Full Weekly Schedule, Online Exams, Question Bank & Homework grading',
                        'Course Leagues, QR-verified Certificates & Direct Financials',
                        'Buy extra credit packs anytime (150 for 69 EGP or 600 for 249 EGP)',
                    ],
                ],
                [
                    'slug' => 'plan-teacher-pro',
                    'target_role' => 'teacher',
                    'tier_key' => 'pro',
                    'name_ar' => 'باقة المعلم برو (Pro)',
                    'name_en' => 'Teacher Pro',
                    'billing_cycle' => 'monthly',
                    'price_egp' => 299,
                    'term_price_egp' => 1495,
                    'annual_price_egp' => 2990,
                    'commission_percent' => 5,
                    'monthly_ai_credits' => 300,
                    'badge_ar' => '300 كريدت AI • مجموعات مفتوحة',
                    'badge_en' => '300 AI Credits • Unlimited Groups',
                    'is_popular' => false,
                    'display_order' => 3,
                    'features_ar' => [
                        '300 كريدت ذكاء اصطناعي شهرياً (ضعف رصيد بلس — مثالي لـ 6 إلى 10 حصص شهرياً)',
                        'كافة مزايا باقة المعلم بلس بدون أي قيود + مجموعات دراسية غير محدودة',
                        'التفريغ الصوتي المتزامن بالـ AI، خرائط المفاهيم التفاعلية، وفهرسة الفصول الذكية',
                        'أقل عمولة منصة (5%) مع حماية العلامة المائية وتنبيهات أولياء الأمور',
                        'إمكانية شحن كريدت إضافي في أي وقت (150 كريدت بـ 69 ج.م أو 600 كريدت بـ 249 ج.م)',
                    ],
                    'features_en' => [
                        '300 AI credits/month (2x Plus allowance — ideal for active teaching schedules)',
                        'Everything in Teacher Plus with unlimited study groups',
                        'AI Synchronized Transcripts, Interactive Concept Mind Maps & Smart Chapters',
                        'Lowest platform commission (5%), dynamic DRM watermark & parent alerts',
                        'Buy extra credit packs anytime (150 for 69 EGP or 600 for 249 EGP)',
                    ],
                ],
                // ── Centers (No AI — Storage Tracking Only) ──
                [
                    'slug' => 'plan-center-free',
                    'target_role' => 'center',
                    'tier_key' => 'free',
                    'name_ar' => 'باقة السنتر المجانية',
                    'name_en' => 'Center Free',
                    'billing_cycle' => 'monthly',
                    'price_egp' => 0,
                    'term_price_egp' => 0,
                    'annual_price_egp' => 0,
                    'commission_percent' => null,
                    'monthly_ai_credits' => 0,
                    'badge_ar' => '100 مستخدم • 3 مدرسين • بدون AI',
                    'badge_en' => '100 Users • 3 Teachers • No AI',
                    'is_popular' => false,
                    'display_order' => 1,
                    'features_ar' => [
                        'سعة استيعاب حتى 100 مستخدم نشط (طلاب ومعلمون)',
                        'إدارة حتى 3 مدرسين ومجموعاتهم الدراسية',
                        'تسجيل الحضور اليدوي الأساسي وإدارة سجل الطلاب',
                        'لوحة تحكم أساسية لمتابعة المجموعات والامتحانات',
                        'باقة إدارية بالكامل بدون أدوات ذكاء اصطناعي (AI)',
                    ],
                    'features_en' => [
                        'Up to 100 active users (students & teachers)',
                        'Manage up to 3 teachers and their study cohorts',
                        'Basic manual student attendance and roster tracking',
                        'Essential center overview dashboard',
                        'Management-focused plan — No AI tools included',
                    ],
                ],
                [
                    'slug' => 'plan-center-plus',
                    'target_role' => 'center',
                    'tier_key' => 'plus',
                    'name_ar' => 'باقة السنتر بلس (Plus)',
                    'name_en' => 'Center Plus',
                    'billing_cycle' => 'monthly',
                    'price_egp' => 200,
                    'term_price_egp' => 1000,
                    'annual_price_egp' => 2000,
                    'commission_percent' => null,
                    'monthly_ai_credits' => 0,
                    'badge_ar' => '500 مستخدم • 12 مدرس • بدون AI',
                    'badge_en' => '500 Users • 12 Teachers • No AI',
                    'is_popular' => false,
                    'display_order' => 2,
                    'features_ar' => [
                        'سعة حتى 500 مستخدم نشط مسجل بالسنتر',
                        'إدارة حتى 12 معلماً، 5 فروع، 8 قاعات، 15 موظفاً و 20 مجموعة',
                        'بوابة ولي الأمر لمتابعة الحضور والدرجات والمدفوعات',
                        'ماسح الباركود و QR الفوري والجدول الأسبوعي الشامل بدون تعارض',
                        'نظام الماليات وتسويات نسب المعلمين (بدون AI • متابعة تخزين الحصص)',
                    ],
                    'features_en' => [
                        'Up to 500 active center users capacity',
                        'Up to 12 teachers, 5 branches, 8 rooms, 15 staff & 20 cohorts',
                        'Parent Portal access for attendance, grades & payment tracking',
                        'Instant QR/Barcode scanner & conflict-free weekly master schedule',
                        'Financials ERP & settlements (No AI • session storage tracking)',
                    ],
                ],
                [
                    'slug' => 'plan-center-pro',
                    'target_role' => 'center',
                    'tier_key' => 'pro',
                    'name_ar' => 'باقة السنتر برو (Pro)',
                    'name_en' => 'Center Pro',
                    'billing_cycle' => 'monthly',
                    'price_egp' => 400,
                    'term_price_egp' => 2000,
                    'annual_price_egp' => 4000,
                    'commission_percent' => null,
                    'monthly_ai_credits' => 0,
                    'badge_ar' => 'مفتوح بالكامل • White-label وواتساب',
                    'badge_en' => 'Unlimited • White-Label & WhatsApp',
                    'is_popular' => true,
                    'display_order' => 3,
                    'features_ar' => [
                        'عدد غير محدود من المستخدمين، الطلاب، المعلمين، الفروع والقاعات',
                        'الهوية المخصصة بالكامل (White-label) وإشعارات واتساب لأولياء الأمور',
                        'بوابة ولي الأمر الكاملة، سجل الرقابة والأمان (Audit Log) والتقرير التنفيذي',
                        'ماسح الباركود، الجدول الشامل، الماليات والنسخ الاحتياطي السحابي',
                        'باقة إدارية متكاملة بدون AI (متابعة تخزين الحصص فقط)',
                    ],
                    'features_en' => [
                        'Unlimited users, students, teachers, branches & classrooms',
                        'Full White-Label branding & automated WhatsApp parent alerts',
                        'Parent Portal, Security Audit Logs & Executive Reports',
                        'QR scanner, master schedule, financials ERP & cloud backups',
                        'Complete management suite — No AI (session storage tracking)',
                    ],
                ],
            ];

            foreach ($canonicalPlans as $def) {
                $existing = DB::table('platform_subscription_plans')
                    ->where('target_role', $def['target_role'])
                    ->where('tier_key', $def['tier_key'])
                    ->first();

                $payload = [
                    'slug' => $def['slug'],
                    'target_role' => $def['target_role'],
                    'tier_key' => $def['tier_key'],
                    'name_ar' => $def['name_ar'],
                    'name_en' => $def['name_en'],
                    'billing_cycle' => $def['billing_cycle'],
                    'price_egp' => $def['price_egp'],
                    'original_price_egp' => null,
                    'term_price_egp' => $def['term_price_egp'],
                    'original_term_price_egp' => null,
                    'annual_price_egp' => $def['annual_price_egp'],
                    'original_annual_price_egp' => null,
                    'discount_percent' => null,
                    'commission_percent' => $def['commission_percent'],
                    'monthly_ai_credits' => $def['monthly_ai_credits'],
                    'badge_ar' => $def['badge_ar'],
                    'badge_en' => $def['badge_en'],
                    'is_popular' => $def['is_popular'],
                    'is_active' => true,
                    'free_promo_enabled' => false,
                    'free_promo_until' => null,
                    'free_promo_label_ar' => null,
                    'free_promo_label_en' => null,
                    'features_ar' => json_encode($def['features_ar'], JSON_UNESCAPED_UNICODE),
                    'features_en' => json_encode($def['features_en'], JSON_UNESCAPED_UNICODE),
                    'display_order' => $def['display_order'],
                    'deleted_at' => null,
                    'updated_at' => $now,
                ];

                if ($existing) {
                    DB::table('platform_subscription_plans')
                        ->where('id', $existing->id)
                        ->update($payload);
                } else {
                    DB::table('platform_subscription_plans')->insert(array_merge($payload, [
                        'uuid' => (string) Str::uuid(),
                        'created_at' => $now,
                    ]));
                }
            }
        }

        // 7. Sync default AI cost per credit (0.31 EGP) in platform_settings if still at legacy 0.42
        if (Schema::hasTable('platform_settings')) {
            DB::table('platform_settings')
                ->where('key', 'ai_cost_per_minute_egp')
                ->whereIn('value', ['0.42', '0.4200'])
                ->update([
                    'value' => '0.31',
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_credit_purchases');
        Schema::dropIfExists('ai_credit_transactions');
        Schema::dropIfExists('user_ai_credit_wallets');

        if (Schema::hasTable('ai_processing_jobs')) {
            Schema::table('ai_processing_jobs', function (Blueprint $table): void {
                $cols = array_values(array_filter(
                    ['credits_charged', 'word_count'],
                    fn (string $c) => Schema::hasColumn('ai_processing_jobs', $c)
                ));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('platform_subscription_plans') && Schema::hasColumn('platform_subscription_plans', 'monthly_ai_credits')) {
            Schema::table('platform_subscription_plans', function (Blueprint $table): void {
                $table->dropColumn('monthly_ai_credits');
            });
        }
    }
};
