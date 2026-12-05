<?php

namespace App\Support\Search;

use Illuminate\Database\Eloquent\Builder;

/**
 * Applies the bilingual keyword search to a ServiceProvider query.
 *
 * Matching runs in SQL against the pre-normalized `search_name` /
 * `search_text` columns of `service_providers` and of the provider's
 * category, so the directory is never loaded into PHP memory and the
 * existing pagination keeps working.
 *
 * Every keyword token (or one of its variants) must match at least one of:
 *   provider names, provider descriptions/addresses/phones,
 *   category names, category descriptions.
 *
 * Relevance (lower is better):
 *   1 exact provider name, 2 provider name starts with keyword,
 *   3 partial provider name, 4 category match, 5 description/address/phone.
 * Ties fall back to the normal `sort_order`, newest-first ordering.
 */
class ProviderSearch
{
    private const P_NAME = 'service_providers.search_name';
    private const P_TEXT = 'service_providers.search_text';
    private const C_NAME = 'search_cat.search_name';
    private const C_TEXT = 'search_cat.search_text';

    /**
     * @param  bool  $activeCategoriesOnly  public search excludes providers whose category is inactive
     * @return bool  false when the keyword is empty after normalization (caller returns no results)
     */
    public static function apply(Builder $query, string $keyword, bool $activeCategoriesOnly = true): bool
    {
        $normalized = SearchNormalizer::normalize($keyword);
        $tokens = SearchNormalizer::tokens($normalized);
        if ($tokens === []) {
            return false;
        }

        $tokenVariants = array_map([SearchNormalizer::class, 'tokenVariants'], $tokens);

        $query->join('categories as search_cat', 'search_cat.id', '=', 'service_providers.category_id')
            ->select('service_providers.*');

        if ($activeCategoriesOnly) {
            $query->where('search_cat.is_active', true);
        }

        // Filter: each token must appear somewhere.
        foreach ($tokenVariants as $variants) {
            [$sql, $bindings] = self::anyLike([self::P_NAME, self::P_TEXT, self::C_NAME, self::C_TEXT], $variants, '%', '%');
            $query->whereRaw($sql, $bindings);
        }

        // Relevance rank.
        $phraseVariants = count($tokens) === 1 ? $tokenVariants[0] : [$normalized];
        $sep = SearchNormalizer::NAME_SEPARATOR;

        $cases = [];
        $bindings = [];

        [$sql, $b] = self::anyLike([self::P_NAME], $phraseVariants, '%'.$sep, $sep.'%');
        $cases[] = "WHEN {$sql} THEN 1";
        array_push($bindings, ...$b);

        [$sql, $b] = self::anyLike([self::P_NAME], $phraseVariants, '%'.$sep, '%');
        $cases[] = "WHEN {$sql} THEN 2";
        array_push($bindings, ...$b);

        [$sql, $b] = self::allTokensLike([self::P_NAME], $tokenVariants);
        $cases[] = "WHEN {$sql} THEN 3";
        array_push($bindings, ...$b);

        [$sql, $b] = self::allTokensLike([self::C_NAME, self::C_TEXT], $tokenVariants);
        $cases[] = "WHEN {$sql} THEN 4";
        array_push($bindings, ...$b);

        $query->orderByRaw('CASE '.implode(' ', $cases).' ELSE 5 END', $bindings);

        return true;
    }

    /**
     * "(col1 LIKE ? ESCAPE '!' OR col2 LIKE ? ESCAPE '!' ...)" for every column × variant.
     *
     * @param  list<string>  $columns
     * @param  list<string>  $variants
     * @return array{0: string, 1: list<string>}
     */
    private static function anyLike(array $columns, array $variants, string $prefix, string $suffix): array
    {
        $parts = [];
        $bindings = [];
        foreach ($columns as $col) {
            foreach ($variants as $v) {
                $parts[] = "{$col} LIKE ? ESCAPE '!'";
                $bindings[] = $prefix.SearchNormalizer::escapeLike($v).$suffix;
            }
        }

        return ['('.implode(' OR ', $parts).')', $bindings];
    }

    /**
     * Every token (via any variant) appears in one of the columns.
     *
     * @param  list<string>  $columns
     * @param  list<list<string>>  $tokenVariants
     * @return array{0: string, 1: list<string>}
     */
    private static function allTokensLike(array $columns, array $tokenVariants): array
    {
        $parts = [];
        $bindings = [];
        foreach ($tokenVariants as $variants) {
            [$sql, $b] = self::anyLike($columns, $variants, '%', '%');
            $parts[] = $sql;
            array_push($bindings, ...$b);
        }

        return ['('.implode(' AND ', $parts).')', $bindings];
    }
}
