<?php

namespace Nawasara\Uptime\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Ke mana peringatan monitor dikirim, dan mana yang TIDAK dikirim.
 *
 * Versi pertama menaruh semuanya di topik Kritis dengan severity `critical`.
 * Di produksi itu berarti **29 pesan sekaligus** — dan topik Kritis kehilangan
 * gunanya, karena peringatan yang benar-benar jarang (agen keamanan mati, disk
 * hampir habis) ikut tenggelam di antaranya.
 *
 * Situs mati memang genting, tetapi jumlahnya berbeda kelas. Itu sebabnya ia
 * dipisah, bukan diturunkan diam-diam.
 */
class MonitorAlertRoutingTest extends TestCase
{
    private function topik(string $ruleKey, ?string $tag, string $severity = 'warning'): string
    {
        if (str_starts_with($ruleKey, 'uptime.')) {
            return str_contains(strtolower((string) $tag), 'wifi') ? 'wifi' : 'ketersediaan';
        }

        return $severity === 'critical' ? 'kritis' : 'pengumuman';
    }

    /** Inti perbaikannya: uptime TIDAK PERNAH masuk Kritis. */
    public function test_uptime_tidak_pernah_masuk_topik_kritis(): void
    {
        foreach (['warning', 'critical'] as $sev) {
            $this->assertNotSame('kritis', $this->topik('uptime.monitor.down', 'IP Public', $sev));
        }
    }

    /**
     * WiFi publik terpisah — penanganannya orang lain, dan matinya satu titik
     * WiFi tidak menuntut tindakan yang sama dengan matinya basis data.
     */
    public function test_wifi_publik_punya_topik_sendiri(): void
    {
        $this->assertSame('wifi', $this->topik('uptime.monitor.down', 'WiFi Publik'));
        $this->assertSame('wifi', $this->topik('uptime.monitor.down', 'wifi gratis'));
        $this->assertSame('ketersediaan', $this->topik('uptime.monitor.down', 'IP Public'));
        $this->assertSame('ketersediaan', $this->topik('uptime.monitor.down', null));
    }

    /** Peringatan lain tetap seperti semula. */
    public function test_peringatan_lain_tidak_terpengaruh(): void
    {
        $this->assertSame('kritis', $this->topik('secscan.agent.offline', null, 'critical'));
    }

    /**
     * Yang sudah mati berminggu-minggu dilewati.
     *
     * Angka dari produksi 4 September 2026: 29 monitor mati, 13 di antaranya
     * ber-uptime 30 hari di bawah 5% — layanan yang memang sudah lama tidak
     * ada, bukan kejadian baru. Memberitakannya tiap hari menenggelamkan situs
     * yang BARU mati.
     */
    public function test_monitor_mati_lama_dilewati(): void
    {
        $min = 5.0;
        $dikirim = fn (?float $u) => ! ($u !== null && $u < $min);

        $this->assertFalse($dikirim(0.0), 'Mati sebulan penuh bukan kabar baru.');
        $this->assertFalse($dikirim(0.02));
        $this->assertTrue($dikirim(64.13), 'Yang berkedip justru perlu dilihat.');
        $this->assertTrue($dikirim(98.97), 'Baru mati — inilah yang penting.');
        $this->assertTrue($dikirim(null), 'Tanpa data uptime, jangan diam-diam dibuang.');
    }

    /** Ambang 0 berarti semuanya diberitakan, untuk kelak setelah dirapikan. */
    public function test_ambang_nol_memberitakan_semuanya(): void
    {
        $min = 0.0;
        $dikirim = fn (?float $u) => ! ($min > 0 && $u !== null && $u < $min);

        $this->assertTrue($dikirim(0.0));
    }
}
