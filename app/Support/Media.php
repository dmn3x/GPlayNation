<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class Media
{
    /**
     * Resolve the active media disk name ('public' locally/tests, 'supabase' or 's3' on Vercel).
     */
    public static function diskName(): string
    {
        $disk = config('gpn.media_disk') ?: config('filesystems.default', 'public');

        return $disk === 'local' ? 'public' : (string) $disk;
    }

    /**
     * Resolve the underlying driver for the active media disk.
     */
    public static function driver(): string
    {
        $disk = self::diskName();

        return (string) config("filesystems.disks.{$disk}.driver", 'local');
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::diskName());
    }

    public static function store(UploadedFile $file, string $directory): string
    {
        $directory = trim($directory, '/');
        $disk = self::diskName();

        if (self::driver() === 'supabase') {
            $path = ($directory !== '' ? $directory.'/' : '').$file->hashName();
            $contents = $file->get();
            $mimeType = $file->getMimeType() ?: $file->getClientMimeType() ?: self::detectMimeType($path, $contents);
            self::putSupabase($disk, $path, $contents, $mimeType);

            return $path;
        }

        return (string) $file->store($directory, $disk);
    }

    public static function put(string $path, string $contents, ?string $mimeType = null): bool
    {
        $path = ltrim($path, '/');
        $disk = self::diskName();

        if (self::driver() === 'supabase') {
            self::putSupabase($disk, $path, $contents, $mimeType ?? self::detectMimeType($path, $contents));

            return true;
        }

        return (bool) Storage::disk($disk)->put($path, $contents);
    }

    public static function exists(?string $path): bool
    {
        if ($path === null || $path === '') {
            return false;
        }

        $path = ltrim($path, '/');
        $disk = self::diskName();

        if (self::driver() === 'supabase') {
            try {
                $response = self::supabaseClient($disk)->head(
                    self::supabaseStorageUrl($disk).'/object/authenticated/'.rawurlencode(self::supabaseBucket($disk, $path)).'/'.self::encodePath($path)
                );

                return $response->successful();
            } catch (Throwable $e) {
                Log::warning('Supabase Storage metadata/delete failed', [
                    'op' => 'exists',
                    'path' => $path,
                    'error' => $e->getMessage(),
                ]);

                return false;
            }
        }

        return Storage::disk($disk)->exists($path);
    }

    public static function size(?string $path): ?int
    {
        if ($path === null || $path === '') {
            return null;
        }

        $path = ltrim($path, '/');
        $disk = self::diskName();

        if (self::driver() === 'supabase') {
            try {
                $bucket = rawurlencode(self::supabaseBucket($disk, $path));
                $encodedPath = self::encodePath($path);
                $storageUrl = self::supabaseStorageUrl($disk);

                $head = self::supabaseClient($disk)->head("{$storageUrl}/object/authenticated/{$bucket}/{$encodedPath}");
                if (! $head->successful()) {
                    return null;
                }

                $length = $head->header('Content-Length');
                if ($length !== null && is_numeric($length)) {
                    return (int) $length;
                }

                $info = self::supabaseClient($disk)->get("{$storageUrl}/object/info/authenticated/{$bucket}/{$encodedPath}");
                if (! $info->successful()) {
                    return null;
                }

                $size = data_get($info->json(), 'metadata.size') ?? data_get($info->json(), 'size');

                return is_numeric($size) ? (int) $size : null;
            } catch (Throwable $e) {
                Log::warning('Supabase Storage metadata/delete failed', [
                    'op' => 'size',
                    'path' => $path,
                    'error' => $e->getMessage(),
                ]);

                return null;
            }
        }

        $storage = Storage::disk($disk);

        return $storage->exists($path) ? $storage->size($path) : null;
    }

    public static function delete(?string $path): bool
    {
        if ($path === null || $path === '') {
            return false;
        }

        $path = ltrim($path, '/');
        $disk = self::diskName();

        if (self::driver() === 'supabase') {
            try {
                $bucket = rawurlencode(self::supabaseBucket($disk, $path));
                $response = self::supabaseClient($disk)->delete(
                    self::supabaseStorageUrl($disk)."/object/{$bucket}",
                    ['prefixes' => [$path]],
                );

                return $response->successful();
            } catch (Throwable $e) {
                Log::warning('Supabase Storage metadata/delete failed', [
                    'op' => 'delete',
                    'path' => $path,
                    'error' => $e->getMessage(),
                ]);

                return false;
            }
        }

        $storage = Storage::disk($disk);

        return $storage->exists($path) ? $storage->delete($path) : false;
    }

    public static function url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:')) {
            return $path;
        }

        $path = ltrim($path, '/');
        $disk = self::diskName();
        $driver = self::driver();

        if ($driver === 'supabase') {
            $bucket = self::supabaseBucket($disk, $path);
            $encodedPath = self::encodePath($path);

            if ($bucket === config("filesystems.disks.{$disk}.bucket")) {
                $publicUrl = config("filesystems.disks.{$disk}.public_url");
                if (is_string($publicUrl) && $publicUrl !== '') {
                    return rtrim($publicUrl, '/').'/'.$encodedPath;
                }
            }

            if (config("filesystems.disks.{$disk}.public", true)) {
                return self::supabaseStorageUrl($disk).'/object/public/'.rawurlencode($bucket).'/'.$encodedPath;
            }

            return self::temporaryUrl($path, 60);
        }

        if ($driver === 's3') {
            $baseUrl = config("filesystems.disks.{$disk}.url");
            if (is_string($baseUrl) && $baseUrl !== '') {
                return rtrim($baseUrl, '/').'/'.$path;
            }

            return Storage::disk($disk)->url($path);
        }

        if ($disk === 'public') {
            return asset('storage/'.$path);
        }

        return Storage::disk($disk)->url($path);
    }

    public static function temporaryUrl(string $path, int $minutes = 15, ?string $downloadFilename = null): string
    {
        $path = ltrim($path, '/');
        $disk = self::diskName();
        $driver = self::driver();

        if ($driver === 'supabase') {
            $bucket = self::supabaseBucket($disk, $path);
            $endpoint = self::supabaseStorageUrl($disk).'/object/sign/'.rawurlencode($bucket).'/'.self::encodePath($path);

            $response = self::supabaseClient($disk)->post($endpoint, [
                'expiresIn' => max(60, $minutes * 60),
            ]);

            if (self::isSupabaseNotFound($response)) {
                abort(404);
            }

            if ($response->failed()) {
                Log::error('Supabase Storage sign failed', [
                    'bucket' => $bucket,
                    'path' => $path,
                    'status' => $response->status(),
                    'body' => Str::limit($response->body(), 500),
                ]);
                $response->throw();
            }

            $signedPath = (string) $response->json('signedURL');
            if ($signedPath === '') {
                throw new RuntimeException('Supabase Storage did not return a signedURL.');
            }

            if (str_starts_with($signedPath, 'http://') || str_starts_with($signedPath, 'https://')) {
                $signedUrl = $signedPath;
            } elseif (str_starts_with($signedPath, '/storage/v1')) {
                $signedUrl = self::supabaseProjectUrl($disk).$signedPath;
            } else {
                $signedUrl = self::supabaseStorageUrl($disk).'/'.ltrim($signedPath, '/');
            }

            if ($downloadFilename !== null && $downloadFilename !== '') {
                $separator = str_contains($signedUrl, '?') ? '&' : '?';
                $signedUrl .= $separator.'download='.rawurlencode($downloadFilename);
            }

            return $signedUrl;
        }

        if ($driver === 's3') {
            $options = $downloadFilename !== null && $downloadFilename !== ''
                ? ['ResponseContentDisposition' => 'attachment; filename="'.addslashes($downloadFilename).'"']
                : [];

            return Storage::disk($disk)->temporaryUrl($path, now()->addMinutes($minutes), $options);
        }

        return self::url($path) ?? '';
    }

    public static function download(string $path, string $downloadName): StreamedResponse|RedirectResponse
    {
        $path = ltrim($path, '/');
        $disk = self::diskName();

        if (in_array(self::driver(), ['supabase', 's3'], true)) {
            $ttl = max(1, (int) config('gpn.download_url_ttl_minutes', 15));

            return redirect()->away(self::temporaryUrl($path, $ttl, $downloadName));
        }

        abort_unless(Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->download($path, $downloadName);
    }

    private static function putSupabase(string $disk, string $path, string $contents, string $mimeType): void
    {
        $bucketName = self::supabaseBucket($disk, $path);
        $bucket = rawurlencode($bucketName);
        $url = self::supabaseStorageUrl($disk)."/object/{$bucket}/".self::encodePath($path);

        $response = self::supabaseClient($disk)
            ->withHeaders(['x-upsert' => 'true'])
            ->withBody($contents, $mimeType)
            ->post($url);

        if ($response->failed()) {
            Log::error('Supabase Storage upload failed', [
                'bucket' => $bucketName,
                'path' => $path,
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 500),
            ]);
            $response->throw();
        }
    }

    private static function supabaseClient(string $disk): PendingRequest
    {
        $key = (string) config("filesystems.disks.{$disk}.key", '');
        if ($key === '') {
            throw new RuntimeException('Supabase Storage is not configured (SUPABASE_SECRET_KEY is required).');
        }

        if (str_starts_with($key, 'sb_publishable_')) {
            Log::error('Supabase Storage misconfigured: SUPABASE_SECRET_KEY contains a publishable key (sb_publishable_*).');
            throw new RuntimeException('Supabase Storage requires a secret key (sb_secret_*), not a publishable key.');
        }

        $headers = [
            'apikey' => $key,
            'User-Agent' => 'GPlayNation-Laravel/1.0',
        ];

        // Legacy service_role keys are JWTs (3 dot-separated segments); new sb_secret_ keys must only use apikey.
        if (substr_count($key, '.') === 2) {
            $headers['Authorization'] = 'Bearer '.$key;
        }

        return Http::withHeaders($headers)->timeout(30);
    }

    private static function isSupabaseNotFound(Response $response): bool
    {
        if ($response->status() === 404) {
            return true;
        }

        if ($response->status() !== 400) {
            return false;
        }

        $json = $response->json();
        if (! is_array($json)) {
            return false;
        }

        return (string) ($json['statusCode'] ?? '') === '404'
            || ($json['error'] ?? null) === 'not_found'
            || ($json['code'] ?? null) === 'NoSuchKey';
    }

    private static function supabaseProjectUrl(string $disk): string
    {
        $url = rtrim((string) config("filesystems.disks.{$disk}.url", ''), '/');
        if ($url === '') {
            throw new RuntimeException('Supabase Storage is not configured (SUPABASE_URL is required).');
        }

        return $url;
    }

    private static function supabaseStorageUrl(string $disk): string
    {
        return self::supabaseProjectUrl($disk).'/storage/v1';
    }

    private static function supabaseBucket(string $disk, string $path): string
    {
        if (str_starts_with(ltrim($path, '/'), 'installers/')) {
            $installersBucket = config("filesystems.disks.{$disk}.installers_bucket");
            if (is_string($installersBucket) && $installersBucket !== '') {
                return $installersBucket;
            }
        }

        $bucket = (string) config("filesystems.disks.{$disk}.bucket", '');
        if ($bucket === '') {
            throw new RuntimeException('Supabase Storage is not configured (SUPABASE_STORAGE_BUCKET is required).');
        }

        return $bucket;
    }

    private static function encodePath(string $path): string
    {
        return implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));
    }

    private static function detectMimeType(string $path, string $contents): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'zip' => 'application/zip',
            '7z' => 'application/x-7z-compressed',
            'rar' => 'application/vnd.rar',
            'gz' => 'application/gzip',
            default => class_exists(\finfo::class)
                ? ((new \finfo(FILEINFO_MIME_TYPE))->buffer($contents) ?: 'application/octet-stream')
                : 'application/octet-stream',
        };
    }
}
