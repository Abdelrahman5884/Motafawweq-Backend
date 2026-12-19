<?php

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Testing\Fakes\StorageFake;
use RuntimeException;
use Throwable;

class StorageService extends BaseService
{
    public const CLOUD_DISKS = ['b2', 'r2', 'supabase', 's3'];

    public function __construct(
        protected ?string $disk = null
    ) {}

    /**
     * Determine whether Backblaze B2 credentials & endpoint are fully configured.
     */
    public static function isB2Configured(): bool
    {
        return ! empty(config('filesystems.disks.b2.key'))
            && ! empty(config('filesystems.disks.b2.secret'))
            && ! empty(config('filesystems.disks.b2.bucket'))
            && ! empty(config('filesystems.disks.b2.endpoint'));
    }

    /**
     * Determine whether Cloudflare R2 credentials & endpoint are fully configured.
     */
    public static function isR2Configured(): bool
    {
        return ! empty(config('filesystems.disks.r2.key'))
            && ! empty(config('filesystems.disks.r2.secret'))
            && ! empty(config('filesystems.disks.r2.bucket'))
            && ! empty(config('filesystems.disks.r2.endpoint'));
    }

    /**
     * Determine whether legacy Supabase S3 storage is configured (backwards-compatible bridge).
     */
    public static function isSupabaseConfigured(): bool
    {
        return ! empty(config('filesystems.disks.supabase.key'))
            && ! empty(config('filesystems.disks.supabase.secret'))
            && ! empty(config('filesystems.disks.supabase.endpoint'));
    }

    /**
     * Check whether a disk name represents a remote cloud object storage disk.
     */
    public static function isCloudDisk(?string $disk): bool
    {
        return $disk !== null && in_array($disk, self::CLOUD_DISKS, true);
    }

    /**
     * Map a filesystem disk name to its StoredFile storage_provider identifier.
     */
    public static function providerForDisk(?string $disk): string
    {
        return match ($disk) {
            'b2' => 'b2',
            'r2' => 'r2',
            'supabase' => 'supabase',
            's3' => 's3',
            default => 'local',
        };
    }

    /**
     * Resolve the active cloud storage disk across the entire platform:
     * 1. Respects active Storage::fake(...) disks in automated tests (b2 -> r2 -> supabase -> fallback).
     * 2. Honors explicit configured FILESYSTEM_DISK ('b2' or 'r2').
     * 3. Otherwise prefers Backblaze B2 ('b2') or Cloudflare R2 ('r2') when configured, then legacy 'supabase', else $fallback.
     */
    public static function resolveCloudDisk(string $fallback = 'local', bool $respectTestingGuard = false): string
    {
        if (self::isFakeDisk('b2')) {
            return 'b2';
        }

        if (self::isFakeDisk('r2')) {
            return 'r2';
        }

        if (self::isFakeDisk('supabase')) {
            return 'supabase';
        }

        if (self::isFakeDisk($fallback)) {
            return $fallback;
        }

        if ($respectTestingGuard && app()->environment('testing')) {
            return $fallback;
        }

        $configuredDefault = (string) config('filesystems.default', '');
        if ($configuredDefault === 'b2' && self::isB2Configured()) {
            return 'b2';
        }
        if ($configuredDefault === 'r2' && self::isR2Configured()) {
            return 'r2';
        }

        if (self::isB2Configured()) {
            return 'b2';
        }

        if (self::isR2Configured()) {
            return 'r2';
        }

        if (self::isSupabaseConfigured()) {
            return 'supabase';
        }

        return $fallback;
    }

    /**
     * Detect whether a filesystem disk has been replaced by Storage::fake() during tests.
     */
    protected static function isFakeDisk(string $disk): bool
    {
        if (! app()->runningUnitTests()) {
            return false;
        }

        try {
            $adapter = Storage::disk($disk);
            if ($adapter instanceof StorageFake) {
                return true;
            }

            if (method_exists($adapter, 'getConfig')) {
                $cfg = $adapter->getConfig();
                $root = str_replace('\\', '/', (string) ($cfg['root'] ?? ''));

                return str_contains($root, "framework/testing/disks/{$disk}");
            }
        } catch (Throwable) {
            return false;
        }

        return false;
    }

    /**
     * Resolve a permanent public CDN URL when configured (e.g., CLOUDFLARE_R2_URL),
     * or fall back to a temporary signed URL for private cloud buckets.
     */
    public static function publicOrSignedUrl(string $disk, string $path, int $days = 7): string
    {
        $adapter = Storage::disk($disk);

        if (($disk === 'r2' || $disk === 'b2') && ! empty(config("filesystems.disks.{$disk}.url"))) {
            return $adapter->url($path);
        }

        if (self::isCloudDisk($disk) && method_exists($adapter, 'temporaryUrl')) {
            return $adapter->temporaryUrl($path, now()->addDays(max(1, $days)));
        }

        return $adapter->url($path);
    }

