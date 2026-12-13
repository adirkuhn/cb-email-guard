<?php

namespace CbEmailGuard\Domain;

/** Every option of the email guard, normalised. */
final class Settings
{
    public const MODE_OFF = 'off';
    public const MODE_ADMINS = 'admins';
    public const MODE_LIVE = 'live';

    public const TYPO_OFF = 'off';
    public const TYPO_SUGGEST = 'suggest';
    public const TYPO_BLOCK = 'block';

    public const PLUS_ALLOW = 'allow';
    public const PLUS_SUSPICIOUS = 'suspicious';
    public const PLUS_BLOCK = 'block';

    public const CONTEXTS = ['checkout', 'register', 'account'];

    /**
     * @param string[] $contexts
     * @param string[] $blockRules
     * @param string[] $allowRules
     * @param string[] $typoDomains
     * @param string[] $invalidRules lines that are not valid rules, shown in the admin
     */
    private function __construct(
        public readonly string $mode,
        public readonly array $contexts,
        public readonly string $typoMode,
        public readonly bool $blockDisposable,
        public readonly bool $blockRelay,
        public readonly string $plusTags,
        public readonly array $blockRules,
        public readonly array $allowRules,
        public readonly array $typoDomains,
        public readonly string $blockedMessage,
        public readonly string $typoMessage,
        public readonly array $invalidRules,
    ) {
    }

    /** @return array<string,mixed> */
    public static function defaults(): array
    {
        return [
            'mode' => self::MODE_ADMINS,
            'contexts' => self::CONTEXTS,
            'typo_mode' => self::TYPO_SUGGEST,
            'block_disposable' => true,
            'block_relay' => false,
            'plus_tags' => self::PLUS_SUSPICIOUS,
            'block_rules' => [],
            'allow_rules' => [],
            'typo_domains' => [],
            // Empty: the default text, translated into the visitor's language.
            'blocked_message' => '',
            'typo_message' => '',
        ];
    }

    /** @param array<string,mixed> $value */
    public static function fromArray(array $value): self
    {
        $value += self::defaults();
        $invalid = [];
        $block = self::ruleLines($value['block_rules'], $invalid);
        $allow = self::ruleLines($value['allow_rules'], $invalid);
        $typoDomains = array_values(array_filter(
            self::lines($value['typo_domains']),
            static fn(string $d) => (bool) preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $d)
        ));

        return new self(
            mode: self::oneOf($value['mode'], [self::MODE_OFF, self::MODE_ADMINS, self::MODE_LIVE], self::MODE_ADMINS),
            contexts: array_values(array_intersect(self::CONTEXTS, array_map('strval', (array) $value['contexts']))),
            typoMode: self::oneOf($value['typo_mode'], [self::TYPO_OFF, self::TYPO_SUGGEST, self::TYPO_BLOCK], self::TYPO_SUGGEST),
            blockDisposable: self::flag($value['block_disposable']),
            blockRelay: self::flag($value['block_relay']),
            plusTags: self::oneOf($value['plus_tags'], [self::PLUS_ALLOW, self::PLUS_SUSPICIOUS, self::PLUS_BLOCK], self::PLUS_SUSPICIOUS),
            blockRules: $block,
            allowRules: $allow,
            typoDomains: $typoDomains,
            blockedMessage: trim((string) $value['blocked_message']),
            typoMessage: trim((string) $value['typo_message']),
            invalidRules: $invalid,
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'mode' => $this->mode,
            'contexts' => $this->contexts,
            'typo_mode' => $this->typoMode,
            'block_disposable' => $this->blockDisposable,
            'block_relay' => $this->blockRelay,
            'plus_tags' => $this->plusTags,
            'block_rules' => $this->blockRules,
            'allow_rules' => $this->allowRules,
            'typo_domains' => $this->typoDomains,
            'blocked_message' => $this->blockedMessage,
            'typo_message' => $this->typoMessage,
        ];
    }

    public function isActiveFor(bool $isShopManager): bool
    {
        return $this->mode === self::MODE_LIVE || ($this->mode === self::MODE_ADMINS && $isShopManager);
    }

    public function appliesTo(string $context, bool $isShopManager): bool
    {
        return $this->isActiveFor($isShopManager) && in_array($context, $this->contexts, true);
    }

    /**
     * @param string[] $lines
     * @return WildcardRule[]
     */
    public function rules(array $lines): array
    {
        return array_values(array_filter(array_map([WildcardRule::class, 'parse'], $lines)));
    }

    /**
     * @param string[] $invalid collects lines that are not rules
     * @return string[]
     */
    private static function ruleLines(mixed $value, array &$invalid): array
    {
        $rules = [];
        foreach (self::lines($value) as $line) {
            if (WildcardRule::parse($line) === null) {
                $invalid[] = $line;
            } elseif (!in_array($line, $rules, true)) {
                $rules[] = $line;
            }
        }
        return $rules;
    }

    /** @return string[] non-empty, lower-case lines; "#" starts a comment line */
    private static function lines(mixed $value): array
    {
        $lines = is_array($value) ? $value : preg_split('/[\r\n,;]+/', (string) $value);
        $out = [];
        foreach ($lines as $line) {
            $line = strtolower(trim((string) $line));
            if ($line !== '' && !str_starts_with($line, '#') && !in_array($line, $out, true)) {
                $out[] = $line;
            }
        }
        return $out;
    }

    /** @param string[] $allowed */
    private static function oneOf(mixed $value, array $allowed, string $default): string
    {
        return in_array($value, $allowed, true) ? $value : $default;
    }

    private static function flag(mixed $value): bool
    {
        return $value === true || $value === 1 || $value === '1' || $value === 'yes' || $value === 'on';
    }
}
