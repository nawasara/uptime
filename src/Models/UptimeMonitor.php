<?php

namespace Nawasara\Uptime\Models;

use Illuminate\Database\Eloquent\Model;

class UptimeMonitor extends Model
{
    protected $table = 'nawasara_uptime_monitors';

    protected $guarded = [];

    protected $casts = [
        'active'         => 'boolean',
        'current_status' => 'integer',
        'current_ping'   => 'integer',
        'uptime_1d'      => 'float',
        'uptime_7d'      => 'float',
        'uptime_30d'     => 'float',
        'tags'           => 'array',
        'last_check_at'  => 'datetime',
        'synced_at'      => 'datetime',
    ];

    // Kuma status codes
    public const STATUS_DOWN        = 0;
    public const STATUS_UP          = 1;
    public const STATUS_PENDING     = 2;
    public const STATUS_MAINTENANCE = 3;

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function scopeDown($query)
    {
        return $query->where('active', true)->where('current_status', self::STATUS_DOWN);
    }

    public function statusLabel(): string
    {
        if (! $this->active) return 'Dijeda';
        return match ($this->current_status) {
            self::STATUS_UP          => 'Up',
            self::STATUS_DOWN        => 'Down',
            self::STATUS_MAINTENANCE => 'Maintenance',
            default                  => 'Pending',
        };
    }

    public function statusColor(): string
    {
        if (! $this->active) return 'neutral';
        return match ($this->current_status) {
            self::STATUS_UP          => 'success',
            self::STATUS_DOWN        => 'danger',
            self::STATUS_MAINTENANCE => 'warning',
            default                  => 'info',
        };
    }

    public function uptimeColor(float|null $pct): string
    {
        if ($pct === null) return 'neutral';
        if ($pct >= 99.0) return 'success';
        if ($pct >= 95.0) return 'warning';
        return 'danger';
    }

    /** Display URL — url field for HTTP, hostname:port for others. */
    public function displayTarget(): string
    {
        if ($this->url) return $this->url;
        if ($this->hostname) {
            return $this->port ? "{$this->hostname}:{$this->port}" : $this->hostname;
        }
        return '—';
    }

    public function typeIcon(): string
    {
        return match ($this->type) {
            'http', 'https'     => 'globe',
            'tcp'               => 'network',
            'ping'              => 'activity',
            'dns'               => 'server',
            'docker'            => 'box',
            'keyword'           => 'search',
            'push'              => 'arrow-up-right',
            default             => 'circle-dot',
        };
    }
}
