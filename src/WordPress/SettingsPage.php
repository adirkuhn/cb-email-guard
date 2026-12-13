<?php

namespace CbEmailGuard\WordPress;

use CbEmailGuard\Domain\Settings;
use CbEmailGuard\Infrastructure\DomainLists;
use CbEmailGuard\Infrastructure\SettingsStore;

/** WooCommerce → Proteção de e-mail → Configurações. */
final class SettingsPage
{
    private const NONCE = 'cb_email_guard_settings';

    public function __construct(private Settings $settings)
    {
    }

    public function handleSave(): void
    {
        if (!isset($_POST['cbeg_save']) || !current_user_can('manage_woocommerce')) {
            return;
        }
        check_admin_referer(self::NONCE);

        $input = wp_unslash((array) ($_POST['cbeg'] ?? []));
        $clean = [
            'contexts' => array_map('sanitize_key', (array) ($input['contexts'] ?? [])),
            'block_disposable' => !empty($input['block_disposable']),
            'block_relay' => !empty($input['block_relay']),
        ];
        foreach (['mode', 'typo_mode', 'plus_tags'] as $field) {
            $clean[$field] = sanitize_key((string) ($input[$field] ?? ''));
        }
        foreach (['block_rules', 'allow_rules', 'typo_domains'] as $field) {
            $clean[$field] = sanitize_textarea_field((string) ($input[$field] ?? ''));
        }
        foreach (['blocked_message', 'typo_message'] as $field) {
            $clean[$field] = sanitize_text_field((string) ($input[$field] ?? ''));
        }

        $this->settings = Settings::fromArray($clean);
        SettingsStore::save($this->settings);
        $invalid = $this->settings->invalidRules;
        if ($invalid !== []) {
            set_transient('cbeg_invalid_' . get_current_user_id(), $invalid, 300);
        }
        wp_safe_redirect(AdminMenu::url('settings', ['saved' => 1]));
        exit;
    }

    public function render(): void
    {
        $s = $this->settings;
        if (isset($_GET['saved'])) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Configurações salvas.', 'cb-email-guard') . '</p></div>';
            $invalid = get_transient('cbeg_invalid_' . get_current_user_id());
            if (is_array($invalid) && $invalid !== []) {
                delete_transient('cbeg_invalid_' . get_current_user_id());
                printf(
                    '<div class="notice notice-warning"><p>%s <code>%s</code></p></div>',
                    esc_html__('Estas linhas não são regras válidas e foram ignoradas:', 'cb-email-guard'),
                    implode('</code> <code>', array_map('esc_html', $invalid))
                );
            }
        }

        $this->tester();

        echo '<form method="post" class="cbeg-form">';
        wp_nonce_field(self::NONCE);

        $this->card(__('Status', 'cb-email-guard'), function () use ($s): void {
            $this->segment('mode', $s->mode, [
                Settings::MODE_OFF => [__('Desligado', 'cb-email-guard'), __('Nenhum endereço é verificado.', 'cb-email-guard')],
                Settings::MODE_ADMINS => [__('Teste (só administradores)', 'cb-email-guard'), __('Vale só para gestores da loja logados.', 'cb-email-guard')],
                Settings::MODE_LIVE => [__('Ativo para clientes', 'cb-email-guard'), __('Vale para todos os visitantes.', 'cb-email-guard')],
            ]);
            echo '<div class="cbeg-field cbeg-wide"><span>' . esc_html__('Onde verificar', 'cb-email-guard') . '</span><div class="cbeg-pills">';
            $contexts = [
                'checkout' => __('Finalizar compra', 'cb-email-guard'),
                'register' => __('Criar conta', 'cb-email-guard'),
                'account' => __('Alterar e-mail em Minha conta', 'cb-email-guard'),
            ];
            foreach ($contexts as $value => $label) {
                printf(
                    '<label><input type="checkbox" name="cbeg[contexts][]" value="%s"%s><span>%s</span></label>',
                    esc_attr($value),
                    checked(in_array($value, $s->contexts, true), true, false),
                    esc_html($label)
                );
            }
            echo '</div></div>';
        });