    /**
     * Stream a local file to the preferred cloud disk (R2) with automatic fallback to a local disk.
     */
    public static function storeStreamWithFallback(
        string $preferredDisk,
        string $storagePath,
        string $realPath,
        string $fallbackDisk = 'local'
    ): string {
        if (self::isCloudDisk($preferredDisk)) {
            try {
                $stream = fopen($realPath, 'rb');
                if ($stream !== false) {
                    try {
                        $uploaded = Storage::disk($preferredDisk)->put($storagePath, $stream);
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }

                    if ($uploaded) {
                        return $preferredDisk;
                    }
                }
            } catch (Throwable $e) {
                Log::warning('[STORAGE-CLOUD-STREAM-FALLBACK] Cloud upload failed; falling back to local disk.', [
                    'disk' => $preferredDisk,
                    'fallback_disk' => $fallbackDisk,
                    'path' => $storagePath,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $localStream = fopen($realPath, 'rb');
        if ($localStream !== false) {
            try {
                Storage::disk($fallbackDisk)->put($storagePath, $localStream);
            } finally {
                if (is_resource($localStream)) {
                    fclose($localStream);
                }
            }
        } else {
            Storage::disk($fallbackDisk)->put($storagePath, (string) file_get_contents($realPath));
        }

        return $fallbackDisk;
    }

    /**
     * Store raw bytes on the preferred cloud disk (R2) with automatic fallback to a local disk.
     */
    public static function storeBytesWithFallback(
        string $preferredDisk,
        string $storagePath,
        string $rawContent,
        string $fallbackDisk = 'local'
    ): string {
        if (self::isCloudDisk($preferredDisk)) {
            try {
                if (Storage::disk($preferredDisk)->put($storagePath, $rawContent)) {
                    return $preferredDisk;
                }
            } catch (Throwable $e) {
                Log::warning('[STORAGE-CLOUD-BYTES-FALLBACK] Cloud upload failed; falling back to local disk.', [
                    'disk' => $preferredDisk,
                    'fallback_disk' => $fallbackDisk,
                    'path' => $storagePath,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Storage::disk($fallbackDisk)->put($storagePath, $rawContent);

        return $fallbackDisk;
    }

    /**
     * Provide a guaranteed local filesystem path for reading a stored file (including remote R2/S3 objects)
     * and clean up any temporary downloaded copy automatically.
     *
     * @template T
     *
     * @param  callable(string): T  $callback
     * @return T
     */
    public static function withLocalReadablePath(string $disk, string $path, callable $callback): mixed
    {
        if (! self::isCloudDisk($disk)) {
            return $callback(Storage::disk($disk)->path($path));
        }

        $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'bin';
        $tempPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'mtfq_r2_'.Str::uuid().'.'.$ext;

        try {
            $readStream = Storage::disk($disk)->readStream($path);
            if (is_resource($readStream)) {
                $writeStream = fopen($tempPath, 'wb');
                if ($writeStream === false) {
                    fclose($readStream);
                    throw new RuntimeException('Unable to open temporary file for cloud stream.');
                }

                try {
                    stream_copy_to_stream($readStream, $writeStream);
                } finally {
                    fclose($readStream);
                    fclose($writeStream);
                }
            } else {
                $bytes = Storage::disk($disk)->get($path);
                if ($bytes === null) {
                    throw new RuntimeException('Unable to read object from cloud storage.');
                }
                file_put_contents($tempPath, $bytes);
            }

            return $callback($tempPath);
        } finally {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    /**
     * Upload a file to the configured storage disk with a unique UUID filename.
     *
     * @return string|null The stored relative path on success, or null on failure.
     */
    public function upload(UploadedFile $file, string $directory): ?string
    {
        $cleanDirectory = $this->normalizeDirectory($directory);
        $filename = $this->generateUniqueFilename($file);

        try {
            $storedPath = $this->storageDisk()->putFileAs($cleanDirectory, $file, $filename);

            if (! is_string($storedPath) || $storedPath === '') {
                Log::error('[STORAGE-UPLOAD-FAILED] Disk write returned false.', [
                    'disk' => $this->getDiskName(),
                    'directory' => $cleanDirectory,
                    'filename' => $filename,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType(),
                    'size_bytes' => $file->getSize(),
                ]);

                return null;
            }

            return $storedPath;
        } catch (Throwable $e) {
            Log::error('[STORAGE-UPLOAD-EXCEPTION] '.$e->getMessage(), [
                'disk' => $this->getDiskName(),
                'directory' => $cleanDirectory,
                'filename' => $filename,
                'original_name' => $file->getClientOriginalName(),
                'exception' => get_class($e),
            ]);

            return null;
        }
    }

    /**
     * Get the public URL for a stored object path.
     */
    public function url(string $path): ?string
    {
        $cleanPath = $this->normalizePath($path);
        if ($cleanPath === '') {
            return null;
        }

        try {
            return $this->storageDisk()->url($cleanPath);
        } catch (Throwable $e) {
            Log::error('[STORAGE-URL-EXCEPTION] '.$e->getMessage(), [
                'disk' => $this->getDiskName(),
                'path' => $cleanPath,
                'exception' => get_class($e),
            ]);

            return null;
        }
    }

    /**
     * Generate a temporary signed URL for private assets (e.g., PDFs, homework attachments).
     */
    public function temporaryUrl(string $path, int $minutes = 60): ?string
    {
        $cleanPath = $this->normalizePath($path);
        if ($cleanPath === '') {
            return null;
        }

        $safeMinutes = max(1, $minutes);

        try {
            return $this->storageDisk()->temporaryUrl(
                $cleanPath,
                now()->addMinutes($safeMinutes)
            );
        } catch (Throwable $e) {
            Log::error('[STORAGE-TEMP-URL-EXCEPTION] '.$e->getMessage(), [
                'disk' => $this->getDiskName(),
                'path' => $cleanPath,
                'minutes' => $safeMinutes,
                'exception' => get_class($e),
            ]);

            return null;
        }
    }

    /**
     * Delete a stored file from the configured disk.
     */
    public function delete(string $path): bool
    {
        $cleanPath = $this->normalizePath($path);
        if ($cleanPath === '') {
            return false;
        }

        try {
            $deleted = $this->storageDisk()->delete($cleanPath);

            if (! $deleted) {
                Log::warning('[STORAGE-DELETE-FAILED] Disk delete returned false.', [
                    'disk' => $this->getDiskName(),
                    'path' => $cleanPath,
                ]);
            }

            return (bool) $deleted;
        } catch (Throwable $e) {
            Log::error('[STORAGE-DELETE-EXCEPTION] '.$e->getMessage(), [
                'disk' => $this->getDiskName(),
                'path' => $cleanPath,
                'exception' => get_class($e),
            ]);

            return false;
        }
    }

    /**
     * Check whether a stored object exists on the configured disk.
     */
    public function exists(string $path): bool
    {
        $cleanPath = $this->normalizePath($path);
        if ($cleanPath === '') {
            return false;
        }

        try {
            return $this->storageDisk()->exists($cleanPath);
        } catch (Throwable $e) {
            Log::error('[STORAGE-EXISTS-EXCEPTION] '.$e->getMessage(), [
                'disk' => $this->getDiskName(),
                'path' => $cleanPath,
                'exception' => get_class($e),
            ]);

            return false;
        }
    }

    /**
     * Return the active storage disk name (resolves dynamically when not pinned in constructor).
     */
    public function getDiskName(): string
    {
        if ($this->disk !== null && $this->disk !== '') {
            return $this->disk;
        }

        return self::resolveCloudDisk('r2');
    }

    /**
     * Resolve the underlying Laravel filesystem adapter.
     */
    protected function storageDisk(): FilesystemAdapter
    {
        return Storage::disk($this->getDiskName());
    }

    /**
     * Sanitize a target directory path and prevent directory traversal segments.
     */
    protected function normalizeDirectory(string $directory): string
    {
        $segments = array_filter(
            explode('/', str_replace('\\', '/', trim($directory))),
            fn (string $segment): bool => $segment !== '' && $segment !== '.' && $segment !== '..'
        );

        return implode('/', $segments);
    }

    /**
     * Normalize an object path before passing it to the storage adapter.
     */
    protected function normalizePath(string $path): string
    {
        return $this->normalizeDirectory($path);
    }

    /**
     * Build a collision-free UUID filename while preserving a sanitized extension.
     */
    protected function generateUniqueFilename(UploadedFile $file): string
    {
        $rawExtension = $file->guessExtension() ?: $file->getClientOriginalExtension();
        $safeExtension = preg_replace('/[^a-z0-9]/', '', strtolower((string) $rawExtension)) ?? '';

        $uuid = Str::uuid()->toString();

        return $safeExtension !== '' ? "{$uuid}.{$safeExtension}" : $uuid;
    }
}
