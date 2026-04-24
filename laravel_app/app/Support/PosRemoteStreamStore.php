<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PosRemoteStreamStore
{
    public function createSession(int $equipoId, ?int $viewerUserId = null, array $meta = []): array
    {
        $session = [
            'id' => (string) Str::uuid(),
            'equipo_id' => $equipoId,
            'viewer_user_id' => $viewerUserId,
            'status' => 'pending',
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
            'offer' => null,
            'answer' => null,
            'viewer_candidates' => [],
            'host_candidates' => [],
            'meta' => $meta,
            'accepted_at' => null,
            'closed_at' => null,
            'close_reason' => null,
        ];

        $this->write($equipoId, $session['id'], $session);

        return $session;
    }

    public function readSession(int $equipoId, string $sessionId): ?array
    {
        $path = $this->sessionPath($equipoId, $sessionId);
        if (!File::exists($path)) {
            return null;
        }

        $decoded = json_decode((string) File::get($path), true);

        return is_array($decoded) ? $decoded : null;
    }

    public function mutateSession(int $equipoId, string $sessionId, callable $callback): ?array
    {
        $current = $this->readSession($equipoId, $sessionId);
        if (!is_array($current)) {
            return null;
        }

        $next = $callback($current);
        if (!is_array($next)) {
            return null;
        }

        $next['updated_at'] = now()->toIso8601String();
        $this->write($equipoId, $sessionId, $next);

        return $next;
    }

    public function closeSession(int $equipoId, string $sessionId, string $reason = 'closed'): ?array
    {
        return $this->mutateSession($equipoId, $sessionId, static function (array $session) use ($reason): array {
            $session['status'] = 'closed';
            $session['closed_at'] = now()->toIso8601String();
            $session['close_reason'] = $reason;

            return $session;
        });
    }

    /**
     * @param  array<string, mixed>  $offer
     */
    public function setOffer(int $equipoId, string $sessionId, array $offer): ?array
    {
        return $this->mutateSession($equipoId, $sessionId, static function (array $session) use ($offer): array {
            $session['offer'] = $offer;
            $session['status'] = 'offer_posted';
            $session['accepted_at'] ??= now()->toIso8601String();

            return $session;
        });
    }

    /**
     * @param  array<string, mixed>  $answer
     */
    public function setAnswer(int $equipoId, string $sessionId, array $answer): ?array
    {
        return $this->mutateSession($equipoId, $sessionId, static function (array $session) use ($answer): array {
            $session['answer'] = $answer;
            $session['status'] = 'active';
            $session['accepted_at'] ??= now()->toIso8601String();

            return $session;
        });
    }

    /**
     * @param  array<string, mixed>  $candidate
     */
    public function appendViewerCandidate(int $equipoId, string $sessionId, array $candidate): ?array
    {
        return $this->mutateSession($equipoId, $sessionId, static function (array $session) use ($candidate): array {
            $existing = is_array($session['viewer_candidates'] ?? null) ? $session['viewer_candidates'] : [];
            $existing[] = $candidate;
            $session['viewer_candidates'] = $existing;

            return $session;
        });
    }

    /**
     * @param  array<string, mixed>  $candidate
     */
    public function appendHostCandidate(int $equipoId, string $sessionId, array $candidate): ?array
    {
        return $this->mutateSession($equipoId, $sessionId, static function (array $session) use ($candidate): array {
            $existing = is_array($session['host_candidates'] ?? null) ? $session['host_candidates'] : [];
            $existing[] = $candidate;
            $session['host_candidates'] = $existing;

            return $session;
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function pendingForEquipo(int $equipoId): array
    {
        $directory = $this->equipoPath($equipoId);
        if (!File::isDirectory($directory)) {
            return [];
        }

        return collect(File::files($directory))
            ->map(function (\SplFileInfo $file): ?array {
                $decoded = json_decode((string) File::get($file->getPathname()), true);
                return is_array($decoded) ? $decoded : null;
            })
            ->filter(static fn ($session): bool => is_array($session))
            ->filter(static fn (array $session): bool => in_array((string) ($session['status'] ?? ''), ['pending', 'offer_posted', 'accepted', 'active'], true))
            ->sortByDesc(static fn (array $session): string => (string) ($session['updated_at'] ?? ''))
            ->values()
            ->all();
    }

    public function clearEquipo(int $equipoId): void
    {
        File::deleteDirectory($this->equipoPath($equipoId));
    }

    /**
     * @param  array<string, mixed>  $session
     */
    private function write(int $equipoId, string $sessionId, array $session): void
    {
        File::ensureDirectoryExists($this->equipoPath($equipoId));
        File::put(
            $this->sessionPath($equipoId, $sessionId),
            json_encode($session, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
            true
        );
    }

    private function rootPath(): string
    {
        return (string) (config('app.pos_remote_stream_path') ?: storage_path('app/pos-remote-stream'));
    }

    private function equipoPath(int $equipoId): string
    {
        return $this->rootPath() . DIRECTORY_SEPARATOR . 'equipo-' . $equipoId;
    }

    private function sessionPath(int $equipoId, string $sessionId): string
    {
        return $this->equipoPath($equipoId) . DIRECTORY_SEPARATOR . $sessionId . '.json';
    }
}
