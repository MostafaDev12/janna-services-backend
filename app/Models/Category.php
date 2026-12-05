<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use App\Support\Search\SearchNormalizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory;
    use HasLocalizedFields;

    protected $fillable = [
        'name',
        'name_ar',
        'name_en',
        'slug',
        'description',
        'description_ar',
        'description_en',
        'icon',
        'image',
        'sort_order',
        'is_active',
    ];

    /** Normalized search columns are internal; never serialize them. */
    protected $hidden = ['search_name', 'search_text'];

    private static ?bool $hasSearchColumns = null;

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $category) {
            if (empty($category->slug)) {
                $category->slug = static::uniqueSlug($category->name, $category->id);
            }
            $category->fillSearchColumns();
        });
    }

    /** Recompute `search_name` / `search_text` from the bilingual columns. */
    public function fillSearchColumns(): void
    {
        static::$hasSearchColumns ??= Schema::hasColumn($this->getTable(), 'search_name');
        if (! static::$hasSearchColumns) {
            return;
        }

        $this->search_name = SearchNormalizer::joinNames([$this->name_ar, $this->name_en, $this->name]);
        $this->search_text = SearchNormalizer::joinText([$this->description_ar, $this->description_en, $this->description]);
    }

    public static function flushSearchColumnCache(): void
    {
        static::$hasSearchColumns = null;
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;
        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $slug = $base.'-'.$i++;
        }
        return $slug;
    }

    public function providers(): HasMany
    {
        return $this->hasMany(ServiceProvider::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/'.$this->image) : null;
    }

    public function getIconUrlAttribute(): ?string
    {
        return $this->icon ? asset('storage/'.$this->icon) : null;
    }

    public function scopeActive($query)
    {
        return $query->where($this->qualifyColumn('is_active'), true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy($this->qualifyColumn('sort_order'))->orderByDesc($this->qualifyColumn('id'));
    }
}
