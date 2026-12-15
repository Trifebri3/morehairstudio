<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('visit_logs')) {
            Schema::table('visit_logs', function (Blueprint $table) {
                if (!Schema::hasColumn('visit_logs', 'visitor_id')) {
                    $table->string('visitor_id', 64)->nullable()->index()->after('user_id');
                }
                if (!Schema::hasColumn('visit_logs', 'session_id')) {
                    $table->string('session_id', 64)->nullable()->index()->after('visitor_id');
                }
                if (!Schema::hasColumn('visit_logs', 'consent_status')) {
                    $table->string('consent_status', 20)->default('pending')->index()->after('session_id');
                }
                if (!Schema::hasColumn('visit_logs', 'os')) {
                    $table->string('os', 64)->nullable()->after('device');
                }
                if (!Schema::hasColumn('visit_logs', 'country')) {
                    $table->string('country', 64)->nullable()->after('location');
                }
                if (!Schema::hasColumn('visit_logs', 'region')) {
                    $table->string('region', 100)->nullable()->after('country');
                }
                if (!Schema::hasColumn('visit_logs', 'city')) {
                    $table->string('city', 100)->nullable()->after('region');
                }
                if (!Schema::hasColumn('visit_logs', 'isp')) {
                    $table->string('isp', 150)->nullable()->after('city');
                }
                if (!Schema::hasColumn('visit_logs', 'latitude')) {
                    $table->decimal('latitude', 10, 7)->nullable()->after('isp');
                }
                if (!Schema::hasColumn('visit_logs', 'longitude')) {
                    $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
                }
                if (!Schema::hasColumn('visit_logs', 'location_source')) {
                    $table->string('location_source', 32)->nullable()->after('longitude');
                }
                if (!Schema::hasColumn('visit_logs', 'timezone')) {
                    $table->string('timezone', 64)->nullable()->after('location_source');
                }
                if (!Schema::hasColumn('visit_logs', 'language')) {
                    $table->string('language', 32)->nullable()->after('timezone');
                }
                if (!Schema::hasColumn('visit_logs', 'screen_resolution')) {
                    $table->string('screen_resolution', 32)->nullable()->after('language');
                }
                if (!Schema::hasColumn('visit_logs', 'viewport')) {
                    $table->string('viewport', 32)->nullable()->after('screen_resolution');
                }
                if (!Schema::hasColumn('visit_logs', 'utm_source')) {
                    $table->string('utm_source', 100)->nullable()->after('source_channel');
                }
                if (!Schema::hasColumn('visit_logs', 'utm_medium')) {
                    $table->string('utm_medium', 100)->nullable()->after('utm_source');
                }
                if (!Schema::hasColumn('visit_logs', 'utm_campaign')) {
                    $table->string('utm_campaign', 150)->nullable()->after('utm_medium');
                }
                if (!Schema::hasColumn('visit_logs', 'metadata')) {
                    $table->json('metadata')->nullable()->after('utm_campaign');
                }
            });
        }

        if (!Schema::hasTable('customer_telemetry_events')) {
            Schema::create('customer_telemetry_events', function (Blueprint $table) {
                $table->id();
                $table->string('visitor_id', 64)->nullable()->index();
                $table->string('session_id', 64)->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('consent_status', 20)->default('accepted')->index();
                $table->string('event_name', 64)->index(); // consent_accepted, consent_declined, page_metadata, page_exit, click_cta, scroll_milestone, outbound_click, booking_step
                $table->string('page_url', 500)->nullable();
                $table->string('element_label', 255)->nullable();
                $table->unsignedInteger('duration_seconds')->nullable();
                $table->unsignedTinyInteger('scroll_percent')->nullable();
                $table->string('ip_address', 64)->nullable()->index();
                $table->string('location', 255)->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->string('device', 32)->nullable();
                $table->string('os', 64)->nullable();
                $table->string('browser', 64)->nullable();
                $table->string('source_channel', 64)->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_telemetry_events');

        if (Schema::hasTable('visit_logs')) {
            $cols = [
                'visitor_id', 'session_id', 'consent_status', 'os',
                'country', 'region', 'city', 'isp', 'latitude', 'longitude',
                'location_source', 'timezone', 'language', 'screen_resolution',
                'viewport', 'utm_source', 'utm_medium', 'utm_campaign', 'metadata',
            ];
            Schema::table('visit_logs', function (Blueprint $table) use ($cols) {
                foreach ($cols as $col) {
                    if (Schema::hasColumn('visit_logs', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
