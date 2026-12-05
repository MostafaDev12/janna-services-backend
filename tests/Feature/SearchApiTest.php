<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsDirectory;
use Tests\TestCase;

class SearchApiTest extends TestCase
{
    use BuildsDirectory;
    use RefreshDatabase;

    private array $d;

    protected function setUp(): void
    {
        parent::setUp();
        $this->d = $this->seedDirectory();
    }

    private function search(string $keyword, string $lang = 'ar', array $extra = []): TestResponse
    {
        $query = http_build_query(array_merge(['keyword' => $keyword, 'lang' => $lang], $extra), '', '&', PHP_QUERY_RFC3986);

        return $this->getJson('/api/search?'.$query)->assertOk();
    }

    /** @return list<string> slugs in result order */
    private function slugs(TestResponse $r): array
    {
        return array_column($r->json('data'), 'slug');
    }

    public function test_arabic_provider_name(): void
    {
        $slugs = $this->slugs($this->search('سيف'));
        $this->assertSame([$this->d['seif']->slug], $slugs);
    }

    public function test_english_provider_name_is_case_insensitive(): void
    {
        $this->assertSame([$this->d['seif']->slug], $this->slugs($this->search('SEIF', 'en')));
        $this->assertSame([$this->d['oven']->slug], $this->slugs($this->search("sabiha", 'en')));
    }

    public function test_arabic_partial_keyword_returns_pharmacies(): void
    {
        $slugs = $this->slugs($this->search('صيد'));

        $this->assertEqualsCanonicalizing(
            [$this->d['p19011']->slug, $this->d['seif']->slug, $this->d['ezaby']->slug],
            $slugs
        );
        $this->assertNotContains($this->d['oven']->slug, $slugs);
    }

    public function test_arabic_category_name_and_spelling_variants(): void
    {
        $expected = [$this->d['p19011']->slug, $this->d['seif']->slug, $this->d['ezaby']->slug];

        foreach (['صيدلية', 'صيدليه', 'صيدليات', 'الصيدلية', 'صيدلي'] as $kw) {
            $slugs = $this->slugs($this->search($kw));
            $this->assertEqualsCanonicalizing($expected, $slugs, "keyword {$kw}");
        }
    }

    public function test_english_category_name_returns_category_providers(): void
    {
        $expected = [$this->d['p19011']->slug, $this->d['seif']->slug, $this->d['ezaby']->slug];

        foreach (['Pharmacy', 'pharmacies', 'PHARMACIES', 'pharm'] as $kw) {
            $this->assertEqualsCanonicalizing($expected, $this->slugs($this->search($kw, 'en')), "keyword {$kw}");
        }
    }

    public function test_search_is_cross_language_and_response_is_localized(): void
    {
        // Arabic keyword, English UI.
        $r = $this->search('العزبي', 'en');
        $this->assertSame([$this->d['ezaby']->slug], $this->slugs($r));
        $this->assertSame('El Ezaby', $r->json('data.0.name'));
        $this->assertSame('Pharmacies', $r->json('data.0.category.name'));

        // English keyword, Arabic UI.
        $r = $this->search('Ezaby', 'ar');
        $this->assertSame([$this->d['ezaby']->slug], $this->slugs($r));
        $this->assertSame('العزبي', $r->json('data.0.name'));
        $this->assertSame('صيدليات', $r->json('data.0.category.name'));
    }

    public function test_arabic_normalization_in_keyword_and_data(): void
    {
        $cat = $this->d['restaurants'];
        $p = $this->makeProvider($cat, ['name_en' => 'October Grill', 'name_ar' => 'مَشْوِيَّات أُكتوبـــر']);

        foreach (['مشويات اكتوبر', 'مشويات أكتوبر', 'مشويات إكتوبر', 'مـشويات', 'اكتوبر'] as $kw) {
            $this->assertContains($p->slug, $this->slugs($this->search($kw)), "keyword {$kw}");
        }

        $h = $this->makeProvider($cat, ['name_en' => 'Hospital Cafe', 'name_ar' => 'كافيه المستشفى']);
        $this->assertContains($h->slug, $this->slugs($this->search('المستشفي')));
    }

    public function test_western_arabic_and_persian_digits_are_equivalent(): void
    {
        foreach (['19011', '١٩٠١١', '۱۹۰۱۱', '19', '١٩'] as $kw) {
            $this->assertSame([$this->d['p19011']->slug], $this->slugs($this->search($kw)), "keyword {$kw}");
        }
    }

    public function test_phone_and_whatsapp_are_searchable(): void
    {
        $this->assertSame([$this->d['p19011']->slug], $this->slugs($this->search('01200019011')));
    }

    public function test_multi_word_keyword(): void
    {
        $this->assertSame([$this->d['seif']->slug], $this->slugs($this->search('صيدلية سيف')));
        $this->assertSame([$this->d['seif']->slug], $this->slugs($this->search('seif pharmacy', 'en')));
    }

    public function test_inactive_providers_are_excluded(): void
    {
        $this->assertSame([], $this->slugs($this->search('مغلقة')));
        $this->assertSame([], $this->slugs($this->search('Closed', 'en')));
    }

    public function test_providers_in_inactive_categories_are_excluded(): void
    {
        $this->assertSame([], $this->slugs($this->search('Secret', 'en')));
        $this->assertNotContains($this->d['inHidden']->slug, $this->slugs($this->search('صيدلية')));
    }

