<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An external link that is safe to open from the app or the website:
 * absolute http(s) URL with a host, no embedded credentials, no whitespace
 * or control characters. Rejects javascript:, data:, file:, relative paths, etc.
 */
class SafeExternalUrl implements ValidationRule
{
    public const MAX_LENGTH = 2048;

    private const ALLOWED_SCHEMES = ['https', 'http'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isSafe($value)) {
            $fail(__('messages.invalid_external_url'));
        }
    }

    public static function isSafe(?string $url): bool
    {
        if ($url === null || $url === '' || strlen($url) > self::MAX_LENGTH) {
            return false;
        }
        // Whitespace / control characters are a common way to smuggle schemes.
        if (preg_match('/[\x00-\x20\x7F]/', $url)) {
            return false;
        }

        $parts = parse_url($url);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }
        if (! in_array(strtolower($parts['scheme']), self::ALLOWED_SCHEMES, true)) {
            return false;
        }
        // "https://trusted.example@evil.example" style links.
        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        // filter_var only understands ASCII; percent-encode non-ASCII (e.g. an
        // Arabic path segment) before the structural check.
        $ascii = preg_replace_callback('/[^\x21-\x7E]+/u', fn ($m) => rawurlencode($m[0]), $url) ?? $url;

        return filter_var($ascii, FILTER_VALIDATE_URL) !== false;
    }

    /** Return the URL only when it is safe; null otherwise. */
    public static function sanitize(?string $url): ?string
    {
        $url = $url === null ? null : trim($url);

        return self::isSafe($url) ? $url : null;
    }
}
