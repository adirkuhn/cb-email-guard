<?php

namespace CbEmailGuard\WordPress;

/** WooCommerce → Proteção de e-mail, with two tabs: settings and blocked addresses. */
final class AdminMenu
{
    public const SLUG = 'cb-email-guard';

    public function __construct(
        private readonly SettingsPage $settings,
        private readonly LogPage $log,
    ) {
    }

    public function register(): void
    {
        add_action('admin_menu', function (): void {
            $hook = add_submenu_page(
                'woocommerce',
                __('Proteção de e-mail', 'cb-email-guard'),
                __('Proteção de e-mail', 'cb-email-guard'),
                'manage_woocommerce',
                self::SLUG,
                [$this, 'render']
            );
            add_action('load-' . $hook, [$this->settings, 'handleSave']);
            add_action('load-' . $hook, [$this->log, 'handleActions']);
            add_action('admin_print_styles-' . $hook, [$this, 'assets']);
        }, 61);
    }

    public static function url(string $tab, array $args = []): string
    {
        return add_query_arg(['page' => self::SLUG, 'tab' => $tab] + $args, admin_url('admin.php'));
    }

    public function assets(): void
    {
        $main = dirname(__DIR__, 2) . '/cb-email-guard.php';
        $version = (string) filemtime(dirname(__DIR__, 2) . '/assets/admin.js');
        wp_enqueue_style('cb-email-guard-admin', plugins_url('assets/admin.css', $main), [], $version);
        wp_enqueue_script('cb-email-guard-admin', plugins_url('assets/admin.js', $main), [], $version, ['in_footer' => true]);
        wp_localize_script('cb-email-guard-admin', 'cbEmailGuardAdmin', [
            'url' => rest_url(CheckEndpoint::NS . '/check'),
            'nonce' => wp_create_nonce('wp_rest'),
            'labels' => [
                'ok' => __('Aceito', 'cb-email-guard'),
                'typo' => __('Sugestão de correção', 'cb-email-guard'),
                'blocked' => __('Bloqueado', 'cb-email-guard'),
                'invalid' => __('Endereço inválido', 'cb-email-guard'),
                'inactive' => __('A proteção não está ativa para este formulário agora (veja Status).', 'cb-email-guard'),
                'customer' => __('O cliente vê:', 'cb-email-guard'),
                'rule' => __('Regra:', 'cb-email-guard'),
            ],
            'reasons' => LogPage::reasons(),
        ]);
    }

    public function render(): void
    {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }
        $tab = ($_GET['tab'] ?? '') === 'log' ? 'log' : 'settings';
        $count = count($this->log->entries());
        $tabs = ['settings' => __('Configurações', 'cb-email-guard'), 'log' => sprintf(__('Bloqueios (%d)', 'cb-email-guard'), $count)];

        echo '<div class="wrap cbeg-wrap"><h1 class="cbeg-heading">' . esc_html__('Proteção de e-mail', 'cb-email-guard') . '</h1><nav class="nav-tab-wrapper">';
        foreach ($tabs as $key => $label) {
            printf('<a class="nav-tab%s" href="%s">%s</a>', $key === $tab ? ' nav-tab-active' : '', esc_url(self::url($key)), esc_html($label));
        }
        echo '</nav><hr class="wp-header-end">';
        $tab === 'log' ? $this->log->render() : $this->settings->render();
        echo '</div>';
    }
}
