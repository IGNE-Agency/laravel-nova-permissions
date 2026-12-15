<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Rules;

use Illuminate\Support\ServiceProvider;

/**
 * Binds the default role edit rule. An app binds its own subclass to code its own rules.
 */
final class RuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bindIf(RoleEditRule::class);
    }
}
