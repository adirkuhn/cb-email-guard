<?php

use CbEmailGuard\Domain\Settings;
use CbEmailGuard\Domain\WildcardRule;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase
{
    public function test_defaults_are_safe(): void
    {
        $s = Settings::fromArray([]);
        $this->assertSame(Settings::MODE_ADMINS, $s->mode);
        $this->assertSame(['checkout', 'register', 'account'], $s->contexts);
        $this->assertSame([Settings::TYPO_SUGGEST, true, false, Settings::PLUS_SUSPICIOUS], [$s->typoMode, $s->blockDisposable, $s->blockRelay, $s->plusTags]);
    }

    public function test_invalid_values_fall_back_and_rules_are_cleaned(): void
    {
        $s = Settings::fromArray(['mode' => 'x', 'typo_mode' => 'x', 'plus_tags' => 'x', 'contexts' => ['checkout', 'nope'], 'block_rules' => "  example.com \n\n#comment\n*+#@mail.example.org\nexample.com\nbad rule"]);
        $this->assertSame([Settings::MODE_ADMINS, Settings::TYPO_SUGGEST, Settings::PLUS_SUSPICIOUS, ['checkout']], [$s->mode, $s->typoMode, $s->plusTags, $s->contexts]);
        $this->assertSame(['example.com', '*+#@mail.example.org'], $s->blockRules);
        $this->assertSame(['bad rule'], $s->invalidRules);
    }

    public function test_round_trip(): void
    {
        $s = Settings::fromArray(['mode' => 'live', 'block_relay' => '1', 'block_rules' => "a.com\n*+#@b.org", 'allow_rules' => 'x@a.com', 'typo_domains' => 'c.nl', 'blocked_message' => 'Nope {email}']);
        $this->assertEquals($s, Settings::fromArray($s->toArray()));
    }

    public function test_activity_by_mode_and_context(): void
    {
        $this->assertFalse(Settings::fromArray(['mode' => 'off'])->appliesTo('checkout', true));
        $this->assertTrue(Settings::fromArray(['mode' => 'admins'])->appliesTo('checkout', true));
        $this->assertFalse(Settings::fromArray(['mode' => 'admins'])->appliesTo('checkout', false));
        $this->assertTrue(Settings::fromArray(['mode' => 'live'])->appliesTo('register', false));
        $this->assertFalse(Settings::fromArray(['mode' => 'live', 'contexts' => ['checkout']])->appliesTo('account', false));
    }

    public function test_wildcard_syntax(): void
    {
        $this->assertNull(WildcardRule::parse('has space'));
        $this->assertNull(WildcardRule::parse('a@b@c'));
        $this->assertTrue(WildcardRule::parse('*@*.example.org')->matches('p1@mail.example.org'));
        $this->assertFalse(WildcardRule::parse('*@*.example.org')->matches('p1@example.org'));
        $this->assertTrue(WildcardRule::parse('example.org')->matches('p1@mail.example.org'));
        $this->assertFalse(WildcardRule::parse('example.org')->matches('p1@notexample.org'));
        $this->assertTrue(WildcardRule::parse('x@a.com')->matches('X@A.COM'));
    }
}
