<?php

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class StorageService extends BaseService
{
    public function __construct(
        protected string $disk = 'r2'
    ) {}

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
                    'disk' => $this->disk,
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
                'disk' => $this->disk,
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
                'disk' => $this->disk,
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
                'disk' => $this->disk,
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
                    'disk' => $this->disk,
                    'path' => $cleanPath,
                ]);
            }

            return (bool) $deleted;
        } catch (Throwable $e) {
            Log::error('[STORAGE-DELETE-EXCEPTION] '.$e->getMessage(), [
                'disk' => $this->disk,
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
                'disk' => $this->disk,
                'path' => $cleanPath,
                'exception' => get_class($e),
            ]);

            return false;
        }
    }

    /**
     * Return the active storage disk name.
     */
    public function getDiskName(): string
    {
        return $this->disk;
    }

    /**
     * Resolve the underlying Laravel filesystem adapter.
     */
    protected function storageDisk(): FilesystemAdapter
    {
        return Storage::disk($this->disk);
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
