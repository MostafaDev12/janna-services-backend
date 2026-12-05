<?php

namespace Tests\Feature;

use App\Models\ProviderMedia;
use App\Models\ServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsDirectory;
use Tests\TestCase;

class ProviderMenuUrlTest extends TestCase
{
    use BuildsDirectory;
    use RefreshDatabase;

    private const URL = 'https://menu.example.com/sabiha?lang=ar';

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('secret-pass')]);
    }

    private function formData(int $categoryId, array $overrides = []): array
    {
        return array_merge([
            'category_id' => $categoryId,
            'name_en'     => 'Menu Test Kitchen',
            'name_ar'     => 'مطبخ تجربة المنيو',
            'area_type'   => 'inside_compound',
            'is_active'   => '1',
            'sort_order'  => '0',
        ], $overrides);
    }

    // ---- API -------------------------------------------------------------

    public function test_details_include_menu_url_when_set(): void
    {
        $p = $this->makeProvider($this->makeCategory(), ['menu_url' => self::URL]);

        $this->getJson("/api/providers/{$p->slug}")
            ->assertOk()
            ->assertJsonPath('data.menu_url', self::URL);
    }

    public function test_details_menu_url_is_null_when_missing(): void
    {
        $p = $this->makeProvider($this->makeCategory());

        $r = $this->getJson("/api/providers/{$p->slug}")->assertOk();
        $this->assertArrayHasKey('menu_url', $r->json('data'));
        $this->assertNull($r->json('data.menu_url'));
    }

    public function test_unsafe_stored_value_is_never_exposed(): void
    {
        $p = $this->makeProvider($this->makeCategory());
        // Bypass validation, as a bad DB edit would.
        ServiceProvider::whereKey($p->id)->update(['menu_url' => 'javascript:alert(1)']);

        $this->getJson("/api/providers/{$p->slug}")->assertOk()->assertJsonPath('data.menu_url', null);
        $this->get("/providers/{$p->slug}")->assertOk()->assertDontSee('javascript:alert(1)', false);
    }

    public function test_existing_details_contract_is_unchanged_and_menu_images_coexist(): void
    {
        $p = $this->makeProvider($this->makeCategory(), [
            'menu_url' => self::URL, 'phone' => '0100', 'whatsapp' => '+20100',
            'location_url' => 'https://maps.google.com/?q=x',
            'description_en' => 'English text', 'description_ar' => 'نص عربي',
        ]);
        ProviderMedia::create(['service_provider_id' => $p->id, 'type' => 'menu', 'image' => 'providers/media/m1.jpg', 'is_active' => true, 'sort_order' => 1]);
        ProviderMedia::create(['service_provider_id' => $p->id, 'type' => 'gallery', 'image' => 'providers/media/g1.jpg', 'is_active' => true, 'sort_order' => 1]);

        $r = $this->getJson("/api/providers/{$p->slug}?lang=ar")->assertOk();
        $r->assertJsonStructure(['data' => [
            'id', 'name', 'slug', 'description', 'short_description', 'phone', 'whatsapp',
            'address', 'location_url', 'menu_url', 'working_hours', 'cover_image_url', 'logo_url',
            'area_type', 'is_featured', 'category' => ['id', 'name', 'slug'],
            'gallery', 'menu', 'products', 'banners',
        ]]);
        $this->assertSame('نص عربي', $r->json('data.description'));
        $this->assertCount(1, $r->json('data.menu'));
        $this->assertCount(1, $r->json('data.gallery'));
        $this->assertSame(self::URL, $r->json('data.menu_url'));

        $this->assertSame('English text', $this->getJson("/api/providers/{$p->slug}?lang=en")->json('data.description'));
    }

    // ---- Admin -----------------------------------------------------------

    public function test_admin_can_add_edit_and_remove_menu_url(): void
    {
        $cat = $this->makeCategory();
        $admin = $this->admin();

        // Add (with surrounding spaces, which are trimmed).
        $this->actingAs($admin)->post('/admin/providers', $this->formData($cat->id, ['menu_url' => '  '.self::URL.' ']))
            ->assertSessionHasNoErrors()->assertRedirect();
        $p = ServiceProvider::where('name_en', 'Menu Test Kitchen')->firstOrFail();
        $this->assertSame(self::URL, $p->menu_url);

        // The edit form shows the field, the current value and an Open link.
        $this->actingAs($admin)->get("/admin/providers/{$p->id}/edit")
            ->assertOk()
            ->assertSee('External Menu URL (Optional)')
            ->assertSee('رابط المنيو الإلكتروني (اختياري)')
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee(e(self::URL), false);

        // Edit.
        $this->actingAs($admin)->put("/admin/providers/{$p->id}", $this->formData($cat->id, ['menu_url' => 'https://other.example.org/menu']))
            ->assertSessionHasNoErrors();
        $this->assertSame('https://other.example.org/menu', $p->fresh()->menu_url);

        // A request without the field leaves it untouched.
        $this->actingAs($admin)->put("/admin/providers/{$p->id}", $this->formData($cat->id))->assertSessionHasNoErrors();
        $this->assertSame('https://other.example.org/menu', $p->fresh()->menu_url);

        // Remove by clearing the field.
        $this->actingAs($admin)->put("/admin/providers/{$p->id}", $this->formData($cat->id, ['menu_url' => '']))
            ->assertSessionHasNoErrors();
        $this->assertNull($p->fresh()->menu_url);

        // Remove via the checkbox.
        $p->update(['menu_url' => self::URL]);
        $this->actingAs($admin)->put("/admin/providers/{$p->id}", $this->formData($cat->id, ['menu_url' => self::URL, 'remove_menu_url' => '1']))
            ->assertSessionHasNoErrors();
        $this->assertNull($p->fresh()->menu_url);
    }

    public function test_menu_url_is_optional_for_any_category(): void
    {
        $restaurant = $this->makeCategory(['name_en' => 'Restaurants', 'name' => 'Restaurants']);

        $this->actingAs($this->admin())->post('/admin/providers', $this->formData($restaurant->id))
            ->assertSessionHasNoErrors();
        $this->assertNull(ServiceProvider::where('name_en', 'Menu Test Kitchen')->value('menu_url'));
    }

    public function test_admin_rejects_unsafe_or_invalid_urls(): void
    {
        $cat = $this->makeCategory();
        $admin = $this->admin();

        $bad = [
            'javascript:alert(1)',
            'JavaScript:alert(1)',
            'data:text/html;base64,PHNjcmlwdD4=',
            'file:///etc/passwd',
            'ftp://example.com/menu.pdf',
            'example.com/menu',
            '/relative/menu',
            'https://',
            'https://user:pass@example.com/menu',
            "https://exa mple.com/menu",
            'https://example.com/'.str_repeat('a', 2050),
        ];

        foreach ($bad as $url) {
            $this->actingAs($admin)->post('/admin/providers', $this->formData($cat->id, ['menu_url' => $url]))
                ->assertSessionHasErrors('menu_url');
        }
        $this->assertSame(0, ServiceProvider::where('name_en', 'Menu Test Kitchen')->count());
    }

    public function test_admin_accepts_real_world_urls(): void
    {
        $cat = $this->makeCategory();
        $admin = $this->admin();

        foreach ([
            'https://www.talabat.com/egypt/restaurant/12345/sabihas-oven?aid=1',
            'http://menu.example.com/',
            'https://example.com/منيو',
            'https://drive.google.com/file/d/1AbC-dEf_ghI/view?usp=sharing',
        ] as $i => $url) {
            $this->actingAs($admin)->post('/admin/providers', $this->formData($cat->id, ['name_en' => "Valid {$i}", 'menu_url' => $url]))
                ->assertSessionHasNoErrors();
            $this->assertSame($url, ServiceProvider::where('name_en', "Valid {$i}")->value('menu_url'));
        }
    }

    // ---- Website ---------------------------------------------------------

    public function test_website_shows_button_with_safe_link(): void
    {
        $p = $this->makeProvider($this->makeCategory(), ['menu_url' => self::URL]);
        ProviderMedia::create(['service_provider_id' => $p->id, 'type' => 'menu', 'image' => 'providers/media/m1.jpg', 'is_active' => true]);

        $this->get("/providers/{$p->slug}?lang=ar")
            ->assertOk()
            ->assertSee('عرض المنيو الإلكتروني')
            ->assertSee('data-testid="external-menu-button"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee(e(self::URL), false)
            ->assertSee('providers/media/m1.jpg', false); // menu image gallery still shown

        $this->get("/providers/{$p->slug}?lang=en")->assertOk()->assertSee('View Online Menu');
    }

    public function test_website_hides_button_without_link(): void
    {
        $p = $this->makeProvider($this->makeCategory());

        $this->get("/providers/{$p->slug}?lang=en")
            ->assertOk()
            ->assertDontSee('data-testid="external-menu-button"', false)
            ->assertDontSee('View Online Menu');
    }
}
