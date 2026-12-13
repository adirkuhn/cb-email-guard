<?php

namespace CbEmailGuard\Infrastructure;

/** Addresses whose typo suggestion was already shown; the next submit accepts them. */
final class WarnedEmails
{
    private const TTL = 2 * HOUR_IN_SECONDS;

    public static function mark(string $email): void
    {
        set_transient(self::key($email), 1, self::TTL);
    }

    public static function wasWarned(string $email): bool
    {
        return (bool) get_transient(self::key($email));
    }

    private static function key(string $email): string
    {
        return 'cbeg_w_' . md5(strtolower(trim($email)));
    }
}
