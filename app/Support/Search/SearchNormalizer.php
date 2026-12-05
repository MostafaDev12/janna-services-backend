<?php

namespace App\Support\Search;

/**
 * Bilingual (Arabic / English) text normalization for directory search.
 *
 * The same normalize() is applied to the stored `search_*` columns (when a
 * provider or category is saved) and to the user's keyword, so a plain
 * `LIKE` comparison in SQL is enough to match:
 *
 *   - Arabic diacritics (tashkeel) and Tatweel are removed.
 *   - Alef variants  أ إ آ ٱ  → ا
 *   - ى → ي,  ة → ه,  ؤ → و,  ئ → ي  (common spelling variants)
 *   - Persian letters  ک → ك,  ی → ي
 *   - Arabic-Indic (٠-٩) and Persian (۰-۹) digits → 0-9
 *   - Lower-case (English), whitespace collapsed and trimmed.
 *
 * This keeps the logic in PHP, independent of the MySQL/MariaDB version and
 * collation installed on the server.
 */
class SearchNormalizer
{
    /** Separates individual names inside a stored `search_name` column. */
    public const NAME_SEPARATOR = '|';

    /** Minimum length of a stem produced by keywordVariants(). */
    private const MIN_STEM = 3;

    private const CHAR_MAP = [
        // Alef variants
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
        // Yaa / Alef maqsura, Taa marbuta, hamza carriers
        'ى' => 'ي', 'ة' => 'ه', 'ؤ' => 'و', 'ئ' => 'ي',
        // Persian / Urdu letters often typed on Persian keyboards
        'ک' => 'ك', 'ی' => 'ي', 'ھ' => 'ه',
        // Arabic-Indic digits
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        // Persian (extended Arabic-Indic) digits
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        // Arabic punctuation that should behave like separators
        '،' => ' ', '؛' => ' ', '؟' => ' ',
        // Our own name separator must never appear inside a value or keyword
        self::NAME_SEPARATOR => ' ',
    ];

    /**
     * Curated, conservative synonyms (normalized form). Each group is a set of
     * terms that mean the same thing in a directory context. Only exact
     * normalized tokens trigger a group — there is no fuzzy matching.
     */
    private const SYNONYM_GROUPS = [
        ['pharmacy', 'pharmacies', 'صيدليه', 'صيدليات'],
        ['restaurant', 'restaurants', 'مطعم', 'مطاعم'],
        ['cafe', 'cafes', 'coffee', 'كافيه', 'كافيهات', 'مقهي', 'قهوه'],
        ['clinic', 'clinics', 'عياده', 'عيادات'],
        ['hospital', 'hospitals', 'مستشفي', 'مستشفيات'],
        ['supermarket', 'supermarkets', 'grocery', 'سوبرماركت', 'سوبر ماركت', 'بقاله'],
        ['maintenance', 'صيانه'],
        ['cleaning', 'تنظيف'],
        ['bakery', 'bakeries', 'مخبز', 'مخابز', 'فرن', 'افران'],
        ['laundry', 'مغسله', 'مكوجي'],
    ];

