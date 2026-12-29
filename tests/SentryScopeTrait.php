<?php
declare(strict_types=1);

namespace DR\SymfonyTraceBundle\Tests;

use ReflectionClass;
use ReflectionProperty;
use Sentry\State\Hub;
use Sentry\State\Scope;
use function Sentry\popIsolationScope;
use function Sentry\pushIsolationScope;

trait SentryScopeTrait
{
    private bool $pushedIsolationScope = false;

    private function pushScope(?Hub $hub): Scope
    {
        if ($hub !== null) {
            return $hub->pushScope();
        }

        $scope = pushIsolationScope();
        $this->pushedIsolationScope = true;
        $scope->clear();
        return $scope;
    }

    protected function tearDown(): void
    {
        if ($this->pushedIsolationScope) {
            popIsolationScope();
        }
        parent::tearDown();
    }

    /** @return array<mixed> */
    private static function tags(Scope $scope): array
    {
        $data = $scope;
        if ((new ReflectionClass($scope))->hasProperty('scopeData')) {
            $data = (new ReflectionProperty($scope, 'scopeData'))->getValue($scope);
            static::assertIsObject($data);
        }

        $tags = (new ReflectionProperty($data, 'tags'))->getValue($data);
        static::assertIsArray($tags);
        return $tags;
    }
}
