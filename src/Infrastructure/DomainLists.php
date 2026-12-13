<?php

namespace CbEmailGuard\Infrastructure;

use CbEmailGuard\Domain\DomainList;

/** The bundled lists of disposable and relay (alias) email domains. */
final class DomainLists
{
    /** Forwarding / "hide my email" services. Apple's iCloud aliases use @icloud.com and cannot be told apart. */
    public const RELAY = [
        'duck.com', 'mozmail.com', 'privaterelay.appleid.com', 'simplelogin.com', 'simplelogin.co', 'simplelogin.fr',
        'aleeas.com', 'slmail.me', 'silomails.com', 'slmails.com', 'anonaddy.com', 'anonaddy.me', 'addy.io', 'addymail.com',
        'passmail.net', 'passmail.com', 'passinbox.com', 'passfwd.com', '33mail.com', 'relay.firefox.com',
    ];

    private static ?DomainList $disposable = null;

    public static function disposable(): DomainList
    {
        if (self::$disposable === null) {
            $lines = @file(dirname(__DIR__, 2) . '/data/disposable-domains.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            self::$disposable = new DomainList($lines === false ? [] : $lines);
        }
        return self::$disposable;
    }

    public static function relay(): DomainList
    {
        return new DomainList(self::RELAY);
    }
}
