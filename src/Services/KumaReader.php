<?php

namespace Nawasara\Uptime\Services;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Collection;
use Nawasara\DatabaseMonitor\Services\MysqlConnection;

/**
 * Read-only queries against the Uptime Kuma MySQL database.
 *
 * Reuses the existing MysqlConnection from nawasara/database-monitor —
 * same Vault credentials (kmf-db has GRANT SELECT ON *.*), same connection
 * lifecycle (register runtime, purge after use). Queries are prefixed with
 * the Kuma database name so they run cross-database without switching
 * the default connection.
 *
 * Schema target: Uptime Kuma 2.0.0-beta.3 (MySQL).
 * stat_daily / stat_hourly / stat_minutely are pre-aggregated by Kuma —
 * we use these instead of scanning raw heartbeats for uptime percentages.
 */
class KumaReader
{
    private string $db;

    public function __construct(private readonly MysqlConnection $connection)
    {
        $this->db = config('nawasara-uptime.kuma_database', 'terraform_uptime_kuma');
    }

    private function conn(): ConnectionInterface
    {
        return $this->connection->connection();
    }

    private function t(string $table): string
    {
        return "`{$this->db}`.`{$table}`";
    }

    // -------------------------------------------------------------------------
    // Monitor list
    // -------------------------------------------------------------------------

    /**
     * All active monitors with their current status (from latest heartbeat)
     * and tag list. Returns a Collection of stdClass objects.
     */
    public function monitors(): Collection
    {
        $rows = $this->conn()->select(<<<SQL
            SELECT
                m.id,
                m.name,
                m.type,
                m.url,
                m.hostname,
                m.port,
                m.interval,
                m.active,
                m.parent,
                -- Latest heartbeat status
                hb.status      AS current_status,
                hb.ping        AS current_ping,
                hb.msg         AS current_msg,
                hb.time        AS last_check_at
            FROM {$this->t('monitor')} m
            LEFT JOIN {$this->t('heartbeat')} hb
                ON hb.id = (
                    SELECT id FROM {$this->t('heartbeat')} h2
                    WHERE h2.monitor_id = m.id
                    ORDER BY h2.time DESC
                    LIMIT 1
                )
            WHERE m.active = 1
            ORDER BY m.name ASC
        SQL);

        $monitors = collect($rows);

        // Attach tags in one batch query
        $ids = $monitors->pluck('id')->all();
        if (! empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $tags = $this->conn()->select(<<<SQL
                SELECT mt.monitor_id, t.name AS tag_name, t.color AS tag_color
                FROM {$this->t('monitor_tag')} mt
                JOIN {$this->t('tag')} t ON t.id = mt.tag_id
                WHERE mt.monitor_id IN ($placeholders)
            SQL, $ids);

            $tagMap = collect($tags)->groupBy('monitor_id');
            $monitors = $monitors->map(function ($m) use ($tagMap) {
                $m->tags = $tagMap->get($m->id, collect())->values();

                return $m;
            });
        } else {
            $monitors = $monitors->map(function ($m) {
                $m->tags = collect();

                return $m;
            });
        }

        return $monitors;
    }

    // -------------------------------------------------------------------------
    // Uptime statistics (from pre-aggregated stat_daily)
    // -------------------------------------------------------------------------

    /**
     * Uptime percentage for each monitor over the given windows (days).
     * Returns [monitor_id => ['uptime_1d' => 99.5, 'uptime_7d' => 98.2, 'uptime_30d' => 97.1]].
     *
     * Uses stat_daily (pre-aggregated by Kuma 2.x) — much faster than
     * scanning raw heartbeat table for uptime calculation.
     *
     * @param  list<int>  $monitorIds
     * @param  list<int>  $windows  Days: [1, 7, 30]
     * @return array<int, array<string, float|null>>
     */
    public function uptimeStats(array $monitorIds, array $windows = [1, 7, 30]): array
    {
        if (empty($monitorIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($monitorIds), '?'));
        $maxDays = max($windows);
        $since = now()->subDays($maxDays)->startOfDay()->timestamp;

        $rows = $this->conn()->select(<<<SQL
            SELECT monitor_id, timestamp, up, down
            FROM {$this->t('stat_daily')}
            WHERE monitor_id IN ($placeholders)
              AND timestamp >= ?
            ORDER BY monitor_id, timestamp ASC
        SQL, [...$monitorIds, $since]);

        // Group by monitor_id and calculate per-window
        $grouped = collect($rows)->groupBy('monitor_id');
        $result = [];

        foreach ($monitorIds as $id) {
            $stats = $grouped->get($id, collect());
            $entry = [];

            foreach ($windows as $days) {
                $cutoff = now()->subDays($days)->startOfDay()->timestamp;
                $window = $stats->filter(fn ($r) => $r->timestamp >= $cutoff);
                $totalUp = $window->sum('up');
                $totalDown = $window->sum('down');
                $total = $totalUp + $totalDown;

                $entry["uptime_{$days}d"] = $total > 0
                    ? round(($totalUp / $total) * 100, 2)
                    : null;
            }

            $result[$id] = $entry;
        }

        return $result;
    }

