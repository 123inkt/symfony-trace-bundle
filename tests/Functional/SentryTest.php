<?php

declare(strict_types=1);

namespace DR\SymfonyTraceBundle\Tests\Functional;

use DR\SymfonyTraceBundle\Tests\SentryScopeTrait;
use Exception;
use PHPUnit\Framework\Attributes\CoversNothing;
use Sentry\State\Hub;

#[CoversNothing]
class SentryTest extends AbstractWebTestCase
{
    use SentryScopeTrait;

    /**
     * @throws Exception
     */
    public function testTraceIdIsAddedToSentryScope(): void
    {
        $client = self::createClient();
        $hub = null;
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
}
