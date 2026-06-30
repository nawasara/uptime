<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nawasara_uptime_monitors', function (Blueprint $table) {
            $table->id();

            // Mirror of Kuma's monitor.id — stable across syncs.
            $table->unsignedInteger('kuma_id')->unique();

            $table->string('name');
            $table->string('type', 32)->default('http');
            $table->string('url')->nullable();
            $table->string('hostname')->nullable();
            $table->unsignedSmallInteger('port')->nullable();
            $table->unsignedSmallInteger('interval')->default(60);
            $table->boolean('active')->default(true);

            // Current status from latest heartbeat: 0=down, 1=up, 2=pending, 3=maintenance
            $table->tinyInteger('current_status')->nullable();
            $table->unsignedSmallInteger('current_ping')->nullable();
            $table->text('current_msg')->nullable();
            $table->timestamp('last_check_at')->nullable();

            // Pre-aggregated uptime percentages from stat_daily (nullable until first sync)
            $table->decimal('uptime_1d', 5, 2)->nullable();
            $table->decimal('uptime_7d', 5, 2)->nullable();
            $table->decimal('uptime_30d', 5, 2)->nullable();

            // Tags stored as JSON array of {name, color} for display — no FK needed.
            $table->json('tags')->nullable();

            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index('active');
            $table->index('current_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nawasara_uptime_monitors');
    }
};
