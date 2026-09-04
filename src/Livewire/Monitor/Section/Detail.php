<?php

namespace Nawasara\Uptime\Livewire\Monitor\Section;

use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Nawasara\Uptime\Models\UptimeMonitor;
use Nawasara\Uptime\Services\KumaReader;

/**
 * Detail modal — sparkline + uptime stats for one monitor.
 * Opened by Table dispatching 'uptime-open-detail' with the local row id.
 */
class Detail extends Component
{
    public ?int $monitorId = null;

    #[On('uptime-open-detail')]
    public function open(int $id): void
    {
        $this->monitorId = $id;
        unset($this->monitor, $this->heartbeats);
        $this->dispatch('modal-open:uptime-monitor-detail');
    }

    #[Computed]
    public function monitor(): ?UptimeMonitor
    {
        return $this->monitorId ? UptimeMonitor::find($this->monitorId) : null;
    }

    /**
     * Sparkline data: last 24h heartbeats from Kuma DB (live, not cache).
     * Returns list of {status, ping, time} objects.
     */
    #[Computed]
    public function heartbeats(): array
    {
        if (! $this->monitor) {
            return [];
        }

        $reader = app(KumaReader::class);
        try {
            $hours = (int) config('nawasara-uptime.sparkline_hours', 24);

            return $reader->heartbeatsForMonitor($this->monitor->kuma_id, $hours);
        } finally {
            $reader->purge();
        }
    }

    /**
     * Build sparkline bars for blade — groups heartbeats into N buckets.
     * Returns list of {status, count, avg_ping, label}.
     */
    #[Computed]
    public function sparkline(): array
    {
        $beats = $this->heartbeats;
        $total = count($beats);
        if ($total === 0) {
            return [];
        }

        $buckets = 60; // 60 bars = ~24min each for 24h window
        $size = max(1, (int) ceil($total / $buckets));
        $result = [];

        foreach (array_chunk($beats, $size) as $chunk) {
            $statuses = array_column($chunk, 'status');
            $pings = array_filter(array_column($chunk, 'ping'));

            // Worst status wins — if any down, bucket is down
            $status = in_array(0, $statuses, true) ? 0
                : (in_array(2, $statuses, true) ? 2 : 1);

            $result[] = [
                'status' => $status,
                'count' => count($chunk),
                'avg_ping' => count($pings) > 0 ? round(array_sum($pings) / count($pings)) : null,
                'time' => $chunk[0]->time ?? null,
            ];
        }

        return $result;
    }

    public function render()
    {
        return view('nawasara-uptime::livewire.pages.monitor.section.detail');
    }
}
