<?php

use CbEmailGuard\Domain\DomainList;
use CbEmailGuard\Domain\EmailPolicy;
use CbEmailGuard\Domain\Settings;
use CbEmailGuard\Domain\Verdict;
use PHPUnit\Framework\TestCase;

final class EmailPolicyTest extends TestCase
{
    private static function policy(array $settings = []): EmailPolicy
    {
        return EmailPolicy::from(
            Settings::fromArray($settings),
            new DomainList(['mailinator.com', 'yopmail.com', 'hotmai.com']),
            new DomainList(['duck.com', 'anonaddy.com'])
        );
    }

    public function test_a_normal_address_is_accepted(): void
    {
        $verdict = self::policy()->check('Ana.Silva@Gmail.com');
        $this->assertSame(Verdict::OK, $verdict->status);
        $this->assertNull($verdict->suggestion);
    }

    public function test_an_unparseable_address_is_left_to_woocommerce(): void
    {
        $this->assertSame(Verdict::INVALID, self::policy()->check('ana@')->status);
        $this->assertSame(Verdict::INVALID, self::policy()->check('no-at-sign')->status);
        $this->assertSame(Verdict::INVALID, self::policy()->check('a@b@c.com')->status);
    }

    public function test_reserved_domains_that_can_never_receive_mail_are_blocked(): void
    {
        // RFC 2606 / RFC 6761: test bots fill checkouts with checkout.test@example.com.
        foreach (['checkout.test@example.com', 'a@EXAMPLE.org', 'a@shop.example.net', 'a@shop.test', 'a@x.example', 'a@x.invalid', 'a@localhost'] as $address) {
            $verdict = self::policy(['block_disposable' => false, 'block_relay' => false, 'plus_tags' => 'allow'])->check($address);
            $this->assertSame([Verdict::BLOCKED, Verdict::RESERVED], [$verdict->status, $verdict->reason], $address);
        }
    }

    public function test_real_domains_that_look_like_reserved_ones_are_accepted(): void
    {
        foreach (['ana@example-shop.com', 'ana@test.com', 'ana@mytest.nl', 'ana@examples.com'] as $address) {
            $this->assertSame(Verdict::OK, self::policy()->check($address)->status, $address);
        }
    }

    public function test_an_allow_rule_still_admits_a_reserved_domain(): void
    {
        $this->assertSame(Verdict::OK, self::policy(['allow_rules' => 'example.com'])->check('qa@example.com')->status);
    }

    public function test_disposable_domains_and_their_subdomains_are_blocked(): void
    {
        $verdict = self::policy()->check('x@mailinator.com');
        $this->assertSame([Verdict::BLOCKED, Verdict::DISPOSABLE], [$verdict->status, $verdict->reason]);
        $this->assertSame(Verdict::BLOCKED, self::policy()->check('x@inbox.yopmail.com')->status);
        $this->assertSame(Verdict::OK, self::policy(['block_disposable' => false])->check('x@mailinator.com')->status);
    }

    public function test_a_listed_disposable_domain_that_is_a_typo_is_treated_as_a_typo(): void
    {
        // Disposable lists include typo domains like hotmai.com; real customers land there by mistake.
        $verdict = self::policy()->check('ana@hotmai.com');
        $this->assertSame(Verdict::TYPO, $verdict->status);
        $this->assertSame('ana@hotmail.com', $verdict->suggestion);

        $this->assertSame(Verdict::TYPO, self::policy(['typo_mode' => 'block'])->check('ana@hotmai.com')->status);
        $this->assertSame(Verdict::DISPOSABLE, self::policy(['typo_mode' => 'off'])->check('ana@hotmai.com')->reason);
        $this->assertSame(Verdict::DISPOSABLE, self::policy()->check('ana@mailinator.com')->reason);
    }

    public function test_a_blocked_rule_that_is_a_typo_still_offers_the_fix(): void
    {
        $verdict = self::policy(['block_rules' => "hotmai.com"])->check('ana@hotmai.com');
        $this->assertSame(Verdict::BLOCKED, $verdict->status);
        $this->assertSame('ana@hotmail.com', $verdict->suggestion);
    }

    public function test_relay_services_are_blocked_only_when_switched_on(): void
    {
        $this->assertSame(Verdict::OK, self::policy()->check('abc@duck.com')->status);
        $verdict = self::policy(['block_relay' => true])->check('shop@ana.anonaddy.com');
        $this->assertSame([Verdict::BLOCKED, Verdict::RELAY], [$verdict->status, $verdict->reason]);
    }

