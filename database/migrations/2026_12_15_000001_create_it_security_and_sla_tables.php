<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('security_events')) {
            Schema::create('security_events', function (Blueprint $table) {
                $table->id();
                $table->string('event_type', 64)->index(); // sqli_attempt, xss_attempt, path_probe, failed_login, lockout, unauthorized, rate_limited, server_error
                $table->string('severity', 20)->default('medium')->index(); // low, medium, high, critical
                $table->string('ip_address', 64)->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('method', 16)->nullable();
                $table->string('url', 500)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->unsignedSmallInteger('status_code')->nullable();
                $table->text('summary')->nullable();
                $table->json('payload')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (!Schema::hasTable('system_health_snapshots')) {
            Schema::create('system_health_snapshots', function (Blueprint $table) {
                $table->id();
                $table->string('status', 20)->default('healthy')->index(); // healthy, degraded, down
                $table->boolean('db_ok')->default(true);
                $table->float('db_latency_ms')->default(0);
                $table->boolean('cache_ok')->default(true);
                $table->float('cache_latency_ms')->default(0);
                $table->boolean('storage_ok')->default(true);
                $table->unsignedInteger('pending_jobs')->default(0);
                $table->unsignedInteger('failed_jobs')->default(0);
                $table->float('disk_free_gb')->nullable();
                $table->float('disk_used_pct')->nullable();
                $table->float('memory_usage_mb')->nullable();
                $table->unsignedInteger('errors_last_hour')->default(0);
                $table->json('details')->nullable();
                $table->timestamp('checked_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('system_health_snapshots');
        Schema::dropIfExists('security_events');
    }
};
