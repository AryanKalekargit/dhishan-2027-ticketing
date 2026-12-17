<?php
namespace App\Core;

use App\Models\Database;

class RateLimiter {
    public static function check(string $bucket, int $maxHits, int $windowSeconds): bool {
        if (app_config('app_env') === 'testing') {
            return true;
        }
        try {
            $db = Database::getConnection();
            $key = substr(hash('sha256', $bucket), 0, 64);

            if (Database::driver() === 'pgsql') {
                $stmt = $db->prepare("
                    INSERT INTO rate_limits (bucket_key, hits, window_start)
                    VALUES (?, 1, NOW())
                    ON CONFLICT (bucket_key) DO UPDATE SET
                        hits = CASE
                            WHEN rate_limits.window_start <= NOW() - (? * INTERVAL '1 second') THEN 1
                            ELSE rate_limits.hits + 1
                        END,
                        window_start = CASE
                            WHEN rate_limits.window_start <= NOW() - (? * INTERVAL '1 second') THEN NOW()
                            ELSE rate_limits.window_start
                        END
                    RETURNING hits
                ");
                $stmt->execute([$key, $windowSeconds, $windowSeconds]);
                $hits = (int)$stmt->fetchColumn();
                return $hits <= $maxHits;
            }

            $stmt = $db->prepare('SELECT hits, window_start FROM rate_limits WHERE bucket_key = ?');
            $stmt->execute([$key]);
            $row = $stmt->fetch();
            $now = time();

            if (!$row) {
                $ins = $db->prepare('INSERT OR REPLACE INTO rate_limits (bucket_key, hits, window_start) VALUES (?, 1, ?)');
                $ins->execute([$key, gmdate('Y-m-d H:i:s', $now)]);
                return true;
            }

            $windowStart = strtotime($row['window_start'] . ' UTC') ?: strtotime($row['window_start']);
            if ($windowStart === false || ($now - $windowStart) >= $windowSeconds) {
                $upd = $db->prepare('UPDATE rate_limits SET hits = 1, window_start = ? WHERE bucket_key = ?');
                $upd->execute([gmdate('Y-m-d H:i:s', $now), $key]);
                return true;
            }

            if ((int)$row['hits'] >= $maxHits) {
                return false;
            }

            $upd = $db->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE bucket_key = ?');
            $upd->execute([$key]);
            return true;
        } catch (\Throwable $e) {
            return true;
        }
    }
}
