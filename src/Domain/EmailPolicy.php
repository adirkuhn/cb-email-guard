<?php

namespace CbEmailGuard\Domain;

/**
 * Decides whether an address is accepted. Order: allow rules, reserved
 * domains that can never receive mail, block rules, suspicious "+tags",
 * relay services, disposable domains, and finally a typo suggestion. A
 * blocked address still carries a typo suggestion when there is one, so the
 * customer can fix it. A disposable-listed domain that is
 * a typo of a known provider is treated as a typo, not as disposable.
 */
final class EmailPolicy
{
    /** RFC 2606 / RFC 6761: never delivered, so only test bots and placeholders use them. */
    private const RESERVED = ['example.com', 'example.net', 'example.org', 'test', 'example', 'invalid', 'localhost'];

    /**
     * @param WildcardRule[] $allow
     * @param WildcardRule[] $block
     */
    public function __construct(
        private readonly array $allow,
        private readonly array $block,
        private readonly string $plusTags,
        private readonly ?DomainList $relay,
        private readonly ?DomainList $disposable,
        private readonly ?TypoSuggester $typos,
    ) {
    }

    public static function from(Settings $settings, DomainList $disposable, DomainList $relay): self
    {
        return new self(
            $settings->rules($settings->allowRules),
            $settings->rules($settings->blockRules),
            $settings->plusTags,
            $settings->blockRelay ? $relay : null,
            $settings->blockDisposable ? $disposable : null,
            $settings->typoMode === Settings::TYPO_OFF ? null : new TypoSuggester($settings->typoDomains),
        );
    }

    public function check(string $value): Verdict
    {
        $email = EmailAddress::parse($value);
        if ($email === null) {
            return new Verdict(Verdict::INVALID);
        }
        $normalized = $email->normalized();
        foreach ($this->allow as $rule) {
            if ($rule->matches($normalized)) {
                return new Verdict(Verdict::OK, Verdict::ALLOWED, $rule->text);
            }
        }

        if ((new DomainList(self::RESERVED))->contains($email->domain)) {
            return new Verdict(Verdict::BLOCKED, Verdict::RESERVED);
        }

        $domain = $this->typos?->suggest($email->domain);
        $suggestion = $domain !== null ? $email->withDomain($domain) : null;

        foreach ($this->block as $rule) {
            if ($rule->matches($normalized)) {
                return new Verdict(Verdict::BLOCKED, Verdict::RULE, $rule->text, $suggestion);
            }
        }
        if ($this->isBlockedTag($email->plusTag())) {
            return new Verdict(Verdict::BLOCKED, Verdict::PLUS, null, $suggestion);
        }
        if ($this->relay?->contains($email->domain)) {
            return new Verdict(Verdict::BLOCKED, Verdict::RELAY);
        }
        // Disposable lists include misspelt providers (hotmai.com): a real customer's typo, so suggest the fix.
        if ($suggestion === null && $this->disposable?->contains($email->domain)) {
            return new Verdict(Verdict::BLOCKED, Verdict::DISPOSABLE);
        }

        return $suggestion !== null ? new Verdict(Verdict::TYPO, Verdict::TYPO, null, $suggestion) : new Verdict(Verdict::OK);
    }

    /** Spam sign-ups use tags like "+18620" or "+.example.com"; people use words like "+shop". */
    private function isBlockedTag(?string $tag): bool
    {
        if ($tag === null || $this->plusTags === Settings::PLUS_ALLOW) {
            return false;
        }
        if ($this->plusTags === Settings::PLUS_BLOCK) {
            return true;
        }
        return $tag === '' || ctype_digit($tag) || str_contains($tag, '.');
    }
}
