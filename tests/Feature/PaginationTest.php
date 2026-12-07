<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\Concerns\BuildsDirectory;
use Tests\TestCase;

class PaginationTest extends TestCase
{
    use BuildsDirectory, RefreshDatabase;

    /** Tailwind utility classes from Laravel's default paginator view (no CSS for them here). */
    private const TAILWIND_MARKERS = ['sm:hidden', 'hidden sm:flex', 'w-5 h-5', 'relative inline-flex', 'sm:justify-between'];

    private const CHEVRON_LEFT = 'M11.354 1.646';
    private const CHEVRON_RIGHT = 'M4.646 1.646';

    private function seedProviders(int $count, array $attrs = []): Collection
    {
        $category = $this->makeCategory(['slug' => 'restaurants', 'name_en' => 'Restaurants', 'name_ar' => 'مطاعم']);

        return collect(range(1, $count))->map(fn ($i) => $this->makeProvider($category, array_merge([
            'name_en' => sprintf('Provider %03d', $i), 'sort_order' => $i,
        ], $attrs)));
    }

    /** The rendered <nav class="janna-pagination ..."> element, or null. */
    private function nav(string $html): ?string
    {
        return preg_match('~<nav class="janna-pagination.*?</nav>~s', $html, $m) ? $m[0] : null;
    }

