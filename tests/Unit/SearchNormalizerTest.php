<?php

namespace Tests\Unit;

use App\Support\Search\SearchNormalizer as N;
use PHPUnit\Framework\TestCase;

class SearchNormalizerTest extends TestCase
{
    public function test_removes_diacritics_and_tatweel(): void
    {
        $this->assertSame('صيدليه', N::normalize('صَيْدَلِـــيَّة'));
    }

    public function test_normalizes_alef_variants(): void
    {
        $this->assertSame('اكتوبر', N::normalize('أكتوبر'));
        $this->assertSame('اسلام', N::normalize('إسلام'));
        $this->assertSame('امال', N::normalize('آمال'));
    }

    public function test_normalizes_yaa_and_taa_marbuta(): void
    {
        $this->assertSame('مستشفي', N::normalize('مستشفى'));
        $this->assertSame('صيدليه', N::normalize('صيدلية'));
        $this->assertSame(N::normalize('صيدليه'), N::normalize('صيدلية'));
    }

    public function test_normalizes_arabic_and_persian_digits(): void
    {
        $this->assertSame('19011', N::normalize('١٩٠١١'));
        $this->assertSame('19011', N::normalize('۱۹۰۱۱'));
        $this->assertSame('صيدليه 19011', N::normalize('صيدلية ١٩٠١١'));
    }

    public function test_lowercases_and_collapses_whitespace(): void
    {
        $this->assertSame('seif pharmacy', N::normalize("  Seif \t  PHARMACY \u{00A0} "));
        $this->assertSame('', N::normalize('   '));
        $this->assertSame('', N::normalize(null));
    }

    public function test_separator_cannot_be_injected(): void
    {
        $this->assertSame('a b', N::normalize('a|b'));
    }

    public function test_join_names_wraps_each_name(): void
    {
        $this->assertSame('|صيدليه سيف|seif pharmacy|', N::joinNames(['صيدلية سيف', 'Seif Pharmacy', 'Seif Pharmacy', null, '']));
        $this->assertNull(N::joinNames([null, '  ']));
    }

    public function test_join_text_adds_digits_only_phone_copy(): void
    {
        $text = N::joinText(['+20 100 123-4567']);
        $this->assertStringContainsString('201001234567', $text);
    }

    public function test_arabic_plural_and_singular_variants(): void
    {
        $this->assertContains('صيدليه', N::tokenVariants('صيدليات'));
        $this->assertContains('صيدلي', N::tokenVariants('صيدليات'));
        $this->assertContains('صيدلي', N::tokenVariants('صيدليه'));
        $this->assertContains('صيدليه', N::tokenVariants('الصيدليه'));
    }

    public function test_english_plural_variants(): void
    {
        $this->assertContains('pharmacy', N::tokenVariants('pharmacies'));
        $this->assertContains('restaurant', N::tokenVariants('restaurants'));
        $this->assertSame(['glass'], N::tokenVariants('glass'));
    }

    public function test_curated_synonyms_cross_languages(): void
    {
        $this->assertContains('صيدليه', N::tokenVariants('pharmacy'));
        $this->assertContains('pharmacy', N::tokenVariants('صيدليات'));
    }

    public function test_short_tokens_are_not_stemmed(): void
    {
        $this->assertSame(['صيد'], N::tokenVariants('صيد'));
        $this->assertSame(['19'], N::tokenVariants('19'));
    }

    public function test_phone_keywords_stay_one_token(): void
    {
        $this->assertSame(['0100 123 4567'], N::tokens('0100 123 4567'));
        $this->assertContains('01001234567', N::tokenVariants('0100 123 4567'));
        $this->assertSame(['صيدليه', 'سيف'], N::tokens('صيدليه سيف'));
    }

    public function test_escape_like(): void
    {
        $this->assertSame('100!%', N::escapeLike('100%'));
        $this->assertSame('a!_b!!', N::escapeLike('a_b!'));
    }
}
