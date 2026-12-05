<?php

use App\Models\ServiceProvider;
use App\Support\Search\SearchNormalizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Additive: adds normalized, search-only columns used by the bilingual
 * keyword search and fills them from the existing bilingual data.
 * Existing columns and rows are not modified.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['service_providers', 'categories'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                if (! Schema::hasColumn($table, 'search_name')) {
                    $t->text('search_name')->nullable();
                }
                if (! Schema::hasColumn($table, 'search_text')) {
                    $t->text('search_text')->nullable();
                }
            });
        }

        // Backfill with the query builder (no model events, no timestamps touched).
        DB::table('categories')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $c) {
                DB::table('categories')->where('id', $c->id)->update([
                    'search_name' => SearchNormalizer::joinNames([$c->name_ar ?? null, $c->name_en ?? null, $c->name ?? null]),
                    'search_text' => SearchNormalizer::joinText([$c->description_ar ?? null, $c->description_en ?? null, $c->description ?? null]),
                ]);
            }
        });

        DB::table('service_providers')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $p) {
                $get = fn (string $f) => $p->{$f} ?? null;
                DB::table('service_providers')->where('id', $p->id)->update([
                    'search_name' => SearchNormalizer::joinNames(array_map($get, ServiceProvider::SEARCH_NAME_FIELDS)),
                    'search_text' => SearchNormalizer::joinText(array_map($get, ServiceProvider::SEARCH_TEXT_FIELDS)),
                ]);
            }
        });
    }

    public function down(): void
    {
        // Only drops the derived search columns added above.
        foreach (['service_providers', 'categories'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $drop = array_values(array_filter(['search_name', 'search_text'], fn ($c) => Schema::hasColumn($table, $c)));
                if ($drop !== []) {
                    $t->dropColumn($drop);
                }
            });
        }
    }
};
