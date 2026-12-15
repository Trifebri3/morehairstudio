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

        $exists = DB::table('settings')->where('key', 'google_review_url')->exists();
        if (!$exists) {
            DB::table('settings')->insert([
                'key' => 'google_review_url',
                'value' => 'https://www.google.com/maps/search/?api=1&query=MORE+Hair+Studio+Bandung',
                'type' => 'string',
                'group' => 'general',
                'label' => 'Link Google Review MORE Hair Studio',
                'description' => 'Tautan langsung Google Review (misal https://g.page/r/.../review) yang otomatis disertakan dalam chat WhatsApp Terima Kasih setelah layanan selesai.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('settings')) {
            DB::table('settings')->where('key', 'google_review_url')->delete();
        }
    }
};
