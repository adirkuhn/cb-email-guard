<?php

namespace CbEmailGuard\WooCommerce;

use CbEmailGuard\WordPress\Guard;
use WP_Error;

/** Checks the address on checkout (classic and Store API), registration and account details. */
final class Forms
{
    public function __construct(private readonly Guard $guard)
    {
    }

    public function register(): void
    {
        add_action('woocommerce_after_checkout_validation', [$this, 'checkout'], 20, 2);
        add_action('woocommerce_store_api_checkout_update_order_from_request', [$this, 'storeApi'], 20, 1);
        add_filter('woocommerce_registration_errors', [$this, 'registration'], 20, 3);
        add_filter('registration_errors', [$this, 'registration'], 20, 3);
        add_action('woocommerce_save_account_details_errors', [$this, 'account'], 20, 2);
    }

    public function checkout(mixed $data, mixed $errors): void
    {
        $message = $this->guard->refusal((string) ($data['billing_email'] ?? ''), 'checkout');
        if ($message !== null && $errors instanceof WP_Error) {
            $errors->add('cb_email_guard', $message, ['id' => 'billing_email']);
        }
    }

    public function storeApi(mixed $order): void
    {
        if (!$order instanceof \WC_Order || !class_exists(\Automattic\WooCommerce\StoreApi\Exceptions\RouteException::class)) {
            return;
        }
        $message = $this->guard->refusal($order->get_billing_email(), 'checkout');
        if ($message !== null) {
            throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException('cb_email_guard', wp_strip_all_tags($message), 400);
        }
    }

    public function registration(mixed $errors, mixed $username = '', mixed $email = ''): mixed
    {
        $message = $this->guard->refusal((string) $email, 'register');
        if ($message !== null && $errors instanceof WP_Error) {
            $errors->add('cb_email_guard', $message);
        }
        return $errors;
    }

    public function account(mixed $errors, mixed $user): void
    {
        $email = is_object($user) ? (string) ($user->user_email ?? '') : '';
        // Only a changed address is checked: customers keep the address they already have.
        if ($email === '' || strcasecmp($email, (string) wp_get_current_user()->user_email) === 0) {
            return;
        }
        $message = $this->guard->refusal($email, 'account');
        if ($message !== null && $errors instanceof WP_Error) {
            $errors->add('cb_email_guard', $message);
        }
    }
}
