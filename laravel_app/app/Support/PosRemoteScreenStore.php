<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

class PosRemoteScreenStore
{
    private const MAX_FRAME_BYTES = 6_291_456;

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>|null
     */
    public function storeDataUrl(int $equipoId, string $dataUrl, array $meta = []): ?array
    {
        if ($equipoId <= 0) {
            return null;
        }

        $decoded = $this->decodeDataUrl($dataUrl);
        if ($decoded === null) {
            return null;
        }

        $directory = $this->equipoPath($equipoId);
        File::ensureDirectoryExists($directory);
        foreach (File::glob($directory . DIRECTORY_SEPARATOR . 'latest.*') ?: [] as $oldFile) {
            File::delete($oldFile);
        }

        $extension = $this->extensionForMime($decoded['mime']);
        $filename = 'latest.' . $extension;
        $path = $directory . DIRECTORY_SEPARATOR . $filename;
        File::put($path, $decoded['contents']);

        $snapshot = [
            'available' => true,
            'mime' => $decoded['mime'],
            'filename' => $filename,
            'size' => strlen($decoded['contents']),
            'updated_at' => now()->toIso8601String(),
            'width' => isset($meta['width']) ? max(0, (int) $meta['width']) : null,
            'height' => isset($meta['height']) ? max(0, (int) $meta['height']) : null,
            'route' => $this->trimNullable($meta['route'] ?? null, 160),
            'screen' => $this->trimNullable($meta['screen'] ?? null, 120),
            'activity' => $this->trimNullable($meta['activity'] ?? null, 180),
        ];

        File::put(
            $directory . DIRECTORY_SEPARATOR . 'meta.json',
            json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
        );

        return $snapshot;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function readMeta(int $equipoId): ?array
    {
        if ($equipoId <= 0) {
            return null;
        }

        $path = $this->equipoPath($equipoId) . DIRECTORY_SEPARATOR . 'meta.json';
        if (!File::exists($path)) {
            return null;
        }

        $decoded = json_decode((string) File::get($path), true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @return array{contents:string,mime:string,meta:array<string, mixed>}|null
     */
    public function readFrame(int $equipoId): ?array
    {
        $meta = $this->readMeta($equipoId);
        if (!is_array($meta) || !($meta['available'] ?? false)) {
            return null;
        }

        $filename = trim((string) ($meta['filename'] ?? ''));
        $mime = trim((string) ($meta['mime'] ?? ''));
        if ($filename === '' || $mime === '') {
            return null;
        }

        $path = $this->equipoPath($equipoId) . DIRECTORY_SEPARATOR . $filename;
        if (!File::exists($path)) {
            return null;
        }

        return [
            'contents' => (string) File::get($path),
            'mime' => $mime,
            'meta' => $meta,
        ];
    }

    public function clear(int $equipoId): void
    {
        if ($equipoId <= 0) {
            return;
        }

        File::deleteDirectory($this->equipoPath($equipoId));
    }

    private function rootPath(): string
    {
        return (string) (config('app.pos_remote_screen_path') ?: storage_path('app/pos-monitor'));
    }

    private function equipoPath(int $equipoId): string
    {
        return $this->rootPath() . DIRECTORY_SEPARATOR . 'equipo-' . $equipoId;
    }

    /**
     * @return array{mime:string,contents:string}|null
     */
    private function decodeDataUrl(string $dataUrl): ?array
    {
        $value = trim($dataUrl);
        if ($value === '') {
            return null;
        }

        if (!preg_match('/^data:(image\/(?:jpeg|png|webp));base64,([A-Za-z0-9+\/=\r\n]+)$/', $value, $matches)) {
            return null;
        }

        $binary = base64_decode(str_replace(["\r", "\n"], '', (string) $matches[2]), true);
        if ($binary === false || $binary === '' || strlen($binary) > self::MAX_FRAME_BYTES) {
            return null;
        }

        return [
            'mime' => (string) $matches[1],
            'contents' => $binary,
        ];
    }

    private function extensionForMime(string $mime): string
    {
        return match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
    }

    private function trimNullable(mixed $value, int $limit): ?string
    {
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        return mb_substr($text, 0, $limit);
    }
}
