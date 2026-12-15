<?php

namespace App\Libraries;

/**
 * Fixed-window rate limiter on the CI cache (file cache works on shared hosting).
 * shortcut: not atomic under heavy concurrency (two parallel requests may both pass the last slot);
 * move to a DB table or Redis if exact limits ever matter.
 */
class RateLimiter
{
    /** Records a hit and returns true when the bucket was already over $max within $seconds. */
    public static function hit(string $bucket, int $max, int $seconds): bool
    {
        $key   = self::key($bucket);
        $state = cache($key);
        $now   = time();

        if (! is_array($state) || $now - (int) $state['start'] >= $seconds) {
            $state = ['start' => $now, 'count' => 0];
        }
        if ($state['count'] >= $max) {
            return true;
        }
        $state['count']++;
        cache()->save($key, $state, $seconds - ($now - $state['start']));

        return false;
    }

    public static function clear(string $bucket): void
    {
        cache()->delete(self::key($bucket));
    }

    private static function key(string $bucket): string
    {
        return 'rl_' . md5($bucket); // cache keys may not contain reserved characters
    }
}
