<?php

namespace App\Console\Commands;

use App\Services\StorageService;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class VerifyR2StorageCommand extends Command
{
    /**
     * Safe CLI-only verification tool (never exposed as a public HTTP route).
     * Supports Cloudflare R2 (`--disk=r2`) and Backblaze B2 (`--disk=b2`).
     *
     * @var string
     */
    protected $signature = 'r2:verify
        {--disk= : Target S3-compatible disk to test (auto-detects b2 or r2 if omitted)}
        {--directory=diagnostics/storage-verify : Target directory for the temporary probe file}
        {--keep : Keep the uploaded sample file instead of deleting it at the end}';

    /**
     * @var array<int, string>
     */
    protected $aliases = ['storage:verify', 'b2:verify'];

    /**
     * @var string
     */
    protected $description = 'Verify cloud S3-compatible storage (Backblaze B2 or Cloudflare R2) by uploading, reading, signing, and deleting a temporary probe file.';

    public function handle(): int
    {
        $requestedDisk = trim((string) ($this->option('disk') ?? ''));
        $diskName = $requestedDisk !== ''
            ? $requestedDisk
            : (StorageService::isB2Configured() ? 'b2' : 'r2');

        $storageService = new StorageService($diskName);
        $diskConfig = config("filesystems.disks.{$diskName}", []);

        $envLabels = $diskName === 'b2'
            ? [
                'key' => 'B2_ACCESS_KEY_ID',
                'secret' => 'B2_SECRET_ACCESS_KEY',
                'bucket' => 'B2_BUCKET',
                'endpoint' => 'B2_ENDPOINT',
            ]
            : [
                'key' => 'CLOUDFLARE_R2_ACCESS_KEY_ID',
                'secret' => 'CLOUDFLARE_R2_SECRET_ACCESS_KEY',
                'bucket' => 'CLOUDFLARE_R2_BUCKET',
                'endpoint' => 'CLOUDFLARE_R2_ENDPOINT',
            ];

        $providerLabel = $diskName === 'b2' ? 'Backblaze B2' : ($diskName === 'r2' ? 'Cloudflare R2' : strtoupper($diskName));

        $missingKeys = [];
        foreach ($envLabels as $configKey => $envName) {
            if (empty($diskConfig[$configKey])) {
                $missingKeys[] = $envName;
            }
        }

        if ($missingKeys !== []) {
            $this->error("{$providerLabel} configuration is incomplete. Missing environment variables:");
            foreach ($missingKeys as $envVar) {
                $this->line("  - {$envVar}");
            }
            $this->line("Fill them in .env, run `php artisan config:clear`, and re-run `php artisan storage:verify --disk={$diskName}`.");

            return self::FAILURE;
        }

        $directory = (string) $this->option('directory');
        $keepFile = (bool) $this->option('keep');

        $probeToken = Str::uuid()->toString();
        $probePayload = "Motafawweq {$providerLabel} probe ({$probeToken}) at ".now()->toIso8601String();
        $localTempPath = tempnam(sys_get_temp_dir(), 's3_probe_');

        if ($localTempPath === false) {
            $this->error('Unable to create a local temporary file for the storage probe.');

            return self::FAILURE;
        }

        try {
            file_put_contents($localTempPath, $probePayload);

            $uploadedFile = new UploadedFile(
                path: $localTempPath,
                originalName: 'storage-verify-probe.txt',
                mimeType: 'text/plain',
                error: UPLOAD_ERR_OK,
                test: true
            );

            $this->info("1/4 Uploading sample file to {$providerLabel} disk [{$diskName}]...");
            $uploadedPath = $storageService->upload($uploadedFile, $directory);

            if ($uploadedPath === null) {
                $this->error('Upload failed. Check storage/logs/laravel.log for the logged exception details.');

                return self::FAILURE;
            }
            $this->line("    ✔ Stored path: {$uploadedPath}");

            $this->info('2/4 Verifying object existence & integrity...');
            if (! $storageService->exists($uploadedPath)) {
                $this->error("Uploaded object was not found on {$providerLabel}.");

                return self::FAILURE;
            }

            $fetchedContents = Storage::disk($diskName)->get($uploadedPath);
            if ($fetchedContents !== $probePayload) {
                $this->error('Retrieved file contents did not match the uploaded payload.');

                return self::FAILURE;
            }
            $this->line('    ✔ File exists and content matches byte-for-byte.');

            $this->info('3/4 Generating public & temporary signed URLs...');
            $publicUrl = $storageService->url($uploadedPath);
            $signedUrl = $storageService->temporaryUrl($uploadedPath, 15);

            $this->line('    • Public URL: '.($publicUrl ?? '(not set — private bucket uses signed URLs)'));
            if ($signedUrl === null) {
                $this->error('Failed to generate a temporary signed URL. Check logs for details.');

                return self::FAILURE;
            }
            $this->line("    ✔ Temporary URL (15m): {$signedUrl}");

            if ($keepFile) {
                $this->warn('4/4 Skipping deletion because --keep was passed.');
            } else {
                $this->info("4/4 Deleting temporary probe file from {$providerLabel}...");
                if (! $storageService->delete($uploadedPath)) {
                    $this->error("Failed to delete probe file [{$uploadedPath}].");

                    return self::FAILURE;
                }
                $this->line('    ✔ Probe file deleted cleanly.');
            }

            $this->newLine();
            $this->info("{$providerLabel} verification succeeded!");

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error("{$providerLabel} verification threw an unexpected error: ".$e->getMessage());

            return self::FAILURE;
        } finally {
            if (is_file($localTempPath)) {
                @unlink($localTempPath);
            }
        }
    }
}