    public function test_empty_and_blank_keyword_return_empty_list(): void
    {
        foreach (['', '   ', 'ـــ', 'ًٌٍ'] as $kw) {
            $this->assertSame([], $this->search($kw)->json('data'), 'keyword '.json_encode($kw));
        }
        $this->getJson('/api/search')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_like_wildcards_are_literal(): void
    {
        $this->assertSame([], $this->slugs($this->search('%')));
        $this->assertSame([], $this->slugs($this->search('_')));
        $this->assertSame([], $this->slugs($this->search('%صيد')));
    }

    public function test_unrelated_keyword_returns_nothing(): void
    {
        $this->assertSame([], $this->slugs($this->search('xyzzy', 'en')));
        $this->assertSame([], $this->slugs($this->search('سباكة')));
    }

    public function test_relevance_order(): void
    {
        $cat = $this->makeCategory(['name_en' => 'Bakeries', 'name_ar' => 'مخابز', 'name' => 'Bakeries']);
        $other = $this->makeCategory(['name_en' => 'Kiosks Lune', 'name_ar' => 'أكشاك', 'name' => 'Kiosks Lune']);

        // sort_order is the reverse of the expected relevance, to prove ranking wins.
        $desc    = $this->makeProvider($cat,   ['name_en' => 'Morning Bread', 'name_ar' => 'خبز الصباح', 'description_en' => 'Fresh lune pastries', 'sort_order' => 1]);
        $category= $this->makeProvider($other, ['name_en' => 'Corner Kiosk', 'name_ar' => 'كشك الناصية', 'sort_order' => 2]);
        $partial = $this->makeProvider($cat,   ['name_en' => 'Blue Lune Cafe', 'name_ar' => 'كافيه بلو', 'sort_order' => 3]);
        $prefix  = $this->makeProvider($cat,   ['name_en' => 'Lune Bakery', 'name_ar' => 'مخبز لون', 'sort_order' => 4]);
        $exact   = $this->makeProvider($cat,   ['name_en' => 'Lune', 'name_ar' => 'لون', 'sort_order' => 5]);

        $slugs = $this->slugs($this->search('lune', 'en'));

        $this->assertSame([$exact->slug, $prefix->slug, $partial->slug, $category->slug, $desc->slug], $slugs);
    }

    public function test_pagination_shape_is_preserved(): void
    {
        $cat = $this->makeCategory(['name_en' => 'Laundries', 'name_ar' => 'مغاسل', 'name' => 'Laundries']);
        for ($i = 1; $i <= 20; $i++) {
            $this->makeProvider($cat, ['name_en' => "Wash Point {$i}", 'name_ar' => "نقطة غسيل {$i}"]);
        }

        $page1 = $this->search('غسيل');
        $page1->assertJsonStructure([
            'data' => [['id', 'name', 'slug', 'short_description', 'phone', 'whatsapp', 'address',
                'working_hours', 'cover_image_url', 'logo_url', 'area_type', 'is_featured',
                'category' => ['id', 'name', 'slug']]],
            'links' => ['first', 'last', 'prev', 'next'],
            'meta'  => ['current_page', 'last_page', 'per_page', 'total'],
        ]);
        $this->assertSame(15, $page1->json('meta.per_page'));
        $this->assertSame(20, $page1->json('meta.total'));
        $this->assertCount(15, $page1->json('data'));
        // The next-page link keeps the keyword.
        $this->assertStringContainsString('keyword=', $page1->json('links.next'));

        $page2 = $this->search('غسيل', 'ar', ['page' => 2]);
        $this->assertCount(5, $page2->json('data'));
        $this->assertEmpty(array_intersect($this->slugs($page1), $this->slugs($page2)));

        // Search columns never leak into the API.
        $this->assertArrayNotHasKey('search_name', $page1->json('data.0'));
    }

    public function test_search_columns_follow_provider_and_category_edits(): void
    {
        $this->d['ezaby']->update(['name_ar' => 'صيدلية النور']);
        $this->assertSame([$this->d['ezaby']->slug], $this->slugs($this->search('النور')));

        $this->d['restaurants']->update(['name_ar' => 'مطاعم ومخبوزات']);
        $this->assertContains($this->d['oven']->slug, $this->slugs($this->search('ومخبوزات')));
    }

    public function test_providers_endpoint_keyword_uses_same_search(): void
    {
        $r = $this->getJson('/api/providers?'.http_build_query(['keyword' => 'صيدلية', 'lang' => 'ar']))->assertOk();
        $this->assertEqualsCanonicalizing(
            [$this->d['p19011']->slug, $this->d['seif']->slug, $this->d['ezaby']->slug],
            $this->slugs($r)
        );

        // Combined with the category filter.
        $r = $this->getJson('/api/providers?'.http_build_query(['keyword' => 'سيف', 'category' => $this->d['pharmacies']->slug]))->assertOk();
        $this->assertSame([$this->d['seif']->slug], $this->slugs($r));
    }

    public function test_website_search_page_finds_arabic_keyword(): void
    {
        $this->get('/search?'.http_build_query(['keyword' => 'صيد']))
            ->assertOk()
            ->assertSee('صيدلية سيف');
    }

    public function test_rebuild_command(): void
    {
        \DB::table('service_providers')->update(['search_name' => null, 'search_text' => null]);
        $this->assertSame([], $this->slugs($this->search('سيف')));

        $this->artisan('search:rebuild')->assertSuccessful();
        $this->assertSame([$this->d['seif']->slug], $this->slugs($this->search('سيف')));
    }
}
