<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\ServiceProvider;
use Illuminate\Console\Command;

/**
 * Recomputes the normalized `search_name` / `search_text` columns.
 * Models keep them up to date on save; run this only after bulk changes made
 * outside Eloquent (SQL imports, phpMyAdmin edits).
 */
class RebuildSearchIndex extends Command
{
    protected $signature = 'search:rebuild';

    protected $description = 'Rebuild normalized search columns for providers and categories';

    public function handle(): int
    {
        Category::flushSearchColumnCache();
        ServiceProvider::flushSearchColumnCache();

        $counts = ['categories' => 0, 'providers' => 0];

        Category::query()->orderBy('id')->chunkById(200, function ($rows) use (&$counts) {
            foreach ($rows as $c) {
                $c->fillSearchColumns();
                $c->timestamps = false;
                $c->saveQuietly();
                $counts['categories']++;
            }
        });

        ServiceProvider::query()->orderBy('id')->chunkById(200, function ($rows) use (&$counts) {
            foreach ($rows as $p) {
                $p->fillSearchColumns();
                $p->timestamps = false;
                $p->saveQuietly();
                $counts['providers']++;
            }
        });

        $this->info("Rebuilt search columns: {$counts['categories']} categories, {$counts['providers']} providers.");

        return self::SUCCESS;
    }
}
