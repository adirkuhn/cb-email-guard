<?php

namespace CbEmailGuard\WordPress;

use CbEmailGuard\Domain\Settings;
use CbEmailGuard\Domain\Verdict;
use CbEmailGuard\Infrastructure\BlockLog;
use CbEmailGuard\Infrastructure\SettingsStore;

/** WooCommerce → Proteção de e-mail → Bloqueios: the last refused addresses. */
final class LogPage
{
    private const NONCE = 'cb_email_guard_log';

    /** @return array<string,string> */
    public static function reasons(): array
    {
        return [
            Verdict::DISPOSABLE => __('Descartável', 'cb-email-guard'),
            Verdict::RELAY => __('E-mail anônimo', 'cb-email-guard'),
            Verdict::RESERVED => __('Domínio de teste', 'cb-email-guard'),
            Verdict::PLUS => __('+tag suspeita', 'cb-email-guard'),
            Verdict::RULE => __('Regra própria', 'cb-email-guard'),
            Verdict::TYPO => __('Erro de digitação', 'cb-email-guard'),
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public function entries(): array
    {
        return BlockLog::all();
    }

    public function handleActions(): void
    {
        $action = (string) ($_POST['cbeg_log_action'] ?? '');
        if ($action === '' || !current_user_can('manage_woocommerce')) {
            return;
        }
        check_admin_referer(self::NONCE);

        if ($action === 'clear') {
            BlockLog::clear();
        } elseif ($action === 'allow') {
            $email = sanitize_email(wp_unslash((string) ($_POST['email'] ?? '')));
            if ($email !== '') {
                $settings = SettingsStore::load()->toArray();
                $settings['allow_rules'][] = strtolower($email);
                SettingsStore::save(Settings::fromArray($settings));
            }
        }
        wp_safe_redirect(AdminMenu::url('log', ['done' => $action]));
        exit;
    }

    public function render(): void
    {
        $entries = $this->entries();
        $reasons = self::reasons();
        $contexts = ['checkout' => __('Compra', 'cb-email-guard'), 'register' => __('Cadastro', 'cb-email-guard'), 'account' => __('Minha conta', 'cb-email-guard')];

        if (($_GET['done'] ?? '') === 'allow') {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Endereço adicionado em "Sempre permitir".', 'cb-email-guard') . '</p></div>';
        }

        $week = array_filter($entries, static fn(array $e) => (int) $e['time'] > time() - WEEK_IN_SECONDS);
        $byReason = array_count_values(array_column($week, 'reason'));
        echo '<div class="cbeg-stats"><div class="cbeg-stat"><strong>' . count($week) . '</strong><span>' . esc_html__('últimos 7 dias', 'cb-email-guard') . '</span></div>';
        foreach ($reasons as $key => $label) {
            if (!empty($byReason[$key])) {
                printf('<div class="cbeg-stat"><strong>%d</strong><span>%s</span></div>', (int) $byReason[$key], esc_html($label));
            }
        }
        echo '</div>';

        if ($entries === []) {
            echo '<div class="cbeg-empty">' . esc_html__('Nenhum endereço bloqueado ainda.', 'cb-email-guard') . '</div>';
            return;
        }

        echo '<table class="widefat striped cbeg-table"><thead><tr><th>' . esc_html__('Quando', 'cb-email-guard') . '</th><th>' . esc_html__('E-mail', 'cb-email-guard') . '</th><th>' . esc_html__('Motivo', 'cb-email-guard') . '</th><th>' . esc_html__('Onde', 'cb-email-guard') . '</th><th></th></tr></thead><tbody>';
        foreach ($entries as $entry) {
            $reason = $reasons[$entry['reason']] ?? $entry['reason'];
            printf(
                '<tr><td title="%s">%s</td><td><code>%s</code></td><td><span class="cbeg-badge cbeg-badge-%s">%s</span>%s</td><td>%s</td><td>%s</td></tr>',
                esc_attr(wp_date('Y-m-d H:i:s', (int) $entry['time'])),
                esc_html(sprintf(__('há %s', 'cb-email-guard'), human_time_diff((int) $entry['time']))),
                esc_html($entry['email']),
                esc_attr($entry['reason']),
                esc_html($reason),
                $entry['rule'] !== '' ? ' <code>' . esc_html($entry['rule']) . '</code>' : '',
                esc_html($contexts[$entry['context']] ?? $entry['context']),
                $this->button('allow', __('Permitir', 'cb-email-guard'), ['email' => $entry['email']], 'button-small')
            );
        }
        echo '</tbody></table><p>' . $this->button('clear', __('Limpar lista', 'cb-email-guard'), [], 'button-link-delete') . '</p>';
    }

    /** @param array<string,string> $fields */
    private function button(string $action, string $label, array $fields, string $class): string
    {
        $hidden = '';
        foreach ($fields as $name => $value) {
            $hidden .= sprintf('<input type="hidden" name="%s" value="%s">', esc_attr($name), esc_attr($value));
        }
        return sprintf(
            '<form method="post" class="cbeg-inline">%s%s<button class="button %s" name="cbeg_log_action" value="%s">%s</button></form>',
            wp_nonce_field(self::NONCE, '_wpnonce', true, false),
            $hidden,
            esc_attr($class),
            esc_attr($action),
            esc_html($label)
        );
    }
}
