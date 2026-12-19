<?php

namespace Tests\Feature\Storage;

use App\Enums\TokenType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Homework;
use App\Models\Lesson;
use App\Models\StoredFile;
use App\Models\User;
use App\Services\StorageService;
use App\Services\V1\Storage\HomeworkAttachmentStorage;
use App\Services\V1\SubscriptionReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CloudflareR2MigrationTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(UserRole $role, string $email): array
    {
        $user = User::factory()->create([
            'name' => 'مستخدم R2',
            'email' => $email,
            'phone' => '010'.random_int(10000000, 99999999),
            'role' => $role,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);

        $token = $user->createToken('test-device', [TokenType::ACCESS->value])->plainTextToken;

        return [$user, $token];
    }

    public function test_presigned_storage_homework_studio_avatar_and_receipt_flows_all_use_r2(): void
    {
        $fakeR2 = Storage::fake('r2');
        $fakeR2->buildTemporaryUrlsUsing(
            fn (string $path, $expiration) => "https://cdn.motafawweq.r2.dev/{$path}?expires={$expiration->getTimestamp()}"
        );
        config(['filesystems.disks.r2.url' => 'https://cdn.motafawweq.r2.dev']);

        [$teacher, $teacherToken] = $this->createUser(UserRole::TEACHER, 'r2.teacher@motafawweq.com');
        [$student, $studentToken] = $this->createUser(UserRole::STUDENT, 'r2.student@motafawweq.com');

        // 1. Presigned direct upload + confirm writes to 'r2'
        $lesson = Lesson::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'حصة اختبار R2',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'media_mode' => 'audio',
        ]);

        $presign = $this->withToken($teacherToken)
            ->postJson('/api/v1/storage/presign-upload', [
                'entity_type' => 'lesson_media',
                'entity_id' => $lesson->uuid,
                'filename' => 'lecture.mp3',
                'mime_type' => 'audio/mpeg',
                'file_size' => 140,
            ])->assertOk();

        $fileId = $presign->json('data.file_id');
        $storedPath = $presign->json('data.storage_path');

        $this->assertDatabaseHas('stored_files', [
            'uuid' => $fileId,
            'storage_disk' => 'r2',
            'storage_provider' => 'r2',
        ]);

        Storage::disk('r2')->put($storedPath, "ID3\x03\x00\x00\x00\x00\x00\x00\xFF\xFB\x90\x00".str_repeat("\x00", 126));

        $this->withToken($teacherToken)
            ->postJson('/api/v1/storage/confirm-upload', ['file_id' => $fileId])
            ->assertOk();

        $lesson->refresh();
        $this->assertSame('r2', $lesson->media_disk);
        $this->assertSame($storedPath, $lesson->media_path);

        // 2. Homework attachment helper uploads to 'r2'
        $pdfBytes = "%PDF-1.4\n1 0 obj <<>> endobj\ntrailer <<>>\n%%EOF\n";
        $pdfFile = UploadedFile::fake()->createWithContent('sheet.pdf', $pdfBytes);
        $hwResult = app(HomeworkAttachmentStorage::class)->storeFile(
            user: $teacher,
            file: $pdfFile,
            subPath: "homeworks/{$teacher->id}/teacher_attachments",
            entityType: 'homework_attachment',
            entityId: 'test-hw-uuid'
        );

        $this->assertSame('r2', $hwResult['disk']);
        Storage::disk('r2')->assertExists($hwResult['path']);
        $this->assertDatabaseHas('stored_files', [
            'storage_path' => $hwResult['path'],
            'storage_disk' => 'r2',
            'storage_provider' => 'r2',
        ]);

        // 3. Subscription receipt stores cleanly on 'r2'
        $receiptFile = UploadedFile::fake()->createWithContent('receipt.pdf', $pdfBytes);
        $receiptMeta = app(SubscriptionReceiptService::class)->storeReceipt($receiptFile, 'student', $student->id);
        $this->assertSame('r2', $receiptMeta['disk']);
        Storage::disk('r2')->assertExists($receiptMeta['path']);

        // 4. Student avatar uploads to 'r2' with permanent public URL
        Sanctum::actingAs($student, ['access']);
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $avatarFile = UploadedFile::fake()->createWithContent('avatar.png', $pngBytes);
        $this->post('/api/v1/student/profile/avatar', ['avatar' => $avatarFile])
            ->assertOk();

        $avatarRecord = StoredFile::where('user_id', $student->id)
            ->where('entity_type', 'user_avatar')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('r2', $avatarRecord->storage_disk);
        $this->assertSame('r2', $avatarRecord->storage_provider);
        Storage::disk('r2')->assertExists($avatarRecord->storage_path);

        // 5. withLocalReadablePath reads R2 object into a temp file and auto-cleans it
        $capturedTempPath = null;
        $readContents = StorageService::withLocalReadablePath('r2', $hwResult['path'], function (string $localPath) use (&$capturedTempPath) {
            $capturedTempPath = $localPath;

            return file_get_contents($localPath);
        });

        $this->assertSame($pdfBytes, $readContents);
        $this->assertNotNull($capturedTempPath);
        $this->assertFileDoesNotExist($capturedTempPath);
    }
}
