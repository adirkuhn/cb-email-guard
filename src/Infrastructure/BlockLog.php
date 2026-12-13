<?php

namespace CbEmailGuard\Infrastructure;

use CbEmailGuard\Domain\Verdict;

/** The last refused addresses, newest first, for the admin "Blocked" tab. */
final class BlockLog
{
    public const OPTION = 'cb_email_guard_log';
    private const KEEP = 200;

    public static function add(string $email, Verdict $verdict, string $context): void
    {
        $log = self::all();
        array_unshift($log, [
            'time' => time(),
            'email' => substr(trim($email), 0, 254),
            'status' => $verdict->status,
            'reason' => (string) $verdict->reason,
            'rule' => (string) $verdict->rule,
            'context' => $context,
        ]);
        update_option(self::OPTION, array_slice($log, 0, self::KEEP), false);
    }

    /** @return array<int,array{time:int,email:string,status:string,reason:string,rule:string,context:string}> */
    public static function all(): array
    {
        $log = get_option(self::OPTION, []);
        return is_array($log) ? array_values(array_filter($log, 'is_array')) : [];
    }

    public static function clear(): void
    {
        delete_option(self::OPTION);
    }
}
