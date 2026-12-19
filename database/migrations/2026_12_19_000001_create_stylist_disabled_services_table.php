<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stylist_disabled_services')) {
            Schema::create('stylist_disabled_services', function (Blueprint $table) {
                $table->id();
                $table->foreignId('stylist_id')->constrained('stylists')->cascadeOnDelete();
                $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['stylist_id', 'service_id'], 'stylist_disabled_services_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stylist_disabled_services');
    }
};
