<?php

namespace Nawasara\Uptime\Livewire\Monitor\Section;

use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Nawasara\Uptime\Jobs\SyncMonitorsJob;
use Nawasara\Uptime\Models\UptimeMonitor;

class Table extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    /** @var array<int,string> */
    #[Url]
    public array $statusFilter = [];

    #[Url]
    public string $tagFilter = '';

    public int $perPage = 30;

    public function updated($property): void
    {
        if (in_array($property, ['search', 'statusFilter', 'tagFilter'], true)) {
            $this->resetPage();
        }
    }

    public function triggerSync(): void
    {
        $this->authorize('uptime.sync.execute');
        SyncMonitorsJob::dispatch(triggerSource: 'manual');
        $this->dispatch('toast', ['type' => 'info', 'message' => 'Sync dijadwalkan.']);
    }

    public function openDetail(int $id): void
    {
        $this->dispatch('uptime-open-detail', id: $id);
    }

    #[Computed]
    public function rows()
    {
        return UptimeMonitor::query()
            ->when($this->search !== '', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('name', 'like', "%{$this->search}%")
                        ->orWhere('url', 'like', "%{$this->search}%")
                        ->orWhere('hostname', 'like', "%{$this->search}%");
                });
            })
            ->when(! empty($this->statusFilter), function ($q) {
                // 'paused' is a virtual status (active=false), handle separately
                if (in_array('paused', $this->statusFilter, true)) {
                    $codes = array_filter($this->statusFilter, fn ($s) => $s !== 'paused');
                    $q->where(function ($sub) use ($codes) {
                        if (! empty($codes)) {
                            $sub->whereIn('current_status', $codes);
                        }
                        $sub->orWhere('active', false);
                    });
                } else {
                    $q->where('active', true)->whereIn('current_status', $this->statusFilter);
                }
            })
            ->when($this->tagFilter !== '', function ($q) {
                // tags stored as JSON — use JSON_CONTAINS for MySQL
                $q->whereRaw("JSON_CONTAINS(tags, JSON_ARRAY(JSON_OBJECT('name', ?)))", [$this->tagFilter]);
            })
            ->orderByRaw('CASE WHEN active = 0 THEN 99 ELSE COALESCE(current_status, 2) END ASC')
            ->orderBy('name')
            ->paginate($this->perPage);
    }

    #[Computed]
    public function syncedAt(): ?string
    {
        $latest = UptimeMonitor::max('synced_at');

        return $latest ? Carbon::parse($latest)->diffForHumans() : null;
    }

    #[Computed]
    public function totalDown(): int
    {
        return UptimeMonitor::down()->count();
    }

    public function render()
    {
        return view('nawasara-uptime::livewire.pages.monitor.section.table');
    }
}
