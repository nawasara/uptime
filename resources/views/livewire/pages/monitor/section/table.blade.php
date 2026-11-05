<div>
    <x-nawasara-ui::page-header
        title="Uptime Monitor"
        description="Status semua layanan yang dipantau via Uptime Kuma."
        :count="$this->rows->total() . ' monitor'">

        <x-slot:actions>
            @if ($this->syncedAt)
                <span class="text-xs text-neutral-400 dark:text-neutral-500 hidden sm:inline">
                    Sync {{ $this->syncedAt }}
                </span>
            @endif

            @can('uptime.sync.execute')
                <x-nawasara-ui::icon-button
                    icon="refresh-cw"
                    tooltip="Sync sekarang"
                    wire:click="triggerSync"
                    wire:loading.attr="disabled" />
            @endcan

            @if (config('nawasara-uptime.kuma_url'))
                <x-nawasara-ui::button
                    color="neutral"
                    variant="outline"
                    tag="a"
                    href="{{ config('nawasara-uptime.kuma_url') }}"
                    target="_blank">
                    Buka Kuma
                </x-nawasara-ui::button>
            @endif
        </x-slot:actions>
    </x-nawasara-ui::page-header>

    {{-- Filter toolbar --}}
    <div class="flex flex-col md:flex-row md:items-center gap-2 mb-4">
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <x-nawasara-ui::filter-panel
                label="Filter"
                :state="['statusFilter' => $statusFilter]"
                :multiple="['statusFilter']"
                :labels="['statusFilter' => ['1' => 'Up', '0' => 'Down', '2' => 'Pending', 'paused' => 'Dijeda']]"
                :dimensions="['statusFilter' => 'Status']">
                <x-nawasara-ui::filter-group
                    label="Status"
                    model="statusFilter"
                    :items="['1' => 'Up', '0' => 'Down', '2' => 'Pending', 'paused' => 'Dijeda']"
                    icon="lucide-activity" />
            </x-nawasara-ui::filter-panel>
        </div>

        <x-nawasara-ui::search-input model="search" placeholder="Cari nama, URL, hostname..." />
    </div>

    <div wire:ignore data-filter-chips></div>

    {{-- Table --}}
    <x-nawasara-ui::table stickyLast :headers="['Nama', 'Tipe', 'Uptime 24h', 'Uptime 7d', 'Uptime 30d', 'Ping', 'Terakhir', '']">
        <x-slot:table>
            @forelse ($this->rows as $monitor)
                <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-700/40">
                    {{-- Name + target --}}
                    <td class="px-4 py-2.5">
                        <div class="text-sm font-medium text-neutral-800 dark:text-neutral-100 truncate max-w-[220px]">
                            {{ $monitor->name }}
                        </div>
                        <div class="text-xs text-neutral-400 dark:text-neutral-500 truncate max-w-[220px]">
                            {{ $monitor->displayTarget() }}
                        </div>
                        @if ($monitor->tags)
                            <div class="flex flex-wrap gap-1 mt-0.5">
                                @foreach ($monitor->tags as $tag)
                                    <span class="inline-block text-[10px] px-1.5 py-0.5 rounded-full text-white font-medium"
                                          style="background-color: {{ $tag['color'] ?? '#6b7280' }}">
                                        {{ $tag['name'] }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                        {{-- Status di bawah nama, bukan kolom sendiri: terlihat tanpa menggulir ke kanan. --}}
                        <div class="mt-1">
                            <x-nawasara-ui::badge :color="$monitor->statusColor()">
                                {{ $monitor->statusLabel() }}
                            </x-nawasara-ui::badge>
                        </div>
                    </td>

                    {{-- Type --}}
                    <td class="px-4 py-2.5">
                        <div class="flex items-center gap-1.5 text-xs text-neutral-500 dark:text-neutral-400 uppercase tracking-wide">
                            <x-dynamic-component :component="'lucide-' . $monitor->typeIcon()" class="size-3.5 shrink-0" />
                            {{ $monitor->type }}
                        </div>
                    </td>

                    {{-- Uptime columns --}}
                    @foreach (['uptime_1d' => '24h', 'uptime_7d' => '7d', 'uptime_30d' => '30d'] as $field => $label)
                        <td class="px-4 py-2.5 text-sm">
                            @if ($monitor->$field !== null)
                                <span class="font-semibold {{ $monitor->uptimeColor($monitor->$field) === 'success' ? 'text-emerald-600 dark:text-emerald-400' : ($monitor->uptimeColor($monitor->$field) === 'warning' ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400') }}">
                                    {{ number_format($monitor->$field, 1) }}%
                                </span>
                            @else
                                <span class="text-neutral-300 dark:text-neutral-600">—</span>
                            @endif
                        </td>
                    @endforeach

                    {{-- Ping --}}
                    <td class="px-4 py-2.5 text-sm text-neutral-600 dark:text-neutral-300 whitespace-nowrap">
                        {{ $monitor->current_ping ? $monitor->current_ping . ' ms' : '—' }}
                    </td>

                    {{-- Last check --}}
                    <td class="px-4 py-2.5 text-xs text-neutral-500 dark:text-neutral-400 whitespace-nowrap">
                        {{ $monitor->last_check_at?->diffForHumans() ?? '—' }}
                    </td>

                    {{-- Action --}}
                    <td class="px-4 py-2.5 text-right">
                        <x-nawasara-ui::icon-button
                            icon="eye"
                            tooltip="Detail"
                            placement="left"
                            wire:click="openDetail({{ $monitor->id }})" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-4 py-8">
                        <x-nawasara-ui::empty-state
                            inline
                            icon="lucide-heart-pulse"
                            title="Tidak ada monitor"
                            description="Belum ada data monitor. Tunggu sync pertama atau klik tombol refresh." />
                    </td>
                </tr>
            @endforelse
        </x-slot:table>
    </x-nawasara-ui::table>

    <div class="mt-4">
        {{ $this->rows->links() }}
    </div>
</div>
