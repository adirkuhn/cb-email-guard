<?php

namespace CbEmailGuard\WordPress;

use CbEmailGuard\Domain\Settings;
use CbEmailGuard\Domain\Verdict;
use CbEmailGuard\Infrastructure\BlockLog;
use CbEmailGuard\Infrastructure\WarnedEmails;

/**
 * Applies the policy to a submitted or typed address: who it applies to,
 * the customer's message, the "warn once" rule for typos and the block log.
 */
final class Guard
{
    private ?bool $manager = null;

    public function __construct(
        public readonly Settings $settings,
        private readonly LazyPolicy $policy,
    ) {
    }

    public function appliesTo(string $context): bool
    {
        $this->manager ??= current_user_can('manage_woocommerce');
        return $this->settings->appliesTo($context, $this->manager);
    }

    public function check(string $email): Verdict
    {
        return $this->policy->check($email);
    }

    /** Typed in a form (live hint): null when nothing should be shown. */
    public function hint(string $email, string $context): ?Verdict
    {
        if (!$this->appliesTo($context)) {
            return null;
        }
        $verdict = $this->policy->check($email);
        if ($verdict->status === Verdict::TYPO && $this->settings->typoMode === Settings::TYPO_SUGGEST) {
            // The customer has now seen the suggestion: submitting the address as typed is accepted.
            WarnedEmails::mark($email);
        }
        return in_array($verdict->status, [Verdict::BLOCKED, Verdict::TYPO], true) ? $verdict : null;
    }

    /** Submitted form: the error to show, or null to accept the address. */
    public function refusal(string $email, string $context): ?string
    {
        if (trim($email) === '' || !$this->appliesTo($context)) {
            return null;
        }
        $verdict = $this->policy->check($email);
        if ($verdict->status === Verdict::TYPO) {
            if ($this->settings->typoMode === Settings::TYPO_SUGGEST) {
                if (WarnedEmails::wasWarned($email)) {
                    return null;
                }
                WarnedEmails::mark($email);
                return $this->message($verdict, $email) . ' ' . __('Se o endereço estiver correto, envie novamente.', 'cb-email-guard');
            }
            BlockLog::add($email, $verdict, $context);
            return $this->message($verdict, $email);
        }
        if ($verdict->isBlocked()) {
            BlockLog::add($email, $verdict, $context);
            return $this->message($verdict, $email);
        }
        return null;
    }

    public function message(Verdict $verdict, string $email): string
    {
        $suggest = $verdict->suggestion !== null
            ? ($this->settings->typoMessage !== '' ? $this->settings->typoMessage : __('Você quis dizer {suggestion}?', 'cb-email-guard'))
            : '';
        if ($verdict->status === Verdict::TYPO) {
            $text = $suggest;
        } else {
            $blocked = $this->settings->blockedMessage !== ''
                ? $this->settings->blockedMessage
                : __('Não aceitamos este endereço de e-mail. Use outro endereço, por favor.', 'cb-email-guard');
            $text = trim($blocked . ' ' . $suggest);
        }

        return strtr($text, ['{email}' => esc_html($email), '{suggestion}' => esc_html((string) $verdict->suggestion)]);
    }
}
