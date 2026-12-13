<?php

namespace CbEmailGuard\WordPress;

use CbEmailGuard\Domain\EmailPolicy;
use CbEmailGuard\Domain\Verdict;
use Closure;

/** Builds the policy (and loads the domain lists) on the first check of the request. */
final class LazyPolicy
{
    private ?EmailPolicy $policy = null;

    /** @param Closure(): EmailPolicy $factory */
    public function __construct(private readonly Closure $factory)
    {
    }

    public function check(string $email): Verdict
    {
        $this->policy ??= ($this->factory)();
        return $this->policy->check($email);
    }
}
