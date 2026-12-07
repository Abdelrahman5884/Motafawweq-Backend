<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('platform_subscription_plans')) {
            // Remove retired Student Plus plan from live Super Admin & public catalog
            DB::table('platform_subscription_plans')
                ->where('target_role', 'student')
                ->where(function ($q): void {
                    $q->where('tier_key', 'plus')
                        ->orWhere('slug', 'plan-student-plus');
                })
                ->delete();

            // Upgrade Student Free plan row with all merged Plus features
            DB::table('platform_subscription_plans')
                ->where('target_role', 'student')
                ->where(function ($q): void {
                    $q->where('tier_key', 'free')
                        ->orWhere('slug', 'plan-student-free');
                })
                ->update([
                    'badge_ar' => 'مجانية 100% • شاملة الدوريات والشهادات',
                    'badge_en' => '100% Free • Leagues & Certificates',
                    'features_ar' => json_encode([
                        'الوصول للحصص المنشورة في مجموعاتك، الجدول الأسبوعي، الحضور وحل الواجبات والاختبارات',
                        'المنافسة الكاملة في دوري المعلمين ودوري أبطال الجمهورية ونظام النقاط والترتيب',
                        'لوحة إنجازاتي الكاملة: التحديات الأسبوعية، شارات التميز، وخريطة الالتزام اليومي',
                        'شهادات إتمام وتفوق رسمية موثّقة برقم تسلسلي وكود QR',
                        'اختبارات تدريبية وبنوك أسئلة غير محدودة مع تحليلات الأداء وتقارير ولي الأمر',
                    ], JSON_UNESCAPED_UNICODE),
                    'features_en' => json_encode([
                        'Full access to published lessons, weekly schedule, attendance, homework & exams',
                        'Full access to Teacher Course Leagues, Republic League & official rankings',
                        'Achievements hub: weekly challenges, badges & 52-week activity heatmap',
                        'Official verified certificates with serial ID and QR verification',
                        'Unlimited practice exams, performance analytics & weekly parent reports',
                    ], JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);

            // Update Student Pro display_order and feature copy
            DB::table('platform_subscription_plans')
                ->where('target_role', 'student')
                ->where(function ($q): void {
                    $q->where('tier_key', 'pro')
                        ->orWhere('slug', 'plan-student-pro');
                })
                ->update([
                    'display_order' => 2,
                    'features_ar' => json_encode([
                        'كل مزايا باقة الطالب المجانية (الدوريات والأوسمة والشهادات والكويزات) بلا حدود',
                        'تحويل المحاضرات الذكي بالـ AI (تفريغ صوت وفيديو وPDF إلى ملخصات)',
                        'توليد كويزات البابل شيت الفورية من أي محاضرة مع شرح كل إجابة',
                        'مركز تقوية نقاط الضعف الذكي وخرائط المفاهيم وخطة المراجعة الشخصية',
                        'أولوية كاملة في معسكرات المراجعة النهائية ودعم فني سريع',
                    ], JSON_UNESCAPED_UNICODE),
                    'features_en' => json_encode([
                        'Everything in Student Free (Leagues, Badges, Certificates & Quizzes) unlimited',
                        'AI Smart Lecture Converter (Audio, Video & PDF to smart summaries)',
                        'Instant Bubble-Sheet quiz generator with step-by-step explanations',
                        'AI Weak-Areas Hub, concept maps & personalized revision planner',
                        'Priority access to final revision bootcamps & fast support',
                    ], JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);
        }

        // Transition any legacy active/pending Student Plus subscriptions cleanly (all Plus features are now free)
        if (Schema::hasTable('student_subscriptions')) {
            DB::table('student_subscriptions')
                ->where('plan_tier', 'plus')
                ->whereIn('status', ['active', 'pending_review'])
                ->update([
                    'status' => 'superseded',
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Non-destructive rollback; admin reset-defaults can restore canonical plans
    }
};
