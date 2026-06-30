<div>
    <x-slot name="breadcrumb">
        <livewire:nawasara-ui.shared-components.breadcrumb
            :items="[['label' => 'Monitoring', 'url' => '#'], ['label' => 'Uptime Monitor']]" />
    </x-slot>

    <x-nawasara-ui::page.container>
        {{-- Stat cards --}}
        <livewire:nawasara-uptime.monitor.section.stats />

        {{-- Main table (includes filter + refresh button) --}}
        <livewire:nawasara-uptime.monitor.section.table />

        {{-- Detail modal (mounted once, opened via event) --}}
        <livewire:nawasara-uptime.monitor.section.detail />
    </x-nawasara-ui::page.container>
</div>
