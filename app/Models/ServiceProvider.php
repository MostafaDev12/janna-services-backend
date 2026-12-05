<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use App\Rules\SafeExternalUrl;
use App\Support\Search\ProviderSearch;
use App\Support\Search\SearchNormalizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ServiceProvider extends Model
{
    use HasFactory;
    use HasLocalizedFields;

    protected $fillable = [
        'category_id',
        'name',
        'name_ar',
        'name_en',
        'slug',
        'description',
        'description_ar',
        'description_en',
        'short_description',
        'short_description_ar',
        'short_description_en',
        'phone',
        'whatsapp',
        'address',
        'address_ar',
        'address_en',
        'location_url',
        'menu_url',
        'working_hours',
        'working_hours_ar',
        'working_hours_en',
        'cover_image',
        'logo',
        'area_type',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    /** Normalized search columns are internal; never serialize them. */
    protected $hidden = ['search_name', 'search_text'];

    /** Fields searched (after normalization) by the keyword search. */
    public const SEARCH_NAME_FIELDS = ['name_ar', 'name_en', 'name'];

    public const SEARCH_TEXT_FIELDS = [
        'short_description_ar', 'short_description_en', 'short_description',
        'description_ar', 'description_en', 'description',
        'address_ar', 'address_en', 'address',
        'phone', 'whatsapp',
    ];

    private static ?bool $hasSearchColumns = null;

    protected $casts = [
        'is_featured' => 'boolean',
        'is_active'   => 'boolean',
        'sort_order'  => 'integer',
        'category_id' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $p) {
            if (empty($p->slug)) {
                $p->slug = static::uniqueSlug($p->name, $p->id);
            }
            $p->fillSearchColumns();
        });
    }

    /** Recompute `search_name` / `search_text` from the bilingual columns. */
    public function fillSearchColumns(): void
    {
        // Lets the code run safely before the search migration is applied.
        static::$hasSearchColumns ??= Schema::hasColumn($this->getTable(), 'search_name');
        if (! static::$hasSearchColumns) {
            return;
        }

        $this->search_name = SearchNormalizer::joinNames(array_map(fn ($f) => $this->getAttribute($f), self::SEARCH_NAME_FIELDS));
        $this->search_text = SearchNormalizer::joinText(array_map(fn ($f) => $this->getAttribute($f), self::SEARCH_TEXT_FIELDS));
    }

    /** Forget the cached column check (tests / after migrating). */
    public static function flushSearchColumnCache(): void
    {
        static::$hasSearchColumns = null;
    }

    /** Only http(s) links are ever exposed; anything else becomes null. */
    public function getSafeMenuUrlAttribute(): ?string
    {
        return SafeExternalUrl::sanitize($this->menu_url);
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base ?: 'provider';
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

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(ProviderMedia::class);
    }

    public function banners(): HasMany
    {
        return $this->hasMany(Banner::class, 'provider_id');
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        return $this->cover_image ? asset('storage/'.$this->cover_image) : null;
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? asset('storage/'.$this->logo) : null;
    }

    // Columns are table-qualified so the scopes stay unambiguous when the
    // keyword search joins the categories table.
    public function scopeActive($query)
    {
        return $query->where($this->qualifyColumn('is_active'), true);
    }

    public function scopeFeatured($query)
    {
        return $query->where($this->qualifyColumn('is_featured'), true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy($this->qualifyColumn('sort_order'))->orderByDesc($this->qualifyColumn('id'));
    }

    /**
     * Bilingual keyword search (see ProviderSearch). Adds relevance ordering;
     * chain ordered() afterwards as the tie-break. A keyword that is empty
     * after normalization matches nothing.
     */
    public function scopeSearchKeyword($query, ?string $keyword, bool $activeCategoriesOnly = true)
    {
        if (! ProviderSearch::apply($query, (string) $keyword, $activeCategoriesOnly)) {
            $query->whereRaw('0 = 1');
        }

        return $query;
    }
}
