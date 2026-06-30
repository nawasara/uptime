<?php

namespace Nawasara\Uptime\Livewire\Monitor;

use Livewire\Component;

/**
 * Page shell — thin orchestrator.
 * All data logic lives in Section/Stats, Section/Table, Section/Detail.
 */
class Index extends Component
{
    public function render()
    {
        return view('nawasara-uptime::livewire.pages.monitor.index')
            ->layout('nawasara-ui::components.layouts.app');
    }
}
