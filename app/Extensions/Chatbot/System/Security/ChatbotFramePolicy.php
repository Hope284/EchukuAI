<?php

declare(strict_types=1);

namespace App\Extensions\Chatbot\System\Security;

/**
 * Builds the CSP frame-ancestors directive for one external chatbot.
 *
 * An empty Trusted Domains setting deliberately preserves the current widget
 * behaviour (no additional parent-domain restriction). A non-empty but invalid
 * setting fails closed by allowing only same-origin framing.
 */
final class ChatbotFramePolicy
{
    public static function fromTrustedDomains(mixed $trustedDomains): ?string
    {
        if (is_string($trustedDomains)) {
            $decoded = json_decode($trustedDomains, true);
            $trustedDomains = is_array($decoded)
                ? $decoded
                : explode(',', $trustedDomains);
        }

        if (! is_array($trustedDomains)) {
            return null;
        }

        $hasConfiguredDomain = false;
        $origins = [];

        foreach ($trustedDomains as $trustedDomain) {
            if (! is_scalar($trustedDomain)) {
                continue;
            }

            $value = trim((string) $trustedDomain);
            if ($value === '') {
                continue;
            }

            $hasConfiguredDomain = true;

            // Wildcard entries are intentionally not accepted. The widget's
            // client-side allowlist uses exact hostnames as well.
            if (str_contains($value, '*')) {
                continue;
            }

            $url = preg_match('#^https?://#i', $value) === 1
                ? $value
                : 'https://' . ltrim($value, '/');

            $parts = parse_url($url);
            if (! is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
                continue;
            }

            $host = strtolower(rtrim((string) $parts['host'], '.'));
            $validHost = filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false
                || filter_var($host, FILTER_VALIDATE_IP) !== false;

            if (! $validHost) {
                continue;
            }

            // The public embed code uses hostname-based matching. Keep the CSP
            // origin in the same form and require HTTPS for external websites.
            $origins[] = 'https://' . $host;
        }

        if (! $hasConfiguredDomain) {
            return null;
        }

        $origins = array_values(array_unique($origins));

        return "frame-ancestors 'self'" . ($origins ? ' ' . implode(' ', $origins) : '');
    }
}
