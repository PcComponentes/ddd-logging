<?php
declare(strict_types=1);

namespace PcComponentes\DddLogging\Tests\MessageLogger;

use PcComponentes\Ddd\Domain\Model\ValueObject\Uuid;
use PcComponentes\DddLogging\MessageLogger\Action;
use PcComponentes\DddLogging\MessageLogger\MessageLoggerMiddleware;
use PcComponentes\DddLogging\Tests\Context\SimpleMessageMock;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackMiddleware;

final class MessageLoggerMiddlewareTest extends TestCase
{
    private LoggerInterface&MockObject $loggerMock;
    private Action&MockObject $actionMock;
    private Envelope $envelope;
    private StackMiddleware $stack;
    private MiddlewareInterface&MockObject $middlewareMock;

    protected function setUp(): void
    {
        $messageId = Uuid::from('e62d7245-57b3-4842-9c7f-f7a89a439450');
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $this->actionMock = $this->createMock(Action::class);
        $this->envelope = new Envelope(SimpleMessageMock::fromPayload($messageId, []));
        $this->middlewareMock = $this->createMock(MiddlewareInterface::class);
        $this->stack = new StackMiddleware($this->middlewareMock);
    }

    public function testShouldLoggedErrorWhenThrowsException(): void
    {
        $exception = new \RuntimeException('Middleware failed');
        $this->middlewareMock
            ->expects($this->once())
            ->method('handle')
            ->with($this->envelope, $this->stack)
            ->willThrowException($exception);

        $this->actionMock
            ->expects($this->once())
            ->method('error')
            ->willReturn('Error message');

        $this->loggerMock
            ->expects($this->once())
            ->method('error')
            ->with('Error message "message_name"', [
                'message' => $this->envelope->getMessage(),
                'retry_count' => 0,
                'exception' => $exception,
            ]);

        $this->expectExceptionObject($exception);
        (new MessageLoggerMiddleware($this->loggerMock, $this->actionMock))
            ->handle($this->envelope, $this->stack);
    }

    public function testShouldLoggedInfo(): void
    {
        $this->middlewareMock
            ->expects($this->once())
            ->method('handle')
            ->with($this->envelope, $this->stack)
            ->willReturn($this->envelope);

        $this->actionMock
            ->expects($this->once())
            ->method('success')
            ->willReturn('Info message');

        $this->loggerMock
            ->expects($this->once())
            ->method('info')
            ->with('Info message "message_name"', [
                'message' => $this->envelope->getMessage(),
                'retry_count' => 0,
            ]);

        $result = (new MessageLoggerMiddleware($this->loggerMock, $this->actionMock))
            ->handle($this->envelope, $this->stack);

        $this->assertSame($this->envelope, $result);
    }
}