        $this->card(__('Erros de digitação', 'cb-email-guard'), function () use ($s): void {
            $this->segment('typo_mode', $s->typoMode, [
                Settings::TYPO_OFF => [__('Não sugerir', 'cb-email-guard'), __('Aceita o endereço como foi digitado.', 'cb-email-guard')],
                Settings::TYPO_SUGGEST => [__('Sugerir (recomendado)', 'cb-email-guard'), __('Mostra "Você quis dizer…?" e aceita no segundo envio.', 'cb-email-guard')],
                Settings::TYPO_BLOCK => [__('Exigir correção', 'cb-email-guard'), __('Recusa até o cliente corrigir. Pode recusar domínios reais parecidos.', 'cb-email-guard')],
            ]);
            $this->textarea('typo_domains', __('Domínios extras para sugestões', 'cb-email-guard'), implode("\n", $s->typoDomains), __('Um por linha. Já incluídos:', 'cb-email-guard') . ' gmail.com, hotmail.com, outlook.com, live.nl, yahoo.com.br, icloud.com, kpnmail.nl, ziggo.nl…', 'example.nl');
        });

        $this->card(__('Bloqueios automáticos', 'cb-email-guard'), function () use ($s): void {
            $this->toggle('block_disposable', $s->blockDisposable, __('Bloquear e-mails descartáveis', 'cb-email-guard'), sprintf(
                __('Lista com %s domínios temporários (mailinator, yopmail, 10minutemail…), atualizada a cada versão do plugin.', 'cb-email-guard'),
                number_format_i18n(DomainLists::disposable()->count())
            ));
            $this->toggle('block_relay', $s->blockRelay, __('Bloquear serviços de e-mail anônimo', 'cb-email-guard'), __('Endereços de encaminhamento:', 'cb-email-guard') . ' ' . implode(', ', array_slice(DomainLists::RELAY, 0, 8)) . '… ' . __('O "Ocultar meu e-mail" da Apple usa @icloud.com e não é detectado. Clientes reais usam esses serviços.', 'cb-email-guard'));
            echo '<div class="cbeg-field cbeg-wide"><span>' . esc_html__('Endereços com +tag (ana+loja@gmail.com)', 'cb-email-guard') . '</span></div>';
            $this->segment('plus_tags', $s->plusTags, [
                Settings::PLUS_ALLOW => [__('Permitir todos', 'cb-email-guard'), __('Qualquer +tag é aceita.', 'cb-email-guard')],
                Settings::PLUS_SUSPICIOUS => [__('Bloquear suspeitos (recomendado)', 'cb-email-guard'), __('Recusa +números e +.domínio, comuns em cadastros falsos (john+12345@…). Aceita +palavra.', 'cb-email-guard')],
                Settings::PLUS_BLOCK => [__('Bloquear todos', 'cb-email-guard'), __('Recusa qualquer endereço com +.', 'cb-email-guard')],
            ]);
        });

        $this->card(__('Regras próprias', 'cb-email-guard'), function () use ($s): void {
            echo '<p class="cbeg-hint cbeg-wide">' . wp_kses(
                __('Uma regra por linha. Um domínio (<code>example.com</code>) vale para todos os endereços dele e dos subdomínios. Num endereço use <code>*</code> = qualquer texto, <code>?</code> = um caractere, <code>#</code> = um ou mais números. Ex.: <code>*+#@mail.example.org</code>, <code>john+*@example.com</code>.', 'cb-email-guard'),
                ['code' => []]
            ) . '</p>';
            $this->textarea('block_rules', __('Bloquear', 'cb-email-guard'), implode("\n", $s->blockRules), '', "example.com\n*+#@mail.example.org", 8);
            $this->textarea('allow_rules', __('Sempre permitir (vale mais que qualquer bloqueio)', 'cb-email-guard'), implode("\n", $s->allowRules), '', "cliente+loja@gmail.com\nempresa-parceira.nl", 8);
        });

