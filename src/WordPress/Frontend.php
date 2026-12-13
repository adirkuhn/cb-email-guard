<?php

namespace CbEmailGuard\WordPress;

/** Live hints under the email fields of the checkout and My account pages. */
final class Frontend
{
    private const FIELDS = ['checkout' => '#billing_email', 'register' => '#reg_email', 'account' => '#account_email'];

    public function __construct(private readonly Guard $guard)
    {
    }

    public function register(): void
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueue']);
    }

    public function enqueue(): void
    {
        if (!function_exists('is_checkout') || !(is_checkout() || is_account_page())) {
            return;
        }
        $fields = array_filter(self::FIELDS, fn(string $context) => $this->guard->appliesTo($context), ARRAY_FILTER_USE_KEY);
        if ($fields === []) {
            return;
        }
        $main = dirname(__DIR__, 2) . '/cb-email-guard.php';
        $dir = dirname(__DIR__, 2) . '/assets/';
        wp_enqueue_style('cb-email-guard', plugins_url('assets/frontend.css', $main), [], (string) filemtime($dir . 'frontend.css'));
        wp_enqueue_script('cb-email-guard', plugins_url('assets/frontend.js', $main), [], (string) filemtime($dir . 'frontend.js'), ['in_footer' => true, 'strategy' => 'defer']);
        wp_localize_script('cb-email-guard', 'cbEmailGuard', [
            'url' => rest_url(CheckEndpoint::NS . '/check'),
            'nonce' => wp_create_nonce('wp_rest'),
            'fields' => $fields,
            'use' => __('Usar', 'cb-email-guard'),
        ]);
    }
}
