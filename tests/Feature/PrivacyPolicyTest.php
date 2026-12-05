<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrivacyPolicyTest extends TestCase
{
    public function test_english_policy_matches_actual_behaviour(): void
    {
        $html = $this->get('/privacy-policy?lang=en')->assertOk()->getContent();

        $this->assertStringContainsString('Last updated: December 5, 2026', $html);
        $this->assertStringContainsString('no analytics or crash-reporting tools', $html);
        $this->assertStringContainsString('Contact form', $html);
        $this->assertStringContainsString('session cookie', $html);
        $this->assertStringContainsString('View Online Menu', $html);
        // Claims the app does not support must stay out.
        $this->assertStringNotContainsString('in-app form', $html);
        $this->assertStringNotContainsString('may use standard analytics', $html);
        $this->assertStringNotContainsString('logged anonymously', $html);
    }

    public function test_arabic_policy_is_rtl_and_current(): void
    {
        $html = $this->get('/privacy-policy?lang=ar')->assertOk()->getContent();

        $this->assertStringContainsString('dir="rtl"', $html);
        $this->assertStringContainsString('آخر تحديث: 5 ديسمبر 2026', $html);
        $this->assertStringContainsString('لا يحتوي التطبيق على إعلانات', $html);
        $this->assertStringContainsString('نموذج تواصل معنا', $html);
        $this->assertStringNotContainsString('أي نموذج داخل التطبيق', $html);
        $this->assertStringNotContainsString('بشكل مجهول لقياس استخدام الميزة', $html);
    }
}
