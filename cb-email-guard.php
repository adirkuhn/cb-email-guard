<?php
/**
 * Plugin Name: CB Email Guard
 * Description: Catches mistyped email addresses ("Did you mean …@gmail.com?") and blocks disposable, anonymous-relay and spam sign-up addresses at checkout, registration and account changes. Settings: WooCommerce → Proteção de e-mail.
 * Version: 0.1.2
 * Requires PHP: 8.1
 * WC requires at least: 8.0
 * Text Domain: cb-email-guard
 */

defined('ABSPATH') || exit;

require_once __DIR__ . '/autoload.php';

add_action('before_woocommerce_init', static function (): void {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

add_action('plugins_loaded', static fn() => \CbEmailGuard\WordPress\Plugin::boot(), 20);
