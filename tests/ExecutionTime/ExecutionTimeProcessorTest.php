<?php
declare(strict_types=1);

namespace PcComponentes\DddLogging\Tests\ExecutionTime;

use PcComponentes\Ddd\Domain\Model\ValueObject\Uuid;
use PcComponentes\Ddd\Util\Message\Message;
use PcComponentes\DddLogging\ExecutionTime\ExecutionTimeProcessor;
use PcComponentes\DddLogging\Tests\Context\SimpleMessageMock;
use PcComponentes\DddLogging\Tests\Mock\LogRecordMother;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Stopwatch\Stopwatch;
use Symfony\Component\Stopwatch\StopwatchEvent;

class ExecutionTimeProcessorTest extends TestCase
{
    private Stopwatch&MockObject $stopwatchMock;

    public function setUp(): void
    {
        parent::setUp();
        $this->stopwatchMock = $this->createMock(Stopwatch::class);
    }

    public function testShouldReturnedRecordWithoutMessage()
    {
        $record = LogRecordMother::default();
        $this->stopwatchMock->expects($this->never())->method('getEvent');

        $result = (new ExecutionTimeProcessor($this->stopwatchMock))($record);

        $this->assertEquals($record, $result);
    }

    public function testShouldReturnedRecordWithoutDDDMessage()
    {
        $record = LogRecordMother::withContext([
            'message' => [],
        ]);
        $this->stopwatchMock->expects($this->never())->method('getEvent');

        $result = (new ExecutionTimeProcessor($this->stopwatchMock))($record);

        $this->assertEquals($record, $result);
        $this->assertNotInstanceOf(Message::class, $result['context']['message']);
    }

    public function testShouldReturnedRecordWithExecutionTime()
    {
        $milliseconds = 100000;
        $messageId = Uuid::from('e62d7245-57b3-4842-9c7f-f7a89a439450');
        $stopwatchEventMock = $this->createMock(StopwatchEvent::class);

        $this->stopwatchMock
            ->expects($this->once())
            ->method('getEvent')
            ->with($messageId->value())
            ->willReturn($stopwatchEventMock);

        $stopwatchEventMock
            ->expects($this->once())
            ->method('getDuration')
            ->willReturn($milliseconds);

        $record = LogRecordMother::withContext([
            'message' => SimpleMessageMock::fromPayload($messageId, []),
        ],);

        $result = (new ExecutionTimeProcessor($this->stopwatchMock))($record);

        $this->assertArrayHasKey('execution_time', $result['extra']);
        $this->assertEquals($milliseconds / 1000, $result['extra']['execution_time']);
    }

    public function testShouldReturnedZeroExecutionTimeWhenLogicExceptionOccurred()
    {
        $messageId = Uuid::from('e62d7245-57b3-4842-9c7f-f7a89a439450');

        $this->stopwatchMock
            ->expects($this->once())
            ->method('getEvent')
            ->with($messageId->value())
            ->willThrowException(new \LogicException());

        $record = LogRecordMother::withContext([
            'message' => SimpleMessageMock::fromPayload($messageId, []),
        ],);

        $result = (new ExecutionTimeProcessor($this->stopwatchMock))($record);

        $this->assertArrayHasKey('execution_time', $result['extra']);
        $this->assertEquals(0, $result['extra']['execution_time']);
    }
}
