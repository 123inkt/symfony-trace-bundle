<?php
declare(strict_types=1);

namespace DR\SymfonyTraceBundle\Tests\Unit\Sentry;

use DR\SymfonyTraceBundle\Sentry\SentryAwareTraceStorage;
use DR\SymfonyTraceBundle\Tests\SentryScopeTrait;
use DR\SymfonyTraceBundle\TraceContext;
use DR\SymfonyTraceBundle\TraceStorageInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Sentry\State\Hub;
use Sentry\State\Scope;
use Sentry\Tracing\SpanId;
use Sentry\Tracing\TraceId;
use function Sentry\configureIsolationScope;

#[CoversClass(SentryAwareTraceStorage::class)]
class SentryAwareTraceStorageTest extends TestCase
{
    use SentryScopeTrait;

    private TraceStorageInterface&MockObject $traceStorage;
    private Scope $scope;
    private SentryAwareTraceStorage $storage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->traceStorage = $this->createMock(TraceStorageInterface::class);
        $hub                = class_exists(Hub::class) ? new Hub() : null;
        $configureScope     = $hub !== null ? $hub->configureScope(...) : configureIsolationScope(...);
        $this->storage      = new SentryAwareTraceStorage($this->traceStorage, $configureScope);
        $this->scope        = $this->pushScope($hub);
    }

    public function testWritesUseTheCurrentScope(): void
    {
        $first = $this->scope;
        $current = $first;
        $storage = new SentryAwareTraceStorage($this->traceStorage, static function (callable $update) use (&$current): void {
            $update($current);
        });

        $this->traceStorage->expects(self::exactly(2))->method('setTraceId');
        $storage->setTraceId('first');
        $current = clone $first;
        $storage->setTraceId('second');

        static::assertSame('first', self::tags($first)['trace_id']);
        static::assertSame('second', self::tags($current)['trace_id']);
    }

    public function testGetTransactionId(): void
    {
        $this->traceStorage->expects(self::once())->method('getTransactionId')->willReturn('foobar');
        static::assertSame('foobar', $this->storage->getTransactionId());
    }

    public function testSetTransactionId(): void
    {
        $this->traceStorage->expects(self::once())->method('setTransactionId')->with('foobar');

        $this->storage->setTransactionId('foobar');
        static::assertSame('foobar', self::tags($this->scope)['transaction_id']);
    }

    public function testGetTraceId(): void
    {
        $this->traceStorage->expects(self::once())->method('getTraceId')->willReturn('foobar');
        static::assertSame('foobar', $this->storage->getTraceId());
    }

    public function testSetTraceId(): void
    {
        $this->traceStorage->expects(self::once())->method('setTraceId')->with('foobar');

        $this->storage->setTraceId('foobar');
        static::assertSame('foobar', self::tags($this->scope)['trace_id']);
    }

    public function testGetTrace(): void
    {
        $traceContext = new TraceContext();

        $this->traceStorage->expects(self::once())->method('getTrace')->willReturn($traceContext);
        static::assertSame($traceContext, $this->storage->getTrace());
    }

    public function testSetTraceShouldSetValues(): void
    {
        $traceContext = new TraceContext();
        $traceContext->setTraceId('trace-id-a');
        $traceContext->setTransactionId('transaction-id-b');
        $traceContext->setParentTransactionId('parent-transaction-id-c');

        $this->traceStorage->expects(self::once())->method('setTrace')->with($traceContext);

        $this->storage->setTrace($traceContext);
        $tags = self::tags($this->scope);
        static::assertSame('trace-id-a', $tags['trace_id']);
        static::assertSame('transaction-id-b', $tags['transaction_id']);
        static::assertSame('parent-transaction-id-c', $tags['parent_transaction_id']);
    }

    public function testSetTraceShouldRemoveValues(): void
    {
        $scope = $this->scope;
        $scope->setTag('trace_id', 'trace-id-a');
        $scope->setTag('transaction_id', 'transaction-id-b');
        $scope->setTag('parent_transaction_id', 'parent-transaction-id-c');
        $traceContext = new TraceContext();
        $traceContext->setTraceId(null);
        $traceContext->setTransactionId(null);
        $traceContext->setParentTransactionId(null);

        $this->traceStorage->expects(self::once())->method('setTrace')->with($traceContext);

        $this->storage->setTrace($traceContext);
        self::assertNoTraceTags($scope);
    }

    public function testSetTraceShouldSetSentryPropagationContext(): void
    {
        $scope        = $this->scope;
        $traceContext = new TraceContext();
        $traceContext->setTraceId((string)TraceId::generate());
        $traceContext->setTransactionId((string)SpanId::generate());
        $traceContext->setParentTransactionId((string)SpanId::generate());

        $this->traceStorage->expects(self::once())->method('setTrace')->with($traceContext);

        $this->storage->setTrace($traceContext);
        static::assertSame($traceContext->getTraceId(), (string)$scope->getPropagationContext()->getTraceId());
        static::assertSame($traceContext->getTransactionId(), (string)$scope->getPropagationContext()->getSpanId());
        static::assertSame($traceContext->getParentTransactionId(), (string)$scope->getPropagationContext()->getParentSpanId());
        self::assertNoTraceTags($scope);
    }

    private static function assertNoTraceTags(Scope $scope): void
    {
        $tags = self::tags($scope);
        static::assertArrayNotHasKey('trace_id', $tags);
        static::assertArrayNotHasKey('transaction_id', $tags);
        static::assertArrayNotHasKey('parent_transaction_id', $tags);
    }
}
