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

        $officialUrl = 'https://search.google.com/local/writereview?placeid=ChIJF7KrIrnnaC4RuO5ePlOuOaE';

        $exists = DB::table('settings')->where('key', 'google_review_url')->exists();
        if ($exists) {
            DB::table('settings')
                ->where('key', 'google_review_url')
                ->update([
                    'value' => $officialUrl,
                    'updated_at' => now(),
                ]);
        } else {
            DB::table('settings')->insert([
                'key' => 'google_review_url',
                'value' => $officialUrl,
                'type' => 'string',
                'group' => 'general',
                'label' => 'Link Google Review MORE Hair Studio',
                'description' => 'Tautan langsung Google Review resmi (otomatis dibuka lewat short link /googlereview).',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Keep configured setting intact
    }
};
