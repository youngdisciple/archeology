<?php

declare(strict_types=1);

namespace App\Domain\Models;

use DateTimeImmutable;
use DateTimeZone;

class RateLimitModel extends BaseModel
{
    public function deleteExpired(int $currentWindowStart): void
    {
        $this->run('DELETE FROM ws_rate_limits WHERE window_start < :window_start', [
            'window_start' => $this->formatWindowStart($currentWindowStart),
        ]);
    }

    public function increment(string $limitKey, int $windowStart): void
    {
        $sql = 'INSERT INTO ws_rate_limits (limit_key, window_start, request_count)
                VALUES (:limit_key, :window_start, 1)
                ON DUPLICATE KEY UPDATE request_count = request_count + 1';
        $this->run($sql, [
            'limit_key' => $limitKey,
            'window_start' => $this->formatWindowStart($windowStart),
        ]);
    }

    public function getCount(string $limitKey, int $windowStart): int
    {
        $sql = 'SELECT request_count FROM ws_rate_limits
                WHERE limit_key = :limit_key AND window_start = :window_start';
        $row = $this->fetchSingle($sql, [
            'limit_key' => $limitKey,
            'window_start' => $this->formatWindowStart($windowStart),
        ]);

        return (int) ($row['request_count'] ?? 0);
    }

    private function formatWindowStart(int $windowStart): string
    {
        return (new DateTimeImmutable('@' . $windowStart))
            ->setTimezone(new DateTimeZone('-05:00'))
            ->format('Y-m-d H:i:s');
    }
}
