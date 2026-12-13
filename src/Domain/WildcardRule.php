<?php

namespace CbEmailGuard\Domain;

/**
 * One block or allow rule, as the shop owner types it:
 *  - a domain ("example.com"): every address there and at its subdomains;
 *  - an address pattern ("*+#@example.com"): * any text, ? one character, # one or more digits.
 */
final class WildcardRule
{
    private function __construct(
        public readonly string $text,
        private readonly string $regex,
    ) {
    }

    public static function parse(string $text): ?self
    {
        $text = strtolower(trim($text));
        if ($text === '' || preg_match('/\s/', $text) || substr_count($text, '@') > 1) {
            return null;
        }
        if (!str_contains($text, '@')) {
            if (!preg_match('/^[a-z0-9*?#-]+(\.[a-z0-9*?#-]+)+$/', $text)) {
                return null;
            }
            return new self($text, '/^[^@]+@(?:[^@]*\.)?' . self::pattern($text) . '$/');
        }
        [$local, $domain] = explode('@', $text);
        if ($local === '' || $domain === '' || !preg_match('/^[a-z0-9.*?#-]+$/', $domain)) {
            return null;
        }

        return new self($text, '/^' . self::pattern($local) . '@' . self::pattern($domain) . '$/');
    }

    public function matches(string $email): bool
    {
        return (bool) preg_match($this->regex, strtolower(trim($email)));
    }

    private static function pattern(string $text): string
    {
        return strtr(preg_quote($text, '/'), ['\*' => '.*', '\?' => '.', '\#' => '[0-9]+']);
    }
}
