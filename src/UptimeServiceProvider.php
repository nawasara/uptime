<?php

namespace Nawasara\Uptime;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Nawasara\DatabaseMonitor\Services\MysqlConnection;
use Nawasara\Uptime\Jobs\CheckMonitorStatusJob;
use Nawasara\Uptime\Jobs\SyncMonitorsJob;
use Nawasara\Uptime\Services\KumaReader;
use Symfony\Component\Finder\Finder;

class UptimeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'nawasara-uptime');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if (is_dir(__DIR__.'/../resources/views/components')) {
            Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'nawasara-uptime');
        }

        $this->registerLivewire();
        $this->registerSchedule();
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/nawasara-uptime.php', 'nawasara-uptime');

        // KumaReader depends on MysqlConnection from nawasara/database-monitor.
        // Singleton so the runtime connection config is registered only once per process.
        $this->app->singleton(KumaReader::class, fn ($app) => new KumaReader(
            $app->make(MysqlConnection::class),
        ));
    }

    protected function registerSchedule(): void
    {
        $this->app->booted(function () {
            if (! $this->app->runningInConsole()) {
                return;
            }
            if (! config('nawasara-uptime.scheduler.enabled', true)) {
                return;
            }

            $interval = max(1, (int) config('nawasara-uptime.sync_interval', 1));
            $schedule = $this->app->make(Schedule::class);

            $schedule->call(fn () => SyncMonitorsJob::dispatch(triggerSource: 'scheduled'))
                ->name('nawasara-uptime:sync-monitors')
                ->cron("*/{$interval} * * * *")
                ->withoutOverlapping(5);

            // Memberitakan situs yang mati — dipisah dari sinkronisasi dengan
            // sengaja. Ditanam di dalamnya, ia ikut mati saat sinkronisasi
            // mati, justru ketika keadaan paling tidak diketahui.
            $schedule->call(fn () => CheckMonitorStatusJob::dispatch())
                ->name('nawasara-uptime:check-monitor-status')
                ->everyFiveMinutes()
                ->withoutOverlapping(5);
        });
    }

    protected function registerLivewire(): void
    {
        $namespace = 'Nawasara\\Uptime\\Livewire';
        $basePath = __DIR__.'/Livewire';

        if (! is_dir($basePath)) {
            return;
        }

        $finder = new Finder;
        $finder->files()->in($basePath)->name('*.php');

        foreach ($finder as $file) {
            $relativePath = str_replace('/', '\\', $file->getRelativePathname());
            $class = $namespace.'\\'.Str::beforeLast($relativePath, '.php');

            if (class_exists($class)) {
                $alias = 'nawasara-uptime.'.
                    Str::of($relativePath)
                        ->replace('.php', '')
                        ->replace('\\', '.')
                        ->replace('/', '.')
                        ->explode('.')
                        ->map(fn ($s) => Str::kebab($s))
                        ->join('.');

                Livewire::component($alias, $class);
            }
        }
    }
}
