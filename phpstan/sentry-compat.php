<?php
declare(strict_types=1);

// PHPStan scans these declarations for the SDK major that is not installed.
namespace Sentry\State;

interface HubInterface
{
    /** @param callable(Scope): void $callback */
    public function configureScope(callable $callback): void;
}

class Hub implements HubInterface
{
    public function configureScope(callable $callback): void {}
    public function pushScope(): Scope {}
}

namespace Sentry;

/** @param callable(State\Scope): void $callback */
function configureIsolationScope(callable $callback): void {}
function pushIsolationScope(): State\Scope {}
function popIsolationScope(): bool {}
