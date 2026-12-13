<?php

namespace App\Domain\Face;

use Illuminate\Contracts\Cache\Repository as Cache;

class FaceAttemptLimiter
{
    public function __construct(private readonly Cache $cache) {}

    public function isBlocked(int $empresaId, int $userId, string $deviceId): bool
    {
        return $this->cache->has($this->blockKey('user', $empresaId, (string) $userId))
            || $this->cache->has($this->blockKey('device', $empresaId, $deviceId));
    }

    public function recordFailure(int $empresaId, int $userId, string $deviceId): void
    {
        $this->bump(
            $this->failureKey('user', $empresaId, (string) $userId),
            $this->blockKey('user', $empresaId, (string) $userId),
        );

        $this->bump(
            $this->failureKey('device', $empresaId, $deviceId),
            $this->blockKey('device', $empresaId, $deviceId),
        );
    }

    public function clearFailures(int $empresaId, int $userId, string $deviceId): void
    {
        $this->cache->forget($this->failureKey('user', $empresaId, (string) $userId));
        $this->cache->forget($this->failureKey('device', $empresaId, $deviceId));
    }

    private function bump(string $failureKey, string $blockKey): void
    {
        $count = ((int) $this->cache->get($failureKey, 0)) + 1;

        $this->cache->put(
            $failureKey,
            $count,
            now()->addMinutes($this->failureWindowMinutes()),
        );

        if ($count >= $this->maxAttempts()) {
            $this->cache->put($blockKey, true, now()->addMinutes($this->blockMinutes()));
        }
    }

    private function failureKey(string $scope, int $empresaId, string $subject): string
    {
        return "face:failure:{$scope}:empresa:{$empresaId}:{$subject}";
    }

    private function blockKey(string $scope, int $empresaId, string $subject): string
    {
        return "face:block:{$scope}:empresa:{$empresaId}:{$subject}";
    }

    private function maxAttempts(): int
    {
        return max(1, (int) config('face.max_attempts', 3));
    }

    private function failureWindowMinutes(): int
    {
        return max(1, (int) config('face.failure_window_minutes', 15));
    }

    private function blockMinutes(): int
    {
        return max(1, (int) config('face.block_minutes', 15));
    }
}
