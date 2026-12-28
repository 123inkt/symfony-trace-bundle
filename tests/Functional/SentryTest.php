<?php

declare(strict_types=1);

namespace DR\SymfonyTraceBundle\Tests\Functional;

use Exception;
use PHPUnit\Framework\Attributes\CoversNothing;
use ReflectionClass;
use ReflectionProperty;
use Sentry\State\Hub;
use Sentry\State\Scope;

use function Sentry\popIsolationScope;
use function Sentry\pushIsolationScope;

#[CoversNothing]
class SentryTest extends AbstractWebTestCase
{
    protected function tearDown(): void
    {
        popIsolationScope();
        parent::tearDown();
    }

    /**
     * @throws Exception
     */
    public function testTraceIdIsAddedToSentryScope(): void
    {
        $client = self::createClient();
        $hub    = null;
        if (class_exists(Hub::class)) {
            $hub = self::getContainer()->get('test.sentry.hub');
            static::assertInstanceOf(Hub::class, $hub);
        }
        $scope = $this->pushScope($hub);

        $client->request('GET', '/', [], [], ['HTTP_TRACE_ID' => 'testId']);
        static::assertResponseIsSuccessful();

        static::assertSame('testId', self::tags($scope)['trace_id']);
        static::assertArrayHasKey('transaction_id', self::tags($scope));
    }

    private function pushScope(?Hub $hub): Scope
    {
        if ($hub !== null) {
            return $hub->pushScope();
        }

        $scope = pushIsolationScope();
        $scope->clear();

        return $scope;
    }

    /**
     * @return array<mixed>
     */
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
