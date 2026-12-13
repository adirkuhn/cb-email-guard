<?php

namespace CbEmailGuard\WordPress;

use CbEmailGuard\Domain\EmailPolicy;
use CbEmailGuard\Domain\Settings;
use CbEmailGuard\Infrastructure\DomainLists;
use CbEmailGuard\Infrastructure\SettingsStore;
use CbEmailGuard\WooCommerce\Forms;

final class Plugin
{
    public static function boot(): void
    {
        $settings = SettingsStore::load();
        // The 11k-domain disposable list is only read when an address is checked.
        $guard = new Guard($settings, new LazyPolicy(static fn() => EmailPolicy::from($settings, DomainLists::disposable(), DomainLists::relay())));

        if (is_admin()) {
            (new AdminMenu(new SettingsPage($settings), new LogPage()))->register();
        }
        (new CheckEndpoint($guard))->register();
        if ($settings->mode === Settings::MODE_OFF) {
            return;
        }
        (new Forms($guard))->register();
        if (!is_admin()) {
            (new Frontend($guard))->register();
        }
    }
}
