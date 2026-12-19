<?php

namespace Tests\Unit\Services;

use App\Services\StorageService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class StorageServiceTest extends TestCase
{
    public function test_r2_disk_configuration_uses_s3_driver_with_auto_region(): void
    {
        $r2Config = config('filesystems.disks.r2');

        $this->assertIsArray($r2Config);
        $this->assertSame('s3', $r2Config['driver']);
        $this->assertSame('auto', $r2Config['region']);
        $this->assertFalse($r2Config['throw']);
        $this->assertArrayHasKey('key', $r2Config);
        $this->assertArrayHasKey('secret', $r2Config);
        $this->assertArrayHasKey('bucket', $r2Config);
        $this->assertArrayHasKey('endpoint', $r2Config);
        $this->assertArrayHasKey('url', $r2Config);
        $this->assertArrayHasKey('use_path_style_endpoint', $r2Config);
    }

    public function test_upload_url_temporary_url_and_delete_work_cleanly_on_r2_disk(): void
    {
        $fakeDisk = Storage::fake('r2');
        $fakeDisk->buildTemporaryUrlsUsing(
            fn (string $path, $expiration) => "https://r2.example.test/{$path}?expires={$expiration->getTimestamp()}"
        );

        $service = new StorageService('r2');
        $file = UploadedFile::fake()->create('chapter-1.pdf', 120, 'application/pdf');

        $storedPath = $service->upload($file, '/../lessons/pdfs/');

        $this->assertNotNull($storedPath);
        $this->assertStringStartsWith('lessons/pdfs/', $storedPath);
        $this->assertStringEndsWith('.pdf', $storedPath);
        $this->assertStringNotContainsString('..', $storedPath);
        $this->assertTrue($service->exists($storedPath));
        Storage::disk('r2')->assertExists($storedPath);

        $publicUrl = $service->url($storedPath);
        $this->assertNotNull($publicUrl);
        $this->assertStringContainsString($storedPath, $publicUrl);

        $signedUrl = $service->temporaryUrl($storedPath, 30);
        $this->assertNotNull($signedUrl);
        $this->assertStringContainsString("https://r2.example.test/{$storedPath}?expires=", $signedUrl);

        $this->assertTrue($service->delete($storedPath));
        $this->assertFalse($service->exists($storedPath));
        Storage::disk('r2')->assertMissing($storedPath);
    }

    public function test_empty_paths_return_safe_fallbacks(): void
    {
        Storage::fake('r2');
        $service = new StorageService('r2');

        $this->assertNull($service->url(''));
        $this->assertNull($service->url('/../'));
        $this->assertNull($service->temporaryUrl('   ', 10));
        $this->assertFalse($service->delete(''));
        $this->assertFalse($service->exists(''));
    }

    public function test_exceptions_are_caught_and_logged_cleanly(): void
    {
        $mockDisk = Mockery::mock(FilesystemAdapter::class);
        $mockDisk->shouldReceive('putFileAs')->once()->andThrow(new RuntimeException('R2 connection timed out'));
        $mockDisk->shouldReceive('url')->once()->andThrow(new RuntimeException('URL error'));
        $mockDisk->shouldReceive('temporaryUrl')->once()->andThrow(new RuntimeException('Signing error'));
        $mockDisk->shouldReceive('delete')->once()->andThrow(new RuntimeException('Delete error'));

        Storage::shouldReceive('disk')->with('r2')->andReturn($mockDisk);

        Log::shouldReceive('error')->times(4);

        $service = new StorageService('r2');
        $file = UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf');

        $this->assertNull($service->upload($file, 'notes'));
        $this->assertNull($service->url('notes/sample.pdf'));
        $this->assertNull($service->temporaryUrl('notes/sample.pdf', 15));
        $this->assertFalse($service->delete('notes/sample.pdf'));
    }

    public function test_verify_command_fails_gracefully_when_r2_credentials_are_missing(): void
    {
        config([
            'filesystems.disks.r2.key' => null,
            'filesystems.disks.r2.secret' => null,
            'filesystems.disks.r2.bucket' => null,
            'filesystems.disks.r2.endpoint' => null,
        ]);

        $this->artisan('r2:verify')
            ->expectsOutputToContain('Cloudflare R2 configuration is incomplete')
            ->assertExitCode(1);
    }

    public function test_verify_command_succeeds_end_to_end_when_r2_is_configured(): void
    {
        $fakeDisk = Storage::fake('r2');
        $fakeDisk->buildTemporaryUrlsUsing(
            fn (string $path, $expiration) => "https://r2.example.test/{$path}?expires={$expiration->getTimestamp()}"
        );

        config([
            'filesystems.disks.r2.key' => 'test-key',
            'filesystems.disks.r2.secret' => 'test-secret',
            'filesystems.disks.r2.bucket' => 'test-bucket',
            'filesystems.disks.r2.endpoint' => 'https://account-id.r2.cloudflarestorage.com',
        ]);

        $this->artisan('r2:verify')
            ->expectsOutputToContain('Cloudflare R2 verification succeeded!')
            ->assertExitCode(0);

        $this->assertEmpty($fakeDisk->allFiles('diagnostics/storage-verify'));
    }

    public function test_backblaze_b2_disk_config_and_verify_command_work_cleanly(): void
    {
        $b2Config = config('filesystems.disks.b2');
        $this->assertIsArray($b2Config);
        $this->assertSame('s3', $b2Config['driver']);

        $fakeB2 = Storage::fake('b2');
        $fakeB2->buildTemporaryUrlsUsing(
            fn (string $path, $expiration) => "https://s3.us-west-004.backblazeb2.com/test/{$path}?expires={$expiration->getTimestamp()}"
        );

        config([
            'filesystems.disks.b2.key' => 'b2-test-key',
            'filesystems.disks.b2.secret' => 'b2-test-secret',
            'filesystems.disks.b2.bucket' => 'motafawweq-storage',
            'filesystems.disks.b2.endpoint' => 'https://s3.us-west-004.backblazeb2.com',
        ]);

        $this->assertSame('b2', StorageService::resolveCloudDisk('local'));

        $this->artisan('b2:verify --disk=b2')
            ->expectsOutputToContain('Backblaze B2 verification succeeded!')
            ->assertExitCode(0);

        $this->assertEmpty($fakeB2->allFiles('diagnostics/storage-verify'));
    }
}
