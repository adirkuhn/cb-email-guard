<?php

namespace CbEmailGuard\Infrastructure;

use CbEmailGuard\Domain\Settings;

final class SettingsStore
{
    public const OPTION = 'cb_email_guard_settings';

    public static function load(): Settings
    {
        $value = get_option(self::OPTION, []);
        return Settings::fromArray(is_array($value) ? $value : []);
    }

    public static function save(Settings $settings): void
    {
        update_option(self::OPTION, $settings->toArray(), true);
    }
}
