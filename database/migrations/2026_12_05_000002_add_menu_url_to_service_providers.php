<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive: optional external menu link per provider. Existing rows get NULL.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('service_providers', 'menu_url')) {
            return;
        }

        Schema::table('service_providers', function (Blueprint $table) {
            $table->string('menu_url', 2048)->nullable()->after('location_url');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('service_providers', 'menu_url')) {
            Schema::table('service_providers', function (Blueprint $table) {
                $table->dropColumn('menu_url');
            });
        }
    }
};
