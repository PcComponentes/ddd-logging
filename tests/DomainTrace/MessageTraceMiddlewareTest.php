<?php
declare(strict_types=1);

namespace PcComponentes\DddLogging\Tests\DomainTrace;

use PcComponentes\Ddd\Domain\Model\ValueObject\Uuid;
use PcComponentes\DddLogging\DomainTrace\MessageTraceMiddleware;
use PcComponentes\DddLogging\DomainTrace\Tracker;
use PcComponentes\DddLogging\Tests\Context\SimpleMessageMock;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackMiddleware;

final class MessageTraceMiddlewareTest extends TestCase
{
    public function testShouldRejectNonDddMessage(): void
    {
        $this->expectException(\TypeError::class);

        (new MessageTraceMiddleware(new Tracker()))
            ->handle(new Envelope(new \stdClass()), new StackMiddleware());
    }

    public function testShouldAssignReplyTo(): void
    {
        $tracker = new Tracker();
        $messageId = Uuid::from('e62d7245-57b3-4842-9c7f-f7a89a439450');
        $envelope = new Envelope(SimpleMessageMock::fromPayload($messageId, []));

        (new MessageTraceMiddleware($tracker))->handle($envelope, new StackMiddleware());

        $this->assertSame($messageId->value(), $tracker->replyTo());
    }

    public function testShouldReturnEnvelopeFromNextMiddleware(): void
    {
        $messageId = Uuid::from('e62d7245-57b3-4842-9c7f-f7a89a439450');
        $envelope = new Envelope(SimpleMessageMock::fromPayload($messageId, []));
        $handledEnvelope = new Envelope($envelope->getMessage());
        $nextMiddleware = $this->createMock(MiddlewareInterface::class);
        $stack = new StackMiddleware($nextMiddleware);
        $nextMiddleware
            ->expects($this->once())
            ->method('handle')
            ->with($envelope, $stack)
            ->willReturn($handledEnvelope);

        $result = (new MessageTraceMiddleware(new Tracker()))->handle($envelope, $stack);

        $this->assertSame($handledEnvelope, $result);
    }
}
