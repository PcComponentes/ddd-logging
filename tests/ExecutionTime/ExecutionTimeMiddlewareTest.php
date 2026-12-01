<?php
declare(strict_types=1);

namespace PcComponentes\DddLogging\Tests\ExecutionTime;

use PcComponentes\Ddd\Domain\Model\ValueObject\Uuid;
use PcComponentes\DddLogging\ExecutionTime\ExecutionTimeMiddleware;
use PcComponentes\DddLogging\Tests\Context\SimpleMessageMock;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackMiddleware;
use Symfony\Component\Stopwatch\Stopwatch;

final class ExecutionTimeMiddlewareTest extends TestCase
{
    public function testShouldMeasuredExecutionTime()
    {
        $messageId = Uuid::from('e62d7245-57b3-4842-9c7f-f7a89a439450');
        $envelope = new Envelope(SimpleMessageMock::fromPayload($messageId, []));
        $middlewareMock = $this->createMock(MiddlewareInterface::class);
        $stack = new StackMiddleware($middlewareMock);
        $mockStopwatch = $this->createMock(Stopwatch::class);

        $middlewareMock
            ->expects($this->once())
            ->method('handle')
            ->with($envelope, $stack)
            ->willReturn($envelope);

        $mockStopwatch
            ->expects($this->once())
            ->method('isStarted')
            ->with($messageId->value())
            ->willReturn(true);
        $mockStopwatch
            ->expects($this->once())
            ->method('reset');
        $mockStopwatch
            ->expects($this->once())
            ->method('start')
            ->with($messageId->value());
        $mockStopwatch
            ->expects($this->once())
            ->method('stop')
            ->with($messageId->value());

        $result = (new ExecutionTimeMiddleware($mockStopwatch))->handle($envelope, $stack);

        $this->assertSame($envelope, $result);
    }
}
