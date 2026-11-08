<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_categories') && !Schema::hasColumn('service_categories', 'last_order_time')) {
            Schema::table('service_categories', function (Blueprint $table) {
                $table->string('last_order_time', 5)->nullable()->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('service_categories') && Schema::hasColumn('service_categories', 'last_order_time')) {
            Schema::table('service_categories', function (Blueprint $table) {
                $table->dropColumn('last_order_time');
            });
        }
    }
};