    public function test_suspicious_plus_tags_are_blocked_by_default(): void
    {
        foreach (['john+12345@zebramail.nl', 'p123456+654321@mail.zebramail.org', 'jan+.spam.example@zebramail.cz', 'ana+@gmail.com'] as $email) {
            $verdict = self::policy()->check($email);
            $this->assertSame([Verdict::BLOCKED, Verdict::PLUS], [$verdict->status, $verdict->reason], $email);
        }
        $this->assertSame(Verdict::OK, self::policy()->check('ana+cantinho@gmail.com')->status);
    }

    public function test_plus_tags_can_be_allowed_or_all_blocked(): void
    {
        $this->assertSame(Verdict::OK, self::policy(['plus_tags' => 'allow'])->check('john+12345@zebramail.nl')->status);
        $this->assertSame(Verdict::BLOCKED, self::policy(['plus_tags' => 'block'])->check('ana+cantinho@gmail.com')->status);
    }

    public function test_block_rules_take_domains_and_wildcard_patterns(): void
    {
        $policy = self::policy(['plus_tags' => 'allow', 'block_rules' => "zebramail.nl\n*+#@mail.zebramail.org\nspam?@zebramail.org"]);

        $verdict = $policy->check('john@mail.zebramail.nl');
        $this->assertSame([Verdict::BLOCKED, Verdict::RULE, 'zebramail.nl'], [$verdict->status, $verdict->reason, $verdict->rule]);
        $this->assertSame('*+#@mail.zebramail.org', $policy->check('p123456+654321@mail.zebramail.org')->rule);
        $this->assertSame(Verdict::OK, $policy->check('p123456+abc@mail.zebramail.org')->status);
        $this->assertSame(Verdict::BLOCKED, $policy->check('SPAM1@zebramail.org')->status);
        $this->assertSame(Verdict::OK, $policy->check('spam12@zebramail.org')->status);
    }

    public function test_allow_rules_win_over_every_block(): void
    {
        $policy = self::policy(['allow_rules' => "x@mailinator.com\nzebramail.nl", 'block_rules' => 'zebramail.nl']);

        $this->assertSame([Verdict::OK, Verdict::ALLOWED], [$policy->check('x@mailinator.com')->status, $policy->check('x@mailinator.com')->reason]);
        $this->assertSame(Verdict::OK, $policy->check('john+12345@zebramail.nl')->status);
        $this->assertSame(Verdict::BLOCKED, $policy->check('y@mailinator.com')->status);
    }

    public function test_typos_are_suggested_keeping_the_local_part(): void
    {
        $cases = [
            'Ana.Silva@gamil.com' => 'Ana.Silva@gmail.com',
            'ana@hotmial.com' => 'ana@hotmail.com',
            'ana@outlok.com' => 'ana@outlook.com',
            'ana@gmail.con' => 'ana@gmail.com',
            'ana@gmailcom' => 'ana@gmail.com',
            'ana@gmail.nl' => 'ana@gmail.com',
            'ana@yaho.com.br' => 'ana@yahoo.com.br',
            'ana@icloud.co' => 'ana@icloud.com',
            'ana@gmail.om' => 'ana@gmail.com',
            'ana@gmaill.com' => 'ana@gmail.com',
            'ana@gmx.nrt' => 'ana@gmx.net',
            'ana@yahoo.br' => 'ana@yahoo.com.br',
            'ana@hotmail.br' => 'ana@hotmail.com.br',
        ];
        foreach ($cases as $typed => $suggestion) {
            $verdict = self::policy()->check($typed);
            $this->assertSame([Verdict::TYPO, $suggestion], [$verdict->status, $verdict->suggestion], $typed);
        }
    }

    public function test_known_or_distant_domains_get_no_suggestion(): void
    {
        foreach (['ana@hotmail.nl', 'ana@live.nl', 'ana@shop.example.nl', 'ana@company.nl', 'ana@hotmail.be', 'ana@outlook.fr', 'ana@outlook.pt', 'ana@live.fr', 'ana@yahoo.fr', 'ana@gmx.at', 'ana@mail.com', 'ana@protonmail.ch'] as $email) {
            $this->assertSame(Verdict::OK, self::policy()->check($email)->status, $email);
        }
    }

    public function test_extra_typo_domains_and_typo_mode_off(): void
    {
        $this->assertSame('ana@ziggo.nl', self::policy()->check('ana@zigo.nl')->suggestion);
        $this->assertSame('ana@acme-shop.nl', self::policy(['typo_domains' => 'acme-shop.nl'])->check('ana@acme-shp.nl')->suggestion);
        $this->assertSame(Verdict::OK, self::policy(['typo_mode' => 'off'])->check('ana@gamil.com')->status);
    }
}
