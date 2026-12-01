<?php
declare(strict_types=1);

namespace PcComponentes\DddLogging\Tests\DomainTrace;

use PcComponentes\DddLogging\DomainTrace\DomainTraceProcessor;
use PcComponentes\DddLogging\DomainTrace\Tracker;
use PcComponentes\DddLogging\Tests\Mock\LogRecordMother;
use PHPUnit\Framework\TestCase;

final class DomainTraceProcessorTest extends TestCase
{
    public function testShouldAddedReplyToAndCorrelationIdToRecord()
    {
        $correlationId = "correlation_id_value";
        $replyTo = "reply_to_value";
        $record = LogRecordMother::default();

        $tracker = new Tracker();
        $tracker->assignCorrelationId($correlationId);
        $tracker->assignReplyTo($replyTo);

        $record = (new DomainTraceProcessor($tracker))($record);

        $this->assertEquals($correlationId, $record['extra']['trace']['correlation_id']);
        $this->assertEquals($replyTo, $record['extra']['trace']['reply_to']);
    }
}
