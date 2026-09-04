<?php

namespace Nawasara\Uptime\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Nawasara\Alerting\Facades\Alerter;
use Nawasara\Alerting\Models\AlertRule;
use Nawasara\Uptime\Models\UptimeMonitor;

/**
 * Memberitakan situs yang MATI.
 *
 * ## Kenapa ini sempat tidak ada
 *
 * Paket ini memang ada untuk memberi tahu bahwa sebuah situs mati — tetapi ia
 * hanya menyalin keadaan dari Uptime Kuma ke basis data, lalu berhenti di
 * sana. Statusnya benar di dasbor; tak ada yang membacanya dan berkata "ini
 * perlu ditangani". Sama persis dengan agen yang diam 45 hari: datanya ada,
 * pembacanya tidak.
 *
 * ## Dipisah dari SyncMonitorsJob dengan sengaja
 *
 * Kalau pemberitaannya ditanam di dalam sinkronisasi, ia ikut mati saat
 * sinkronisasinya mati — dan justru saat itulah keadaannya paling tidak
 * diketahui. Dipisah begini, kegagalan sinkronisasi tertangkap
 * `sync.job.failed.uptime`, sedangkan situs mati tertangkap di sini.
 *
 * ## Yang TIDAK diberitakan
 *
 * `pending` (2) dan `maintenance` (3) dilewati: yang pertama belum tentu mati,
 * yang kedua memang sengaja dimatikan. Memberitakan pemeliharaan terjadwal
 * adalah cara tercepat membuat orang berhenti membaca peringatan ini.
 *
 * Monitor yang tidak aktif juga dilewati — ia dimatikan oleh seseorang atas
 * kehendaknya sendiri.
 */
class CheckMonitorStatusJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 60;

    public function handle(): void
    {
        if (! class_exists(Alerter::class)) {
            return;
        }

        if (! config('nawasara-uptime.alerts.enabled', true)) {
            return;
        }

        $this->registerRules();

        $alerter = Alerter::class;
        $key = 'uptime.monitor.down';

        foreach (UptimeMonitor::query()->where('active', true)->get() as $monitor) {
            $target = (string) ($monitor->kuma_id ?: $monitor->id);

            if ((int) $monitor->current_status !== UptimeMonitor::STATUS_DOWN) {
                // Termasuk pending dan maintenance: keduanya bukan "mati", dan
                // memulihkan alert yang tidak menyala tidak berefek apa pun.
                $alerter::resolve($key, 'UptimeMonitor', $target);

                continue;
            }

            $alerter::fire($key, 'UptimeMonitor', $target, [
                'label' => $monitor->name,
                'alamat' => $monitor->url ?: $monitor->hostname,
                'pesan' => $monitor->current_msg,
                'terakhir_dicek' => $monitor->last_check_at?->toDateTimeString(),
                'uptime_24jam' => $monitor->uptime_1d !== null
                    ? round((float) $monitor->uptime_1d, 2).'%'
                    : null,
            ]);
        }
    }

    /**
     * Didaftarkan di job, bukan ServiceProvider — daftar aturan hanya hidup di
     * memori proses, dan pekerja antrean yang tak pernah mendaftarkannya akan
     * melempar UnknownAlertRule saat memulihkan.
     */
    protected function registerRules(): void
    {
        $alerter = Alerter::class;

        if ($alerter::hasRule('uptime.monitor.down')) {
            return;
        }

        $alerter::registerRule(AlertRule::make([
            'key' => 'uptime.monitor.down',
            'severity' => 'critical',
            'category' => 'ketersediaan',

            // Enam jam, bukan sehari: situs mati adalah keadaan yang menuntut
            // tindakan sekarang, dan pengingat berkala masih berguna selama ia
            // belum pulih. Tetapi bukan tiap jam — itu membuat satu situs yang
            // mati semalaman menenggelamkan yang lain.
            'cooldown_minutes' => (int) config('nawasara-uptime.alerts.cooldown_minutes', 360),
            'description' => 'Monitor Uptime Kuma melaporkan layanan mati',
            'subject_template' => '{context.label} MATI — {context.alamat}',
        ]));
    }
}
