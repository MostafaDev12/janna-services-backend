<?php

namespace Tests\Concerns;

use App\Models\Category;
use App\Models\ServiceProvider;

/**
 * Isolated test fixtures (in-memory test database only — never production).
 */
trait BuildsDirectory
{
    protected function makeCategory(array $attrs = []): Category
    {
        static $n = 0;
        $n++;

        return Category::create(array_merge([
            'name'       => "Category {$n}",
            'name_en'    => "Category {$n}",
            'name_ar'    => "تصنيف {$n}",
            'is_active'  => true,
            'sort_order' => $n,
        ], $attrs));
    }

    protected function makeProvider(Category $category, array $attrs = []): ServiceProvider
    {
        static $n = 0;
        $n++;
        $nameEn = $attrs['name_en'] ?? "Provider {$n}";

        return ServiceProvider::create(array_merge([
            'category_id' => $category->id,
            'name'        => $nameEn,
            'name_en'     => $nameEn,
            'name_ar'     => "مقدم خدمة {$n}",
            'area_type'   => 'inside_compound',
            'is_active'   => true,
            'is_featured' => false,
            'sort_order'  => 0,
        ], $attrs));
    }

    /**
     * A small directory shaped like the real data: bilingual names, a
     * pharmacy category whose providers do not all contain the word
     * "pharmacy", a restaurant and inactive records.
     *
     * @return array<string, \Illuminate\Database\Eloquent\Model>
     */
    protected function seedDirectory(): array
    {
        $pharmacies = $this->makeCategory([
            'name' => 'Pharmacies', 'name_en' => 'Pharmacies', 'name_ar' => 'صيدليات',
            'description_en' => 'Medicines and health products', 'description_ar' => 'أدوية ومنتجات صحية',
        ]);
        $restaurants = $this->makeCategory([
            'name' => 'Restaurants', 'name_en' => 'Restaurants', 'name_ar' => 'مطاعم',
        ]);
        $hidden = $this->makeCategory([
            'name' => 'Hidden Pharmacies', 'name_en' => 'Hidden Pharmacies', 'name_ar' => 'صيدليات مخفية',
            'is_active' => false,
        ]);

        return [
            'pharmacies'  => $pharmacies,
            'restaurants' => $restaurants,
            'hidden'      => $hidden,
            'p19011'      => $this->makeProvider($pharmacies, [
                'name_en' => '19011 Pharmacy', 'name_ar' => 'صيدلية ١٩٠١١',
                'description_en' => 'Hotline 19011. Open 24 hours.', 'description_ar' => 'خط ساخن ١٩٠١١. تعمل على مدار الساعة.',
                'phone' => '19011', 'whatsapp' => '+201200019011', 'sort_order' => 3,
            ]),
            'seif'        => $this->makeProvider($pharmacies, [
                'name_en' => 'Seif Pharmacy', 'name_ar' => 'صيدلية سيف',
                'address_en' => '6th of October City', 'address_ar' => 'مدينة ٦ أكتوبر', 'sort_order' => 4,
            ]),
            // Pharmacy category, but neither name mentions "pharmacy".
            'ezaby'       => $this->makeProvider($pharmacies, [
                'name_en' => 'El Ezaby', 'name_ar' => 'العزبي', 'sort_order' => 5,
            ]),
            'oven'        => $this->makeProvider($restaurants, [
                'name_en' => "Sabiha's Oven", 'name_ar' => 'فرن صابحة',
                'short_description_en' => 'Home-style baked dishes', 'short_description_ar' => 'مخبوزات بيتي',
                'sort_order' => 1,
            ]),
            'inactive'    => $this->makeProvider($pharmacies, [
                'name_en' => 'Closed Pharmacy', 'name_ar' => 'صيدلية مغلقة', 'is_active' => false,
            ]),
            'inHidden'    => $this->makeProvider($hidden, [
                'name_en' => 'Secret Pharmacy', 'name_ar' => 'صيدلية سرية',
            ]),
        ];
    }
}
