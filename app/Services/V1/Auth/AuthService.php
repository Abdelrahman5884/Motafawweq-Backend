<?php

namespace App\Services\V1\Auth;

use App\Enums\AdminNotificationType;
use App\Enums\CenterNotificationType;
use App\Enums\LoginStatus;
use App\Enums\ParentNotificationType;
use App\Enums\StageType;
use App\Enums\StudentNotificationType;
use App\Enums\TeacherNotificationType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationCodeType;
use App\Exceptions\AuthSecurityException;
use App\Models\CenterBranch;
use App\Models\CenterProfile;
use App\Models\PersonalAccessToken;
use App\Models\StoredFile;
use App\Models\StudentProfile;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Notifications\Auth\NewDeviceLoginNotification;
use App\Notifications\Auth\PasswordChangedNotification;
use App\Notifications\Auth\VerifyEmailOtpNotification;
use App\Repositories\Contracts\LoginHistoryRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\BaseService;
use App\Services\V1\Admin\AdminNotificationService;
use App\Services\V1\Admin\PlatformSettingsService;
use App\Services\V1\Center\CenterNotificationService;
use App\Services\V1\Parent\ParentNotificationService;
use App\Services\V1\Student\StudentNotificationService;
use App\Services\V1\Teacher\TeacherNotificationService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthService extends BaseService
{
    /** Lazily computed bcrypt hash used to equalise timing when a user does not exist. */
    private static ?string $dummyHash = null;

    public function __construct(
        protected UserRepositoryInterface $userRepository,
        protected LoginHistoryRepositoryInterface $loginHistory,
        protected TokenService $tokenService,
        protected OtpService $otpService
    ) {}

    /**
     * Register a new user, send an email-verification OTP and open a session.
     *
     * @return array{user: User, tokens: array}
     */
    public function register(array $data, ?string $ip, ?string $userAgent): array
    {
        $role = UserRole::from($data['role'] ?? UserRole::STUDENT->value);

        // Defence in depth: request validation already restricts roles, re-check here
        if (! in_array($role->value, config('auth_security.self_registration_roles'), true)) {
            throw ValidationException::withMessages(['role' => [__('messages.role_not_allowed')]]);
        }

        // Respect platform admin policy for teacher self-registration
        if ($role === UserRole::TEACHER && ! app(PlatformSettingsService::class)->allowTeacherRegistration()) {
            throw ValidationException::withMessages([
                'role' => [__('messages.admin.teacher_registration_disabled')],
            ]);
        }

        $status = in_array($role->value, config('auth_security.roles_requiring_approval'), true)
            ? UserStatus::PENDING
            : UserStatus::ACTIVE;

        $linkedStudent = null;
        if ($role === UserRole::PARENT) {
            $linkedStudent = $this->userRepository->findStudentByCode((string) ($data['student_code'] ?? ''));

            if (! $linkedStudent) {
                throw ValidationException::withMessages([
                    'student_code' => [__('messages.invalid_student_code')],
                ]);
            }
        }

        [$user, $tokens] = $this->transaction(function () use ($data, $role, $status, $linkedStudent, $ip, $userAgent) {
            $studentCode = $role === UserRole::STUDENT
                ? $this->userRepository->generateUniqueStudentCode()
                : null;

            $rawEmail = isset($data['email']) ? strtolower(trim((string) $data['email'])) : '';
            $resolvedEmail = $rawEmail !== '' ? $rawEmail : null;
            $requiresEmailVerification = config('auth_security.require_email_verification', false) && $resolvedEmail !== null;

            /** @var User $user */
            $user = $this->userRepository->forceCreate([
                'name' => $data['name'],
                'email' => $resolvedEmail,
                'password' => $data['password'], // hashed by the model cast
                'phone' => $data['phone'] ?? null,
                'role' => $role->value,
                'student_code' => $studentCode,
                'status' => $status->value,
                'email_verified_at' => $requiresEmailVerification ? null : now(),
                'password_changed_at' => now(),
            ]);

            if ($linkedStudent) {
                $user->children()->syncWithoutDetaching([$linkedStudent->id]);
            }

            if ($role === UserRole::STUDENT) {
                $gradeMap = [
                    '1st Primary' => 'الصف الأول الابتدائي',
                    '2nd Primary' => 'الصف الثاني الابتدائي',
                    '3rd Primary' => 'الصف الثالث الابتدائي',
                    '4th Primary' => 'الصف الرابع الابتدائي',
                    '5th Primary' => 'الصف الخامس الابتدائي',
                    '6th Primary' => 'الصف السادس الابتدائي',
                    '1st Preparatory' => 'الصف الأول الإعدادي',
                    '2nd Preparatory' => 'الصف الثاني الإعدادي',
                    '3rd Preparatory' => 'الصف الثالث الإعدادي',
                    '3rd Preparatory (Certificate)' => 'الصف الثالث الإعدادي',
                    '1st Secondary' => 'الصف الأول الثانوي',
                    '2nd Secondary' => 'الصف الثاني الثانوي',
                    '3rd Secondary' => 'الصف الثالث الثانوي',
                    '3rd Secondary (Thanawya Amma)' => 'الصف الثالث الثانوي',
                ];
                $rawGrade = trim(strip_tags((string) ($data['grade'] ?? '')));
                $gradeAr = $rawGrade !== '' ? ($gradeMap[$rawGrade] ?? $rawGrade) : 'الصف الثالث الثانوي';
                $stage = str_contains($gradeAr, 'الثالث الثانوي')
                    ? StageType::THANAWYA->value
                    : (str_contains($gradeAr, 'الثانوي')
                        ? StageType::SECONDARY->value
                        : (str_contains($gradeAr, 'الإعدادي')
                            ? StageType::PREP->value
                            : (str_contains($gradeAr, 'الابتدائي')
                                ? StageType::PRIMARY->value
                                : StageType::THANAWYA->value)));
                $rawTrack = trim(strip_tags((string) ($data['track'] ?? '')));
                $rawGov = trim(strip_tags((string) ($data['governorate'] ?? '')));
                $rawParentPhone = trim(strip_tags((string) ($data['parent_phone'] ?? '')));

                StudentProfile::firstOrCreate(
                    ['student_id' => $user->id],
                    [
                        'stage' => $stage,
                        'grade_ar' => $gradeAr,
                        'track_ar' => $rawTrack !== '' ? $rawTrack : 'علمي علوم',
                        'governorate' => $rawGov !== '' ? $rawGov : null,
                        'parent_phone' => $rawParentPhone !== '' ? $rawParentPhone : null,
                        'daily_study_goal_minutes' => 120,
                        'weekly_exams_goal' => 3,
                        'target_score_percent' => 90,
                        'show_on_leaderboard' => true,
                        'display_name_mode' => 'full',
                        'preferences' => ['playbackSpeed' => '1.0x'],
                    ]
                );
            }

            if ($role === UserRole::TEACHER) {
                $subjectMap = [
                    'Biology' => ['الأحياء', 'Biology'],
                    'Physics' => ['الفيزياء', 'Physics'],
                    'Chemistry' => ['الكيمياء', 'Chemistry'],
                    'Mathematics' => ['الرياضيات', 'Mathematics'],
                    'Arabic' => ['اللغة العربية', 'Arabic Language'],
                    'English' => ['اللغة الإنجليزية', 'English'],
                ];
                $rawSubject = trim(strip_tags((string) ($data['subject'] ?? '')));
                [$subjectAr, $subjectEn] = $rawSubject !== ''
                    ? ($subjectMap[$rawSubject] ?? [$rawSubject, $rawSubject])
                    : [null, null];
                $rawCenter = trim(strip_tags((string) ($data['center_name'] ?? '')));

                TeacherProfile::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'name_ar' => $user->name,
                        'name_en' => $user->name,
                        'subject_ar' => $subjectAr,
                        'subject_en' => $subjectEn,
                        'title_ar' => $rawCenter !== '' ? $rawCenter : null,
                        'whatsapp_phone' => $user->phone,
                    ]
                );
            }

            if ($role === UserRole::CENTER) {
                $rawCenterName = trim(strip_tags((string) ($data['center_name'] ?? '')));
                $rawGovernorate = trim(strip_tags((string) ($data['governorate'] ?? '')));
                $resolvedCenterNameAr = $rawCenterName !== '' ? $rawCenterName : 'السنتر التعليمي';
                $resolvedCenterNameEn = $rawCenterName !== '' ? $rawCenterName : 'Educational Center';

                CenterProfile::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'name_ar' => $resolvedCenterNameAr,
                        'name_en' => $resolvedCenterNameEn,
                        'phone' => $user->phone,
                        'address_ar' => $rawGovernorate !== '' ? $rawGovernorate : null,
                    ]
                );

                CenterBranch::firstOrCreate(
                    ['center_id' => $user->id, 'is_main' => true],
                    [
                        'name_ar' => 'الفرع الرئيسي',
                        'name_en' => 'Main Branch',
                        'address_ar' => $rawGovernorate !== '' ? $rawGovernorate : null,
                        'phone' => $user->phone,
                        'manager_name_ar' => $user->name,
                        'is_main' => true,
                        'is_active' => true,
                    ]
                );
            }

            $tokens = $this->tokenService->issuePair($user, $ip, $userAgent);
            $this->loginHistory->record($user, $user->email ?: $user->phone, LoginStatus::SUCCESS, $ip, $userAgent);

            return [$user, $tokens];
        });

        // Outside the transaction: only dispatch email OTP if email verification is enabled and user provided an email
        if (config('auth_security.require_email_verification', false) && filled($user->email)) {
            $code = $this->otpService->generate($user, VerificationCodeType::EMAIL_VERIFICATION, $ip);
            $this->safeNotify($user, new VerifyEmailOtpNotification($code, (int) config('auth_security.otp.ttl_minutes')));
        }

        $this->logSecurityEvent('USER_REGISTERED', [
            'user_id' => $user->id,
            'role' => $role->value,
            'status' => $status->value,
        ]);

        // A6: Notify Super Admins whenever a new Teacher or Educational Center registers on the platform
        if (in_array($role, [UserRole::TEACHER, UserRole::CENTER], true)) {
            $roleLabelAr = $role === UserRole::CENTER ? 'سنتر تعليمي جديد' : 'معلم جديد';
            $roleLabelEn = $role === UserRole::CENTER ? 'New Educational Center' : 'New Teacher';
            $contactInfo = $user->email ?: ($user->phone ?: '—');
            app(AdminNotificationService::class)->notifyAllAdmins(AdminNotificationType::NEW_USER_REGISTERED, [
                'title_ar' => "تسجيل {$roleLabelAr}: {$user->name}",
                'title_en' => "{$roleLabelEn} Registered: {$user->name}",
                'body_ar' => "انضم {$roleLabelAr} «{$user->name}» ({$contactInfo}) إلى المنصة — يمكنك مراجعة الحساب والتوثيق من إدارة المستخدمين.",
                'body_en' => "{$roleLabelEn} \"{$user->name}\" ({$contactInfo}) joined the platform — review account & KYC from Users Management.",
                'action_url' => '/admin/dashboard?tab=users',
                'actor_name' => $user->name,
                'metadata' => ['userId' => $user->id, 'role' => $role->value, 'status' => $status->value],
                'dedupe_key' => "a6:reg:{$user->id}",
            ]);
        }

        return ['user' => $user->fresh(), 'tokens' => $tokens];
    }

    /**
     * Authenticate credentials with lockout, timing-attack mitigation and audit trail.
     *
     * @return array{user: User, tokens: array}
     *
     * @throws AuthSecurityException
     */
    public function login(string $email, string $password, ?string $ip, ?string $userAgent): array
    {
        $identifier = str_contains($email, '@') ? strtolower(trim($email)) : trim($email);
        $user = $this->userRepository->findByIdentifier($identifier);

        // 1) Unknown identifier: burn the same CPU time as a real check, answer generically
        if (! $user) {
            Hash::check($password, self::dummyHash());
            $this->loginHistory->record(null, $identifier, LoginStatus::FAILED, $ip, $userAgent);
            $this->logSecurityEvent('FAILED_LOGIN_UNKNOWN_IDENTIFIER', ['identifier' => $identifier], 'warning');

            throw AuthSecurityException::invalidCredentials();
        }

        // 2) Temporarily locked account
        if ($user->isLocked()) {
            $this->loginHistory->record($user, $identifier, LoginStatus::LOCKED, $ip, $userAgent);
            throw AuthSecurityException::accountLocked((int) now()->diffInSeconds($user->locked_until));
        }

        // 3) Wrong password -> count it, lock on threshold
        if (! Hash::check($password, $user->password)) {
            $lockedNow = $this->userRepository->registerFailedAttempt(
                $user,
                (int) config('auth_security.lockout.max_attempts'),
                (int) config('auth_security.lockout.decay_minutes')
            );

            $this->loginHistory->record($user, $identifier, LoginStatus::FAILED, $ip, $userAgent);
            $this->logSecurityEvent($lockedNow ? 'ACCOUNT_LOCKED' : 'FAILED_LOGIN_ATTEMPT', [
                'user_id' => $user->id,
            ], 'warning');

            if ($lockedNow) {
                throw AuthSecurityException::accountLocked((int) config('auth_security.lockout.decay_minutes') * 60);
            }

            throw AuthSecurityException::invalidCredentials();
        }

        // 4) Correct password but account suspended (checked AFTER password to avoid enumeration)
        if ($user->status === UserStatus::SUSPENDED) {
            $this->loginHistory->record($user, $identifier, LoginStatus::BLOCKED, $ip, $userAgent);
            $this->logSecurityEvent('BLOCKED_LOGIN_SUSPENDED_ACCOUNT', ['user_id' => $user->id], 'warning');

            throw AuthSecurityException::accountSuspended();
        }

        // 5) Upgrade hash transparently if the hashing cost/algorithm changed
        if (Hash::needsRehash($user->password)) {
            $this->userRepository->forceUpdate($user, ['password' => $password]);
        }

        // 6) New-device alert (only if the user has logged in before)
        $hadPreviousLogins = $user->last_login_at !== null;
        $knownDevice = $this->loginHistory->isKnownDevice($user, $ip, $userAgent);

        if (! config('auth_security.require_email_verification', false) && $user->email_verified_at === null) {
            $this->userRepository->forceUpdate($user, ['email_verified_at' => now()]);
        }

        $this->userRepository->recordSuccessfulLogin($user, (string) $ip);
        $this->loginHistory->record($user, $identifier, LoginStatus::SUCCESS, $ip, $userAgent);
        $tokens = $this->tokenService->issuePair($user, $ip, $userAgent);

        if ($hadPreviousLogins && ! $knownDevice) {
            $this->safeNotify($user, new NewDeviceLoginNotification($ip, $userAgent));

            if ($user->isStudent()) {
                $safeIp = $ip ?: 'غير معروف';
                app(StudentNotificationService::class)->notify((int) $user->id, StudentNotificationType::SECURITY_ALERT, [
                    'title_ar' => 'تنبيه أمني: تسجيل دخول من جهاز جديد',
                    'title_en' => 'Security Alert: New Device Sign-In',
                    'body_ar' => "تم تسجيل الدخول إلى حسابك من جهاز أو متصفح جديد (IP: {$safeIp}). إذا لم تكن أنت، غيّر كلمة المرور فوراً.",
                    'body_en' => "A new device signed in to your account (IP: {$safeIp}). If this wasn't you, change your password immediately.",
                    'action_url' => '/student/settings?tab=security',
                    'priority' => 'urgent',
                    'metadata' => ['event' => 'new_device_login', 'ip' => $safeIp],
                ]);
            } elseif ($user->isTeacher()) {
                $safeIp = $ip ?: 'غير معروف';
                app(TeacherNotificationService::class)->notify((int) $user->id, TeacherNotificationType::SECURITY_ALERT, [
                    'title_ar' => 'تنبيه أمني: تسجيل دخول من جهاز جديد',
                    'title_en' => 'Security Alert: New Device Sign-In',
                    'body_ar' => "تم تسجيل الدخول إلى حساب المعلم من جهاز أو متصفح جديد (IP: {$safeIp}). إذا لم تكن أنت، غيّر كلمة المرور فوراً.",
                    'body_en' => "A new device signed in to your teacher account (IP: {$safeIp}). If this wasn't you, change your password immediately.",
                    'action_url' => '/teacher/settings?tab=security',
                    'priority' => 'urgent',
                    'metadata' => ['event' => 'new_device_login', 'ip' => $safeIp],
                ]);
            } elseif ($user->isCenter()) {
                $safeIp = $ip ?: 'غير معروف';
                app(CenterNotificationService::class)->notify((int) $user->id, CenterNotificationType::SECURITY_ALERT, [
                    'title_ar' => 'تنبيه أمني: تسجيل دخول من جهاز جديد',
                    'title_en' => 'Security Alert: New Device Sign-In',
                    'body_ar' => "تم تسجيل الدخول إلى حساب السنتر من جهاز أو متصفح جديد (IP: {$safeIp}). إذا لم تكن أنت، غيّر كلمة المرور فوراً.",
                    'body_en' => "A new device signed in to your center account (IP: {$safeIp}). If this wasn't you, change your password immediately.",
                    'action_url' => '/center/settings?tab=security',
                    'priority' => 'urgent',
                    'metadata' => ['event' => 'new_device_login', 'ip' => $safeIp],
                ]);
            } elseif ($user->isAdmin()) {
                $safeIp = $ip ?: 'غير معروف';
                app(AdminNotificationService::class)->notify((int) $user->id, AdminNotificationType::ADMIN_SECURITY_ALERT, [
                    'title_ar' => 'تنبيه أمني حرج: دخول مشرف من جهاز جديد',
                    'title_en' => 'Critical Security Alert: Admin New Device Sign-In',
                    'body_ar' => "تم تسجيل الدخول إلى حساب السوبر أدمن من جهاز أو متصفح جديد (IP: {$safeIp}). إذا لم تكن أنت، قم بتغيير كلمة المرور فوراً ومراجعة الجلسات.",
                    'body_en' => "A new device signed in to your Super Admin account (IP: {$safeIp}). Change your password immediately if unrecognized.",
                    'action_url' => '/admin/dashboard?tab=system',
                    'priority' => 'urgent',
                    'metadata' => ['event' => 'new_device_login', 'ip' => $safeIp],
                ]);
            } elseif ($user->isParent()) {
                $safeIp = $ip ?: 'غير معروف';
                app(ParentNotificationService::class)->notify((int) $user->id, ParentNotificationType::SECURITY_ALERT, [
                    'title_ar' => 'تنبيه أمني: تسجيل دخول من جهاز جديد',
                    'title_en' => 'Security Alert: New Device Sign-In',
                    'body_ar' => "تم تسجيل الدخول إلى حساب ولي الأمر من جهاز أو متصفح جديد (IP: {$safeIp}). إذا لم تكن أنت، غيّر كلمة المرور فوراً.",
                    'body_en' => "A new device signed in to your parent account (IP: {$safeIp}). Change your password immediately if unrecognized.",
                    'action_url' => '/parent/dashboard?tab=settings',
                    'priority' => 'urgent',
                    'metadata' => ['event' => 'new_device_login', 'ip' => $safeIp],
                ]);
            }
        }

        $this->logSecurityEvent('SUCCESSFUL_LOGIN', ['user_id' => $user->id, 'new_device' => ! $knownDevice]);

        return ['user' => $user->fresh(), 'tokens' => $tokens];
    }

    /**
     * Exchange a valid refresh token for a new token pair (rotation).
     */
    public function refresh(User $user, PersonalAccessToken $refreshToken, ?string $ip, ?string $userAgent): array
    {
        if ($user->status === UserStatus::SUSPENDED) {
            $this->tokenService->revokeAll($user);
            throw AuthSecurityException::accountSuspended();
        }

        $tokens = $this->tokenService->rotate($user, $refreshToken, $ip, $userAgent);
        $this->logSecurityEvent('TOKEN_REFRESHED', ['user_id' => $user->id, 'session_id' => $tokens['session_id']]);

        return $tokens;
    }

    /**
     * Logout the current device (destroys both access & refresh tokens of the session).
     */
    public function logout(User $user): void
    {
        /** @var PersonalAccessToken|null $current */
        $current = $user->currentAccessToken();

        if ($current?->session_id) {
            $this->tokenService->revokeSession($user, $current->session_id);
        } else {
            $current?->delete();
        }

        $this->logSecurityEvent('USER_LOGOUT', ['user_id' => $user->id]);
    }

    public function logoutAllDevices(User $user): void
    {
        $this->tokenService->revokeAll($user);
        $this->logSecurityEvent('USER_LOGOUT_ALL_DEVICES', ['user_id' => $user->id]);
    }

    /**
     * Change password (requires current password) and kill every other session.
     *
     * @throws ValidationException
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword, ?string $ip): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            $this->logSecurityEvent('FAILED_PASSWORD_CHANGE_ATTEMPT', ['user_id' => $user->id], 'warning');

            throw ValidationException::withMessages([
                'current_password' => [__('messages.current_password_wrong')],
            ]);
        }

        $this->userRepository->forceUpdate($user, [
            'password' => $newPassword,
            'password_changed_at' => now(),
        ]);

        /** @var PersonalAccessToken|null $current */
        $current = $user->currentAccessToken();
        $this->tokenService->revokeAllExcept($user, $current?->session_id);

        $this->safeNotify($user, new PasswordChangedNotification($ip));
        if ($user->isStudent()) {
            app(StudentNotificationService::class)->notify((int) $user->id, StudentNotificationType::SECURITY_ALERT, [
                'title_ar' => 'تنبيه أمني: تم تغيير كلمة المرور',
                'title_en' => 'Security Alert: Password Changed',
                'body_ar' => 'تم تحديث كلمة مرور حسابك بنجاح وتم تسجيل الخروج من جميع الأجهزة الأخرى لحماية حسابك.',
                'body_en' => 'Your password was updated and all other active sessions were signed out to protect your account.',
                'action_url' => '/student/settings?tab=security',
                'priority' => 'urgent',
                'metadata' => ['event' => 'password_changed', 'ip' => $ip],
            ]);
        } elseif ($user->isTeacher()) {
            app(TeacherNotificationService::class)->notify((int) $user->id, TeacherNotificationType::SECURITY_ALERT, [
                'title_ar' => 'تنبيه أمني: تم تغيير كلمة المرور',
                'title_en' => 'Security Alert: Password Changed',
                'body_ar' => 'تم تحديث كلمة مرور حسابك بنجاح وتم تسجيل الخروج من جميع الأجهزة الأخرى لحماية حسابك.',
                'body_en' => 'Your password was updated and all other active sessions were signed out to protect your account.',
                'action_url' => '/teacher/settings?tab=security',
                'priority' => 'urgent',
                'metadata' => ['event' => 'password_changed', 'ip' => $ip],
            ]);
        } elseif ($user->isCenter()) {
            app(CenterNotificationService::class)->notify((int) $user->id, CenterNotificationType::SECURITY_ALERT, [
                'title_ar' => 'تنبيه أمني: تم تغيير كلمة مرور السنتر',
                'title_en' => 'Security Alert: Center Password Changed',
                'body_ar' => 'تم تحديث كلمة مرور حساب السنتر بنجاح وتم تسجيل الخروج من جميع الأجهزة الأخرى لحماية حسابكم.',
                'body_en' => 'Your center password was updated and all other active sessions were signed out for protection.',
                'action_url' => '/center/settings?tab=security',
                'priority' => 'urgent',
                'metadata' => ['event' => 'password_changed', 'ip' => $ip],
            ]);
        } elseif ($user->isAdmin()) {
            app(AdminNotificationService::class)->notify((int) $user->id, AdminNotificationType::ADMIN_SECURITY_ALERT, [
                'title_ar' => 'تنبيه أمني: تم تغيير كلمة مرور السوبر أدمن',
                'title_en' => 'Security Alert: Super Admin Password Changed',
                'body_ar' => 'تم تحديث كلمة مرور حساب السوبر أدمن وإنهاء جميع الجلسات الأخرى لحماية لوحة الإدارة.',
                'body_en' => 'Your Super Admin password was updated and all other active sessions were terminated.',
                'action_url' => '/admin/dashboard?tab=system',
                'priority' => 'urgent',
                'metadata' => ['event' => 'password_changed', 'ip' => $ip],
            ]);
        } elseif ($user->isParent()) {
            app(ParentNotificationService::class)->notify((int) $user->id, ParentNotificationType::SECURITY_ALERT, [
                'title_ar' => 'تنبيه أمني: تم تغيير كلمة مرور ولي الأمر',
                'title_en' => 'Security Alert: Parent Password Changed',
                'body_ar' => 'تم تحديث كلمة مرور حساب ولي الأمر بنجاح وتسجيل الخروج من جميع الأجهزة الأخرى لحماية حسابك.',
                'body_en' => 'Your parent account password was updated and all other active sessions were signed out.',
                'action_url' => '/parent/dashboard?tab=settings',
                'priority' => 'urgent',
                'metadata' => ['event' => 'password_changed', 'ip' => $ip],
            ]);
        }
        $this->logSecurityEvent('PASSWORD_CHANGED_SUCCESSFULLY', ['user_id' => $user->id]);
    }

    /**
     * Update allowed profile fields only.
     */
    public function updateProfile(User $user, array $data): User
    {
        $allowed = array_intersect_key($data, array_flip(['name', 'email', 'phone', 'avatar']));

        if (array_key_exists('email', $allowed)) {
            $cleanEmail = is_string($allowed['email']) ? strtolower(trim($allowed['email'])) : '';
            $allowed['email'] = $cleanEmail !== '' ? $cleanEmail : null;
        }

        // SECURITY (M-1): Prevent users from assigning another user's local /storage/avatars/ path
        if (isset($allowed['avatar']) && is_string($allowed['avatar'])) {
            $newAvatar = trim($allowed['avatar']);
            if ($newAvatar !== '' && stripos($newAvatar, '/storage/avatars/') !== false && $newAvatar !== $user->avatar) {
                throw ValidationException::withMessages([
                    'avatar' => ['لا يمكن تعيين مسار صورة محلي يخص مستخدماً آخر.'],
                ]);
            }
        }

        return $this->userRepository->update($user->id, $allowed);
    }

    /**
     * Permanently delete the authenticated user's account after verifying their current password.
     * Cleans up stored avatar files, revokes all active tokens, logs an audit trail, and deletes the user.
     *
     * @throws ValidationException
     */
    public function deleteAccount(User $user, string $password): void
    {
        if (! Hash::check($password, $user->password)) {
            $this->logSecurityEvent('FAILED_ACCOUNT_DELETE_ATTEMPT', ['user_id' => $user->id], 'warning');

            throw ValidationException::withMessages([
                'password' => [__('messages.current_password_wrong')],
            ]);
        }

        $this->transaction(function () use ($user) {
            if ($user->avatar && preg_match('#/storage/(avatars/(?:students|teachers|centers)/[a-zA-Z0-9\-]+\.(jpg|png|webp))$#', $user->avatar, $matches)) {
                Storage::disk('public')->delete($matches[1]);
            }

            $storedFiles = StoredFile::where('user_id', $user->id)
                ->where('entity_type', 'user_avatar')
                ->get();

            foreach ($storedFiles as $file) {
                try {
                    if ($file->storage_disk && $file->storage_path) {
                        Storage::disk($file->storage_disk)->delete($file->storage_path);
                    }
                } catch (Throwable) {
                    // Never block account deletion on external storage cleanup errors
                }
            }

            $this->logSecurityEvent('USER_ACCOUNT_DELETED', [
                'deleted_user_id' => $user->id,
                'role' => $user->role?->value,
            ], 'warning');

            $user->tokens()->delete();
            $user->delete();
        });
    }

    private static function dummyHash(): string
    {
        return self::$dummyHash ??= Hash::make('motafawweq-timing-equaliser');
    }
}