    private function text(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html))));
    }

    public function test_public_listing_renders_one_bootstrap_control_set_in_arabic_by_default(): void
    {
        $this->seedProviders(30);

        $html = $this->get('/providers')->assertOk()->getContent();
        $nav = $this->nav($html);

        $this->assertNotNull($nav, 'pagination is rendered');
        $this->assertSame(1, substr_count($html, '<nav class="janna-pagination'), 'exactly one pagination control');
        $this->assertSame(1, substr_count($nav, 'class="pagination"'));
        foreach (self::TAILWIND_MARKERS as $marker) {
            $this->assertStringNotContainsString($marker, $html, "no Tailwind paginator markup ({$marker})");
        }
        $this->assertStringContainsString('janna-pagination--public', $nav);
        $this->assertStringContainsString('aria-label="التنقل بين الصفحات"', $nav);

        $text = $this->text($nav);
        $this->assertStringContainsString('عرض 1 إلى 12 من إجمالي 30 نتيجة', $text);
        $this->assertStringContainsString('السابق', $text);
        $this->assertStringContainsString('التالي', $text);
        $this->assertStringNotContainsString('Previous', $text);
        $this->assertStringNotContainsString('Showing', $text);
        $this->assertSame(1, substr_count($nav, 'السابق'));
        $this->assertSame(1, substr_count($nav, 'التالي'));

        // Current page and disabled "previous" use the right semantics.
        $this->assertMatchesRegularExpression('~<li class="page-item active[^"]*" aria-current="page">~', $nav);
        $this->assertMatchesRegularExpression('~<li class="page-item disabled" aria-disabled="true">\s*<span class="page-link page-link--step">~', $nav);
        $this->assertStringContainsString('rel="next"', $nav);
        $this->assertStringNotContainsString('rel="prev"', $nav);

        // Every arrow is a fixed 16px icon, never an unsized SVG.
        preg_match_all('~<svg[^>]*>~', $nav, $svgs);
        $this->assertCount(2, $svgs[0]);
        foreach ($svgs[0] as $svg) {
            $this->assertStringContainsString('width="16" height="16"', $svg);
            $this->assertStringContainsString('aria-hidden="true"', $svg);
        }

        // RTL: "previous" (first icon) points right, "next" (second icon) points left.
        $this->assertLessThan(strpos($nav, self::CHEVRON_LEFT), strpos($nav, self::CHEVRON_RIGHT));
    }

    public function test_public_listing_in_english_is_ltr_with_english_labels(): void
    {
        $this->seedProviders(30);

        $nav = $this->nav($this->get('/providers?lang=en&page=2')->assertOk()->getContent());
        $text = $this->text($nav);

        $this->assertStringContainsString('Showing 13 to 24 of 30 results', $text);
        $this->assertStringContainsString('Previous', $text);
        $this->assertStringContainsString('Next', $text);
        $this->assertStringNotContainsString('السابق', $text);
        // Middle page: both directions are links.
        $this->assertStringContainsString('rel="prev"', $nav);
        $this->assertStringContainsString('rel="next"', $nav);
        // LTR: "previous" points left.
        $this->assertLessThan(strpos($nav, self::CHEVRON_RIGHT), strpos($nav, self::CHEVRON_LEFT));
    }

    public function test_last_page_disables_next(): void
    {
        $this->seedProviders(30);

        $nav = $this->nav($this->get('/providers?page=3')->assertOk()->getContent());

        $this->assertStringContainsString('عرض 25 إلى 30 من إجمالي 30 نتيجة', $this->text($nav));
        $this->assertStringContainsString('rel="prev"', $nav);
        $this->assertStringNotContainsString('rel="next"', $nav);
        $this->assertSame(1, substr_count($nav, 'aria-disabled="true"'));
    }

    public function test_single_page_and_empty_results_render_no_pagination(): void
    {
        $this->seedProviders(5);

        $this->assertNull($this->nav($this->get('/providers')->assertOk()->getContent()));
        $this->assertNull($this->nav($this->get('/providers?keyword=nothing-matches-this')->assertOk()->getContent()));
        $this->assertNull($this->nav($this->get('/search?keyword=nothing-matches-this')->assertOk()->getContent()));
    }

    public function test_page_links_keep_every_filter_and_the_language(): void
    {
        $this->seedProviders(30, ['area_type' => 'near_compound', 'is_featured' => true, 'name_ar' => 'مطعم الاختبار']);

        $query = 'keyword=Provider&category=restaurants&area_type=near_compound&featured=1&lang=en';
        $nav = $this->nav($this->get('/providers?'.$query)->assertOk()->getContent());

        preg_match('~href="([^"]*page=2[^"]*)"~', $nav, $m);
        $this->assertNotEmpty($m, 'a link to page 2');
        parse_str(parse_url(html_entity_decode($m[1]), PHP_URL_QUERY), $params);
        $this->assertSame(
            ['keyword' => 'Provider', 'category' => 'restaurants', 'area_type' => 'near_compound', 'featured' => '1', 'lang' => 'en', 'page' => '2'],
            $params
        );

        // Following the link keeps the filtered result set.
        $page2 = $this->text($this->nav($this->get('/providers?'.$query.'&page=2')->getContent()));
        $this->assertStringContainsString('Showing 13 to 24 of 30 results', $page2);
    }

    public function test_arabic_search_results_paginate_and_keep_the_keyword(): void
    {
        $this->seedProviders(15, ['name_ar' => 'صيدلية الاختبار']);

        $nav = $this->nav($this->get('/search?keyword='.urlencode('صيدليه'))->assertOk()->getContent());

        $this->assertStringContainsString('عرض 1 إلى 12 من إجمالي 15 نتيجة', $this->text($nav));
        preg_match('~href="([^"]*page=2[^"]*)"~', $nav, $m);
        parse_str(parse_url(html_entity_decode($m[1]), PHP_URL_QUERY), $params);
        $this->assertSame('صيدليه', $params['keyword']);
    }

    public function test_category_page_paginates_and_keeps_the_language(): void
    {
        $this->seedProviders(14);

        $nav = $this->nav($this->get('/categories/restaurants?lang=en')->assertOk()->getContent());

        $this->assertStringContainsString('Showing 1 to 12 of 14 results', $this->text($nav));
        $this->assertMatchesRegularExpression('~href="[^"]*lang=en[^"]*page=2"~', $nav);
    }

    public function test_narrow_space_collapses_distant_pages_without_dropping_first_and_last(): void
    {
        $this->seedProviders(120); // 10 pages of 12

        $nav = $this->nav($this->get('/providers?page=5')->assertOk()->getContent());

        // Visible on every width: first, current and neighbours, last.
        foreach ([1, 4, 6, 10] as $page) {
            $this->assertMatchesRegularExpression('~<li class="page-item">\s*<a class="page-link" href="[^"]*page='.$page.'"~', $nav, "page {$page} always visible");
        }
        $this->assertMatchesRegularExpression('~<li class="page-item active" aria-current="page">~', $nav);
        // Hidden only when space is narrow (container query).
        foreach ([2, 3, 7, 8] as $page) {
            $this->assertMatchesRegularExpression('~<li class="page-item janna-pagination__far">\s*<a class="page-link" href="[^"]*page='.$page.'"~', $nav, "page {$page} hidden when narrow");
        }
        // Narrow-only ellipses mark both gaps; Laravel's own wide-mode ellipsis is hidden next to them.
        $this->assertSame(2, substr_count($nav, '<li class="page-item disabled janna-pagination__narrow" aria-hidden="true">'));
    }

    public function test_admin_listing_is_english_table_aligned_and_keeps_filters(): void
    {
        $this->seedProviders(20);
        $admin = User::factory()->create();

        // The public site language (Arabic by default) must not leak into the English dashboard.
        $html = $this->actingAs($admin)->get('/admin/providers?keyword=Provider&category=1')->assertOk()->getContent();
        $nav = $this->nav($html);

        $this->assertNotNull($nav);
        $this->assertStringContainsString('janna-pagination--admin', $nav);
        $this->assertStringContainsString('Showing 1 to 15 of 20 results', $this->text($nav));
        $this->assertStringNotContainsString('السابق', $nav);
        $this->assertLessThan(strpos($nav, self::CHEVRON_RIGHT), strpos($nav, self::CHEVRON_LEFT));
        $this->assertMatchesRegularExpression('~href="[^"]*keyword=Provider[^"]*category=1[^"]*page=2"~', $nav);
        foreach (self::TAILWIND_MARKERS as $marker) {
            $this->assertStringNotContainsString($marker, $html);
        }
    }

    public function test_every_admin_listing_renders(): void
    {
        $admin = User::factory()->create();
        foreach (['/admin/providers', '/admin/categories', '/admin/important-numbers', '/admin/messages', '/admin/banners'] as $url) {
            $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();
            foreach (self::TAILWIND_MARKERS as $marker) {
                $this->assertStringNotContainsString($marker, $html, "{$url} has no Tailwind paginator markup");
            }
        }
    }

    public function test_api_pagination_payload_is_unchanged(): void
    {
        $this->seedProviders(20);

        foreach (['ar', 'en'] as $lang) {
            $json = $this->getJson('/api/providers?lang='.$lang)->assertOk()->json();
            $this->assertSame(['current_page', 'from', 'last_page', 'links', 'path', 'per_page', 'to', 'total'], array_keys($json['meta']));
            $this->assertSame(['first', 'last', 'prev', 'next'], array_keys($json['links']));
            $this->assertSame(1, $json['meta']['current_page']);
            $this->assertSame(2, $json['meta']['last_page']);
            $this->assertSame(20, $json['meta']['total']);
            // Laravel's own labels, exactly as before this change, in both languages.
            $this->assertSame('&laquo; Previous', $json['meta']['links'][0]['label']);
            $this->assertSame('Next &raquo;', end($json['meta']['links'])['label']);
        }
    }
}
