<?php
declare(strict_types=1);

namespace PcComponentes\DddLogging\Tests\OccurredOn;

use PcComponentes\Ddd\Domain\Model\DomainEvent;
use PcComponentes\Ddd\Domain\Model\ValueObject\DateTimeValueObject;
use PcComponentes\Ddd\Domain\Model\ValueObject\Uuid;
use PcComponentes\Ddd\Util\Message\ValueObject\AggregateId;
use PcComponentes\DddLogging\OccurredOn\OccurredOnProcessor;
use PcComponentes\DddLogging\Tests\Mock\LogRecordMother;
use PHPUnit\Framework\TestCase;

final class OccurredOnProcessorTest extends TestCase
{
    public function testShouldReturnedRecordWithOccurredOn()
    {
        $record = LogRecordMother::default();

        $result = (new OccurredOnProcessor())($record);

        $this->assertTrue(false !== \DateTimeImmutable::createFromFormat(
            'Y-m-d\TH:i:s.uP',
            $result['extra']['occurred_on'],
            new \DateTimeZone('UTC'),
        ));
    }

    public function testShouldReturnedRecordWithDomainEventOccurredOn()
    {
        $expectedValue = '2020-02-28T17:57:14.678000+00:00';
        $domainEvent = DomainEventMock::fromPayload(
            Uuid::from('04e6de1e-c5b9-42fc-ad43-e1ec4e64e121'),
            AggregateId::from('575f378a-e0b4-4197-89c3-5c3065fdaf1e'),
            DateTimeValueObject::from('2020-02-28 17:57:14.678000 UTC'),
            [],
        );

        $record = LogRecordMother::withContext(
            [
                'message' => $domainEvent,
            ],
        );

        $result = (new OccurredOnProcessor())($record);
        $this->assertArrayHasKey('occurred_on', $result['extra']);
        $this->assertSame($expectedValue, $result['extra']['occurred_on']);
    }
}

final class DomainEventMock extends DomainEvent
{
    public static function messageName(): string
    {
        return 'event_name';
    }

    public static function messageVersion(): string
    {
        return '1';
    }

    protected function assertPayload(): void
    {
    }
}