    // -------------------------------------------------------------------------
    // Heartbeat sparkline (raw heartbeat for 24h chart)
    // -------------------------------------------------------------------------

    /**
     * Recent heartbeats for sparkline display.
     * Returns [monitor_id => list<stdClass{status, ping, time}>].
     *
     * @param  list<int>  $monitorIds
     * @param  int  $hours  How many hours back to fetch
     * @return array<int, list<object>>
     */
    public function heartbeats(array $monitorIds, int $hours = 24): array
    {
        if (empty($monitorIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($monitorIds), '?'));
        $since = now()->subHours($hours)->toDateTimeString();

        $rows = $this->conn()->select(<<<SQL
            SELECT monitor_id, status, ping, msg, time
            FROM {$this->t('heartbeat')}
            WHERE monitor_id IN ($placeholders)
              AND time >= ?
            ORDER BY monitor_id ASC, time ASC
        SQL, [...$monitorIds, $since]);

        return collect($rows)->groupBy('monitor_id')
            ->map(fn ($g) => $g->values()->all())
            ->all();
    }

    /**
     * Heartbeats for a single monitor (detail modal sparkline).
     *
     * @return list<object>
     */
    public function heartbeatsForMonitor(int $monitorId, int $hours = 24): array
    {
        $since = now()->subHours($hours)->toDateTimeString();

        return $this->conn()->select(<<<SQL
            SELECT status, ping, msg, time
            FROM {$this->t('heartbeat')}
            WHERE monitor_id = ?
              AND time >= ?
            ORDER BY time ASC
        SQL, [$monitorId, $since]);
    }

    // -------------------------------------------------------------------------
    // Single monitor detail
    // -------------------------------------------------------------------------

    public function monitor(int $id): ?object
    {
        return $this->conn()->selectOne(<<<SQL
            SELECT
                m.id, m.name, m.type, m.url, m.hostname, m.port,
                m.interval, m.active, m.description,
                hb.status   AS current_status,
                hb.ping     AS current_ping,
                hb.msg      AS current_msg,
                hb.time     AS last_check_at
            FROM {$this->t('monitor')} m
            LEFT JOIN {$this->t('heartbeat')} hb
                ON hb.id = (
                    SELECT id FROM {$this->t('heartbeat')} h2
                    WHERE h2.monitor_id = m.id
                    ORDER BY h2.time DESC
                    LIMIT 1
                )
            WHERE m.id = ?
        SQL, [$id]);
    }

    // -------------------------------------------------------------------------
    // Summary counts (for stat cards)
    // -------------------------------------------------------------------------

    /**
     * Returns [total, up, down, pending, paused] counts.
     */
    public function summary(): array
    {
        // Get current status per active monitor via latest heartbeat
        $rows = $this->conn()->select(<<<SQL
            SELECT
                m.id,
                m.active,
                (
                    SELECT status FROM {$this->t('heartbeat')} h2
                    WHERE h2.monitor_id = m.id
                    ORDER BY h2.time DESC
                    LIMIT 1
                ) AS current_status
            FROM {$this->t('monitor')} m
        SQL);

        $total = count($rows);
        $paused = 0;
        $up = 0;
        $down = 0;
        $pending = 0;

        foreach ($rows as $r) {
            if (! $r->active) {
                $paused++;

                continue;
            }
            match ((int) ($r->current_status ?? 2)) {
                1 => $up++,
                0 => $down++,
                default => $pending++,
            };
        }

        return compact('total', 'up', 'down', 'pending', 'paused');
    }

    public function purge(): void
    {
        $this->connection->purge();
    }
}
