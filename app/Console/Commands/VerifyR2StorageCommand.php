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
     *
     * @var string
     */
    protected $signature = 'r2:verify
        {--directory=diagnostics/r2-verify : Target directory on R2 for the temporary probe file}
        {--keep : Keep the uploaded sample file on R2 instead of deleting it at the end}';

    /**
     * @var string
     */
    protected $description = 'Verify Cloudflare R2 connectivity by uploading, reading, signing, and deleting a temporary probe file.';

    public function handle(StorageService $storageService): int
    {
        $diskName = $storageService->getDiskName();
        $diskConfig = config("filesystems.disks.{$diskName}", []);

        $missingKeys = [];
        foreach (['key' => 'CLOUDFLARE_R2_ACCESS_KEY_ID', 'secret' => 'CLOUDFLARE_R2_SECRET_ACCESS_KEY', 'bucket' => 'CLOUDFLARE_R2_BUCKET', 'endpoint' => 'CLOUDFLARE_R2_ENDPOINT'] as $configKey => $envName) {
            if (empty($diskConfig[$configKey])) {
                $missingKeys[] = $envName;
            }
        }

        if ($missingKeys !== []) {
            $this->error('Cloudflare R2 configuration is incomplete. Missing environment variables:');
            foreach ($missingKeys as $envVar) {
                $this->line("  - {$envVar}");
            }
            $this->line('Fill them in .env, run `php artisan config:clear`, and re-run `php artisan r2:verify`.');

            return self::FAILURE;
        }

        $directory = (string) $this->option('directory');
        $keepFile = (bool) $this->option('keep');

        $probeToken = Str::uuid()->toString();
        $probePayload = "Motafawweq Cloudflare R2 probe ({$probeToken}) at ".now()->toIso8601String();
        $localTempPath = tempnam(sys_get_temp_dir(), 'r2_probe_');

        if ($localTempPath === false) {
            $this->error('Unable to create a local temporary file for the R2 probe.');

            return self::FAILURE;
        }

        $uploadedPath = null;

        try {
            file_put_contents($localTempPath, $probePayload);

            $uploadedFile = new UploadedFile(
                path: $localTempPath,
                originalName: 'r2-verify-probe.txt',
                mimeType: 'text/plain',
                error: UPLOAD_ERR_OK,
                test: true
            );

            $this->info("1/4 Uploading sample file to disk [{$diskName}]...");
            $uploadedPath = $storageService->upload($uploadedFile, $directory);

            if ($uploadedPath === null) {
                $this->error('Upload failed. Check storage/logs/laravel.log for the logged exception details.');

                return self::FAILURE;
            }
            $this->line("    ✔ Stored path: {$uploadedPath}");

            $this->info('2/4 Verifying object existence & integrity...');
            if (! $storageService->exists($uploadedPath)) {
                $this->error('Uploaded object was not found on R2.');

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

            $this->line('    • Public URL: '.($publicUrl ?? '(not set — configure CLOUDFLARE_R2_URL if using a public bucket/domain)'));
            if ($signedUrl === null) {
                $this->error('Failed to generate a temporary signed URL. Check logs for details.');

                return self::FAILURE;
            }
            $this->line("    ✔ Temporary URL (15m): {$signedUrl}");

            if ($keepFile) {
                $this->warn('4/4 Skipping deletion because --keep was passed.');
            } else {
                $this->info('4/4 Deleting temporary probe file from R2...');
                if (! $storageService->delete($uploadedPath)) {
                    $this->error("Failed to delete probe file [{$uploadedPath}].");

                    return self::FAILURE;
                }
                $this->line('    ✔ Probe file deleted cleanly.');
            }

            $this->newLine();
            $this->info('Cloudflare R2 verification succeeded!');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('R2 verification threw an unexpected error: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            if (is_file($localTempPath)) {
                @unlink($localTempPath);
            }
        }
    }
}
