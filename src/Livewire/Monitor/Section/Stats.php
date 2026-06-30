<?php

namespace Nawasara\Uptime\Livewire\Monitor\Section;

use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Nawasara\Uptime\Models\UptimeMonitor;

/**
 * Stat cards — total / up / down / pending / paused counts from local cache.
 * Refreshes when the table fires 'uptime-stats-refresh'.
 */
class Stats extends Component
{
    #[On('uptime-stats-refresh')]
    public function refresh(): void
    {
        unset($this->summary);
    }

    #[Computed]
    public function summary(): array
    {
        $all     = UptimeMonitor::all();
        $active  = $all->where('active', true);
        $paused  = $all->where('active', false)->count();

        return [
            'total'   => $all->count(),
            'up'      => $active->where('current_status', UptimeMonitor::STATUS_UP)->count(),
            'down'    => $active->where('current_status', UptimeMonitor::STATUS_DOWN)->count(),
            'pending' => $active->whereIn('current_status', [UptimeMonitor::STATUS_PENDING, null])->count(),
            'paused'  => $paused,
        ];
    }

    public function render()
    {
        return view('nawasara-uptime::livewire.pages.monitor.section.stats');
    }
}
