<?php

namespace CbEmailGuard\Domain;

/** What the policy decided about one address, and why. */
final class Verdict
{
    public const OK = 'ok';
    public const TYPO = 'typo';
    public const BLOCKED = 'blocked';
    public const INVALID = 'invalid';

    public const ALLOWED = 'allowed';
    public const RULE = 'rule';
    public const PLUS = 'plus';
    public const RELAY = 'relay';
    public const RESERVED = 'reserved';
    public const DISPOSABLE = 'disposable';

    public function __construct(
        public readonly string $status,
        public readonly ?string $reason = null,
        public readonly ?string $rule = null,
        public readonly ?string $suggestion = null,
    ) {
    }

    public function isBlocked(): bool
    {
        return $this->status === self::BLOCKED;
    }
}
