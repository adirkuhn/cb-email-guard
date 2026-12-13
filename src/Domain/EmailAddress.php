<?php

namespace CbEmailGuard\Domain;

/** An address split into its local part (as typed) and its domain (lower case). */
final class EmailAddress
{
    private function __construct(
        public readonly string $local,
        public readonly string $domain,
    ) {
    }

    public static function parse(string $value): ?self
    {
        $value = trim($value);
        if (substr_count($value, '@') !== 1 || preg_match('/\s/', $value)) {
            return null;
        }
        [$local, $domain] = explode('@', $value);
        $domain = rtrim(strtolower($domain), '.');
        if ($local === '' || $domain === '' || !preg_match('/^[a-z0-9.-]+$/', $domain)) {
            return null;
        }

        return new self($local, $domain);
    }

    /** Lower-case form used for matching rules. */
    public function normalized(): string
    {
        return strtolower($this->local) . '@' . $this->domain;
    }

    /** Text after the first "+" of the local part, or null when there is none. */
    public function plusTag(): ?string
    {
        $at = strpos($this->local, '+');
        return $at === false ? null : substr($this->local, $at + 1);
    }

    public function withDomain(string $domain): string
    {
        return $this->local . '@' . $domain;
    }
}
