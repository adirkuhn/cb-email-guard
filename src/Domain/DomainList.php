<?php

namespace CbEmailGuard\Domain;

/** A set of domains; a domain also covers its subdomains. */
final class DomainList
{
    /** @var array<string,true> */
    private readonly array $domains;

    /** @param iterable<string> $domains */
    public function __construct(iterable $domains)
    {
        $set = [];
        foreach ($domains as $domain) {
            $domain = strtolower(trim((string) $domain));
            if ($domain !== '' && $domain[0] !== '#') {
                $set[$domain] = true;
            }
        }
        $this->domains = $set;
    }

    public function contains(string $domain): bool
    {
        for ($at = strtolower($domain); $at !== ''; $at = (string) substr($at, (int) strpos($at, '.') + 1)) {
            if (isset($this->domains[$at])) {
                return true;
            }
            if (!str_contains($at, '.')) {
                return false;
            }
        }
        return false;
    }

    public function count(): int
    {
        return count($this->domains);
    }
}