        $this->card(__('Mensagens para o cliente', 'cb-email-guard'), function () use ($s): void {
            echo '<p class="cbeg-hint cbeg-wide">' . esc_html__('Vazio = texto padrão, traduzido no idioma do visitante. Variáveis: {email} {suggestion}.', 'cb-email-guard') . '</p>';
            $this->input('blocked_message', __('Endereço bloqueado', 'cb-email-guard'), $s->blockedMessage, __('Não aceitamos este endereço de e-mail. Use outro endereço, por favor.', 'cb-email-guard'));
            $this->input('typo_message', __('Sugestão de correção', 'cb-email-guard'), $s->typoMessage, __('Você quis dizer {suggestion}?', 'cb-email-guard'));
        });

        echo '<div class="cbeg-submit"><button type="submit" name="cbeg_save" value="1" class="button button-primary button-hero">' . esc_html__('Salvar configurações', 'cb-email-guard') . '</button></div></form>';
    }

    private function tester(): void
    {
        echo '<section class="cbeg-card cbeg-tester"><h2>' . esc_html__('Testar um endereço', 'cb-email-guard') . '</h2>';
        echo '<div class="cbeg-tester-row"><input type="email" id="cbeg-test-email" class="regular-text" placeholder="john+12345@example.com" autocomplete="off">';
        echo '<select id="cbeg-test-context">';
        foreach (['checkout' => __('Finalizar compra', 'cb-email-guard'), 'register' => __('Criar conta', 'cb-email-guard'), 'account' => __('Minha conta', 'cb-email-guard')] as $value => $label) {
            printf('<option value="%s">%s</option>', esc_attr($value), esc_html($label));
        }
        echo '</select></div><div id="cbeg-test-result" class="cbeg-result" aria-live="polite"></div>';
        echo '<p class="cbeg-hint">' . esc_html__('Usa as regras salvas. Salve antes de testar uma mudança.', 'cb-email-guard') . '</p></section>';
    }

    private function card(string $title, callable $body): void
    {
        echo '<section class="cbeg-card"><h2>' . esc_html($title) . '</h2><div class="cbeg-grid">';
        $body();
        echo '</div></section>';
    }

    /** @param array<string,array{0:string,1:string}> $options */
    private function segment(string $name, string $current, array $options): void
    {
        echo '<div class="cbeg-segment">';
        foreach ($options as $value => [$label, $help]) {
            printf(
                '<label class="cbeg-option"><input type="radio" name="cbeg[%1$s]" value="%2$s"%3$s><strong>%4$s</strong><small>%5$s</small></label>',
                esc_attr($name),
                esc_attr($value),
                checked($current, $value, false),
                esc_html($label),
                esc_html($help)
            );
        }
        echo '</div>';
    }

    private function toggle(string $name, bool $on, string $label, string $help): void
    {
        printf(
            '<label class="cbeg-toggle cbeg-wide"><input type="checkbox" name="cbeg[%s]" value="1"%s><span class="cbeg-switch" aria-hidden="true"></span><span><strong>%s</strong><small>%s</small></span></label>',
            esc_attr($name),
            checked($on, true, false),
            esc_html($label),
            esc_html($help)
        );
    }

    private function textarea(string $name, string $label, string $value, string $help = '', string $placeholder = '', int $rows = 4): void
    {
        printf(
            '<label class="cbeg-field"><span>%s</span><textarea name="cbeg[%s]" rows="%d" placeholder="%s" spellcheck="false" class="code">%s</textarea>%s</label>',
            esc_html($label),
            esc_attr($name),
            $rows,
            esc_attr($placeholder),
            esc_textarea($value),
            $help !== '' ? '<small>' . esc_html($help) . '</small>' : ''
        );
    }

    private function input(string $name, string $label, string $value, string $placeholder): void
    {
        printf(
            '<label class="cbeg-field cbeg-wide"><span>%s</span><input type="text" name="cbeg[%s]" value="%s" placeholder="%s"></label>',
            esc_html($label),
            esc_attr($name),
            esc_attr($value),
            esc_attr($placeholder)
        );
    }
}
