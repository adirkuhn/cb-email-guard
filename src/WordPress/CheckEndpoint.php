<?php

namespace CbEmailGuard\WordPress;

use CbEmailGuard\Domain\Settings;
use CbEmailGuard\Domain\Verdict;
use WP_REST_Request;
use WP_REST_Response;

/**
 * POST /wp-json/cb-email-guard/v1/check — live hint for an address typed in a form.
 * Contract: openapi.yaml. Requests are validated by the route's args, responses
 * are built only by response().
 */
final class CheckEndpoint
{
    public const NS = 'cb-email-guard/v1';

    public function __construct(private readonly Guard $guard)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            register_rest_route(self::NS, '/check', [
                'methods' => 'POST',
                'permission_callback' => '__return_true',
                'callback' => [$this, 'handle'],
                'args' => [
                    'email' => ['type' => 'string', 'required' => true, 'maxLength' => 254],
                    'context' => ['type' => 'string', 'enum' => Settings::CONTEXTS, 'default' => 'checkout'],
                    'lang' => ['type' => 'string', 'pattern' => '^[a-z]{2}([-_][A-Za-z]{2})?$'],
                    'explain' => ['type' => 'boolean', 'default' => false],
                ],
            ]);
        });
    }

    public function handle(WP_REST_Request $request): WP_REST_Response
    {
        $email = trim((string) $request['email']);
        $switched = $this->switchLocale((string) ($request['lang'] ?? ''));

        if ($request['explain'] && current_user_can('manage_woocommerce')) {
            // Admin tester: the saved rules, whatever the mode.
            $verdict = $this->guard->check($email);
            $body = $this->response($verdict, $email) + [
                'reason' => $verdict->reason,
                'rule' => $verdict->rule,
                'active' => $this->guard->appliesTo((string) $request['context']),
            ];
        } else {
            $body = $this->response($this->guard->hint($email, (string) $request['context']), $email);
        }

        if ($switched) {
            restore_previous_locale();
        }
        $response = new WP_REST_Response($body);
        $response->header('Cache-Control', 'no-store');
        return $response;
    }

    /** @return array{status:string,message:string,suggestion:?string} */
    private function response(?Verdict $verdict, string $email): array
    {
        if ($verdict === null || in_array($verdict->status, [Verdict::OK, Verdict::INVALID], true)) {
            return ['status' => $verdict->status ?? Verdict::OK, 'message' => '', 'suggestion' => null];
        }
        return [
            'status' => $verdict->status,
            'message' => wp_strip_all_tags($this->guard->message($verdict, $email)),
            'suggestion' => $verdict->suggestion,
        ];
    }

    private function switchLocale(string $lang): bool
    {
        $locale = str_replace('-', '_', $lang);
        if ($locale === '' || $locale === determine_locale() || !in_array($locale, get_available_languages(), true)) {
            return false;
        }
        return switch_to_locale($locale);
    }
}
