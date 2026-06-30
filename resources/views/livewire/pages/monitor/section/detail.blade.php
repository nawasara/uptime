<div>
    <x-nawasara-ui::modal id="uptime-monitor-detail" title="Detail Monitor" maxWidth="2xl">
        @if ($this->monitor)
            @php $m = $this->monitor; @endphp
            <div class="space-y-5">

                {{-- Header: nama + status --}}
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-neutral-900 dark:text-neutral-100">
                            {{ $m->name }}
                        </h3>
                        <p class="text-sm text-neutral-500 dark:text-neutral-400 break-all mt-0.5">
                            {{ $m->displayTarget() }}
                        </p>
                    </div>
                    <x-nawasara-ui::badge :color="$m->statusColor()" class="shrink-0">
                        {{ $m->statusLabel() }}
                    </x-nawasara-ui::badge>
                </div>

                {{-- Uptime stat cards --}}
                <div class="grid grid-cols-3 gap-3">
                    @foreach (['uptime_1d' => '24 Jam', 'uptime_7d' => '7 Hari', 'uptime_30d' => '30 Hari'] as $field => $label)
                        <div class="rounded-lg border border-neutral-200 dark:border-neutral-700 p-3 text-center">
                            <div class="text-xs text-neutral-500 dark:text-neutral-400 mb-1">{{ $label }}</div>
                            @if ($m->$field !== null)
                                <div class="text-xl font-bold {{ $m->uptimeColor($m->$field) === 'success' ? 'text-emerald-600 dark:text-emerald-400' : ($m->uptimeColor($m->$field) === 'warning' ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400') }}">
                                    {{ number_format($m->$field, 2) }}%
                                </div>
                            @else
                                <div class="text-xl font-bold text-neutral-300 dark:text-neutral-600">—</div>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- Info grid --}}
                <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                    <div>
                        <dt class="text-xs text-neutral-500 dark:text-neutral-400">Tipe</dt>
                        <dd class="text-neutral-800 dark:text-neutral-100 uppercase">{{ $m->type }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-neutral-500 dark:text-neutral-400">Interval</dt>
                        <dd class="text-neutral-800 dark:text-neutral-100">{{ $m->interval }}s</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-neutral-500 dark:text-neutral-400">Ping terakhir</dt>
                        <dd class="text-neutral-800 dark:text-neutral-100">
                            {{ $m->current_ping ? $m->current_ping . ' ms' : '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-neutral-500 dark:text-neutral-400">Cek terakhir</dt>
                        <dd class="text-neutral-800 dark:text-neutral-100">
                            {{ $m->last_check_at?->diffForHumans() ?? '—' }}
                        </dd>
                    </div>
                    @if ($m->current_msg)
                        <div class="col-span-2">
                            <dt class="text-xs text-neutral-500 dark:text-neutral-400">Pesan</dt>
                            <dd class="text-neutral-800 dark:text-neutral-100 text-xs break-all">{{ $m->current_msg }}</dd>
                        </div>
                    @endif
                    @if ($m->tags)
                        <div class="col-span-2">
                            <dt class="text-xs text-neutral-500 dark:text-neutral-400 mb-1">Tags</dt>
                            <dd class="flex flex-wrap gap-1">
                                @foreach ($m->tags as $tag)
                                    <span class="inline-block text-xs px-2 py-0.5 rounded-full text-white font-medium"
                                          style="background-color: {{ $tag['color'] ?? '#6b7280' }}">
                                        {{ $tag['name'] }}
                                    </span>
                                @endforeach
                            </dd>
                        </div>
                    @endif
                </dl>

                {{-- Sparkline: 24h heartbeat bars --}}
                @if (! empty($this->sparkline))
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-neutral-500 dark:text-neutral-400 mb-2">
                            Heartbeat 24 Jam Terakhir
                        </p>
                        <div class="flex items-end gap-0.5 h-8">
                            @foreach ($this->sparkline as $bar)
                                @php
                                    $color = match ($bar['status']) {
                                        1 => 'bg-emerald-500 dark:bg-emerald-400',
                                        0 => 'bg-rose-500 dark:bg-rose-400',
                                        3 => 'bg-amber-400 dark:bg-amber-300',
                                        default => 'bg-neutral-300 dark:bg-neutral-600',
                                    };
                                    $tooltip = ($bar['avg_ping'] ? $bar['avg_ping'] . 'ms' : '—')
                                        . ($bar['time'] ? ' · ' . $bar['time'] : '');
                                @endphp
                                <div
                                    class="flex-1 rounded-sm {{ $color }} transition-all duration-100"
                                    style="height: {{ $bar['status'] === 1 ? '100%' : ($bar['status'] === 0 ? '100%' : '60%') }}"
                                    title="{{ $tooltip }}">
                                </div>
                            @endforeach
                        </div>
                        <div class="flex justify-between text-[10px] text-neutral-400 dark:text-neutral-600 mt-1">
                            <span>24j lalu</span>
                            <span class="flex items-center gap-2">
                                <span class="flex items-center gap-1"><span class="inline-block size-2 rounded-sm bg-emerald-500"></span>Up</span>
                                <span class="flex items-center gap-1"><span class="inline-block size-2 rounded-sm bg-rose-500"></span>Down</span>
                                <span class="flex items-center gap-1"><span class="inline-block size-2 rounded-sm bg-neutral-300 dark:bg-neutral-600"></span>Pending</span>
                            </span>
                            <span>Sekarang</span>
                        </div>
                    </div>
                @elseif (empty($this->heartbeats))
                    <p class="text-xs text-neutral-400 dark:text-neutral-600 text-center py-2">
                        Belum ada data heartbeat.
                    </p>
                @endif

                {{-- Link ke Kuma --}}
                @if (config('nawasara-uptime.kuma_url'))
                    <div class="pt-1">
                        <a href="{{ rtrim(config('nawasara-uptime.kuma_url'), '/') }}/edit/{{ $m->kuma_id }}"
                           target="_blank" rel="noopener"
                           class="inline-flex items-center gap-1.5 text-xs text-emerald-600 dark:text-emerald-400 hover:underline">
                            <x-lucide-external-link class="size-3.5" />
                            Buka di Uptime Kuma
                        </a>
                    </div>
                @endif

            </div>
        @else
            <x-nawasara-ui::loading />
        @endif
    </x-nawasara-ui::modal>
</div>