    public static function normalize(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        // Diacritics (U+064B–U+065F, superscript alef U+0670, Quranic marks)
        // and Tatweel (U+0640).
        $value = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}\x{0640}]/u', '', $value) ?? $value;

        $value = strtr($value, self::CHAR_MAP);
        $value = mb_strtolower($value, 'UTF-8');

        // Collapse every kind of whitespace (incl. NBSP / zero-width joiners).
        $value = preg_replace('/[\s\x{00A0}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u', ' ', $value) ?? $value;

        return trim($value);
    }

    /**
     * Build the value stored in a `search_name` column: each normalized name is
     * wrapped in separators ("|name one|name two|") so SQL can tell an exact
     * name ("%|kw|%") and a name prefix ("%|kw%") apart from a partial match.
     */
    public static function joinNames(iterable $names): ?string
    {
        $parts = [];
        foreach ($names as $name) {
            $n = self::normalize(is_string($name) ? $name : null);
            if ($n !== '' && ! in_array($n, $parts, true)) {
                $parts[] = $n;
            }
        }

        return $parts === [] ? null : self::NAME_SEPARATOR.implode(self::NAME_SEPARATOR, $parts).self::NAME_SEPARATOR;
    }

    /** Build the value stored in a free-text `search_text` column. */
    public static function joinText(iterable $values): ?string
    {
        $parts = [];
        foreach ($values as $value) {
            $n = self::normalize(is_string($value) ? $value : null);
            if ($n === '') {
                continue;
            }
            $parts[] = $n;
            // Phone numbers: also store a digits-only copy so "0100 123 4567"
            // and "01001234567" match each other.
            $digits = preg_replace('/\D+/', '', $n);
            if ($digits !== '' && strlen($digits) >= 4 && $digits !== $n) {
                $parts[] = $digits;
            }
        }

        return $parts === [] ? null : implode(' ', array_unique($parts));
    }

    /**
     * Search variants for one normalized token: the token itself plus
     * conservative singular/plural stems, the token without the Arabic
     * definite article, and curated synonyms.
     *
     * @return list<string>
     */
    public static function tokenVariants(string $token): array
    {
        $variants = [$token];
        $len = mb_strlen($token);

        $isArabic = (bool) preg_match('/\p{Arabic}/u', $token);

        if ($isArabic) {
            // Definite article: "الصيدليه" → "صيدليه"
            if (str_starts_with($token, 'ال') && $len - 2 >= self::MIN_STEM) {
                $variants[] = mb_substr($token, 2);
            }
            foreach ($variants as $v) {
                $vLen = mb_strlen($v);
                // Sound feminine plural: "صيدليات" → "صيدلي", "صيدليه"
                if (str_ends_with($v, 'ات') && $vLen - 2 >= self::MIN_STEM) {
                    $stem = mb_substr($v, 0, -2);
                    $variants[] = $stem;
                    $variants[] = $stem.'ه';
                }
                // Sound masculine plural: "مهندسين" / "مهندسون" → "مهندس"
                if ((str_ends_with($v, 'ين') || str_ends_with($v, 'ون')) && $vLen - 2 >= self::MIN_STEM + 1) {
                    $variants[] = mb_substr($v, 0, -2);
                }
                // Feminine singular ending: "صيدليه" → "صيدلي" (also matches "صيدليات")
                if (str_ends_with($v, 'ه') && $vLen - 1 >= self::MIN_STEM + 1) {
                    $variants[] = mb_substr($v, 0, -1);
                }
            }
        } elseif (preg_match('/^[a-z]+$/', $token) && $len >= 4) {
            // English plurals: "pharmacies" → "pharmacy", "boxes" → "box", "cafes" → "cafe"
            if (str_ends_with($token, 'ies') && $len - 3 >= self::MIN_STEM - 1) {
                $variants[] = substr($token, 0, -3).'y';
            } elseif (str_ends_with($token, 'es') && $len - 2 >= self::MIN_STEM) {
                $variants[] = substr($token, 0, -2);
                $variants[] = substr($token, 0, -1);
            } elseif (str_ends_with($token, 's') && ! str_ends_with($token, 'ss')) {
                $variants[] = substr($token, 0, -1);
            }
        }

        foreach (self::SYNONYM_GROUPS as $group) {
            foreach ($variants as $v) {
                if (in_array($v, $group, true)) {
                    array_push($variants, ...$group);
                    break;
                }
            }
        }

        // Compact phone-number form: "0100 123-4567" → "01001234567"
        if (preg_match('/^[\d\s\-+()]+$/', $token)) {
            $digits = preg_replace('/\D+/', '', $token);
            if ($digits !== '') {
                $variants[] = $digits;
            }
        }

        return array_values(array_unique(array_filter($variants, fn ($v) => $v !== '')));
    }

    /**
     * Split a normalized keyword into tokens. Phone-like keywords
     * ("0100 123 4567") stay a single token.
     *
     * @return list<string>
     */
    public static function tokens(string $normalizedKeyword): array
    {
        if ($normalizedKeyword === '') {
            return [];
        }
        if (preg_match('/^[\d\s\-+()]+$/', $normalizedKeyword)) {
            return [$normalizedKeyword];
        }

        return array_values(array_unique(array_filter(explode(' ', $normalizedKeyword), fn ($t) => $t !== '')));
    }

    /**
     * Escape LIKE wildcards using "!" as the escape character
     * (pair with `LIKE ? ESCAPE '!'`, portable across MySQL and SQLite).
     */
    public static function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
