<?php

namespace Nawasara\Uptime\Jobs;

use Nawasara\Sync\Jobs\AbstractSyncJob;
use Nawasara\Uptime\Models\UptimeMonitor;
use Nawasara\Uptime\Services\KumaReader;

/**
 * Pull monitor state from Kuma MySQL and upsert into the local cache table.
 *
 * Runs every minute (cheap read — local LAN MySQL, not an HTTP API).
 * Uptime percentages are derived from Kuma's pre-aggregated stat_daily table.
 */
class SyncMonitorsJob extends AbstractSyncJob
{
    public int $timeout = 60;

    protected function service(): string      { return 'uptime'; }
    protected function action(): string       { return 'sync_monitors'; }
    protected function targetType(): ?string  { return null; }
    protected function targetId(): ?string    { return null; }

    protected function execute(): array
    {
        $reader = app(KumaReader::class);

        try {
            $monitors = $reader->monitors();

            if ($monitors->isEmpty()) {
                return ['synced' => 0, 'created' => 0, 'updated' => 0];
            }

            $ids     = $monitors->pluck('id')->map(fn ($id) => (int) $id)->all();
            $uptime  = $reader->uptimeStats($ids, config('nawasara-uptime.uptime_windows', [1, 7, 30]));

            $created = 0;
            $updated = 0;

            foreach ($monitors as $m) {
                $id  = (int) $m->id;
                $u   = $uptime[$id] ?? [];

                $data = [
                    'name'           => $m->name,
                    'type'           => $m->type ?? 'http',
                    'url'            => $m->url ?? null,
                    'hostname'       => $m->hostname ?? null,
                    'port'           => $m->port ?? null,
                    'interval'       => $m->interval ?? 60,
                    'active'         => (bool) ($m->active ?? true),
                    'current_status' => isset($m->current_status) ? (int) $m->current_status : null,
                    'current_ping'   => isset($m->current_ping) ? (int) $m->current_ping : null,
                    'current_msg'    => $m->current_msg ?? null,
                    'last_check_at'  => $m->last_check_at ?? null,
                    'uptime_1d'      => $u['uptime_1d'] ?? null,
                    'uptime_7d'      => $u['uptime_7d'] ?? null,
                    'uptime_30d'     => $u['uptime_30d'] ?? null,
                    'tags'           => $m->tags instanceof \Illuminate\Support\Collection
                        ? $m->tags->map(fn ($t) => ['name' => $t->tag_name, 'color' => $t->tag_color])->values()->all()
                        : [],
                    'synced_at'      => now(),
                ];

                $existing = UptimeMonitor::where('kuma_id', $id)->first();
                if ($existing) {
                    $existing->fill($data)->save();
                    $updated++;
                } else {
                    UptimeMonitor::create(array_merge(['kuma_id' => $id], $data));
                    $created++;
                }
            }

            // Remove monitors that no longer exist in Kuma
            $kumaIds = $monitors->pluck('id')->map(fn ($id) => (int) $id)->all();
            UptimeMonitor::whereNotIn('kuma_id', $kumaIds)->delete();

            return ['synced' => count($monitors), 'created' => $created, 'updated' => $updated];
        } finally {
            $reader->purge();
        }
    }
}
