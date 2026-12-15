<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        $exists = DB::table('settings')->where('key', 'it_alert_email')->exists();
        if (!$exists) {
            DB::table('settings')->insert([
                'key' => 'it_alert_email',
                'value' => 'trygaming303@gmail.com',
                'type' => 'string',
                'group' => 'general',
                'label' => 'Email Laporan Harian IT & Alert Insiden',
                'description' => 'Alamat email tujuan otomatis untuk Laporan Harian Sistem (21:30 WIB) dan Alert Insiden Real-Time dari Dashboard IT.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Keep setting intact
    }
};
