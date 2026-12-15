<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_templates')) {
            $templates = DB::table('whatsapp_templates')->get();
            foreach ($templates as $tpl) {
                $body = (string) ($tpl->body ?? '');
                $updated = preg_replace('/\bAnda\b/', 'kamu', $body);
                if ($updated !== $body) {
                    DB::table('whatsapp_templates')
                        ->where('id', $tpl->id)
                        ->update(['body' => $updated, 'updated_at' => now()]);
                }
            }
        }

        if (Schema::hasTable('email_templates')) {
            $eTemplates = DB::table('email_templates')->get();
            foreach ($eTemplates as $et) {
                $changes = [];
                foreach (['subject', 'body', 'content'] as $col) {
                    if (property_exists($et, $col) && is_string($et->$col)) {
                        $replaced = preg_replace('/\bAnda\b/', 'kamu', $et->$col);
                        if ($replaced !== $et->$col) {
                            $changes[$col] = $replaced;
                        }
                    }
                }
                if (!empty($changes)) {
                    $changes['updated_at'] = now();
                    DB::table('email_templates')->where('id', $et->id)->update($changes);
                }
            }
        }
    }

    public function down(): void
    {
        // Keep updated friendly brand voice intact
    }
};
