<?php
/**
 * Copyright 2026 Google Inc.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace Google\Cloud\Spanner\Tests\Unit;

use DateTimeImmutable;
use Google\Cloud\Spanner\Bytes;
use Google\Cloud\Spanner\Date;
use Google\Cloud\Spanner\MutationTrait;
use Google\Cloud\Spanner\PgJsonb;
use Google\Cloud\Spanner\Proto;
use Google\Cloud\Spanner\QueueMutationTrait;
use Google\Cloud\Spanner\Timestamp;
use Google\Cloud\Spanner\ValueMapper;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class QueueMutationTraitTest extends TestCase
{
    private QueueMutationTraitImpl $impl;

    public function setUp(): void
    {
        $this->impl = new QueueMutationTraitImpl();
    }

    public function testSend()
    {
        $this->impl->send('TestQueue', [2], 'Hello, Queues!');

        $mutations = $this->impl->getMutations();
        $this->assertEquals([
            'send' => [
                'queue' => 'TestQueue',
                'key' => ['2'],
                'payload' => 'Hello, Queues!',
            ]
        ], $mutations[0]);
    }

    public function testSendCompositeKeyBytesPayloadAndTimestamp()
    {
        $deliverTime = new Timestamp(new DateTimeImmutable('2026-12-11T22:00:00Z'), 123456789);
        $this->impl->send(
            'Outbox',
            ['tenant-1', 101],
            new Bytes('hello'),
            ['deliverTime' => $deliverTime]
        );

        $mutations = $this->impl->getMutations();
        $this->assertEquals([
            'send' => [
                'queue' => 'Outbox',
                'key' => ['tenant-1', '101'],
                'payload' => base64_encode('hello'),
                'deliverTime' => '2026-12-11T22:00:00.123456789Z',
            ]
        ], $mutations[0]);
    }

    public function testSendWithDateTimeInterfaceDeliverTime()
    {
        $deliverTime = new DateTimeImmutable('2026-12-11T22:00:00Z');
        $this->impl->send('Outbox', [1], 'payload', ['deliverTime' => $deliverTime]);

        $mutations = $this->impl->getMutations();
        $this->assertEquals('2026-12-11T22:00:00.000000Z', $mutations[0]['send']['deliverTime']);
    }

    public function testSendNonUtcDateTimeConvertsToUtc()
    {
        $deliverTime = new DateTimeImmutable('2026-12-11T17:00:00-05:00');
        $this->impl->send('Outbox', [1], 'payload', ['deliverTime' => $deliverTime]);

        $mutations = $this->impl->getMutations();
        $this->assertEquals('2026-12-11T22:00:00.000000Z', $mutations[0]['send']['deliverTime']);
    }

    public function testSendInvalidDeliverTimeThrowsException()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->impl->send('Outbox', [1], 'payload', ['deliverTime' => 'not-a-timestamp']);
    }

    public function testSendNegativeDeliverTimeNanosThrowsException()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->impl->send('Outbox', [1], 'payload', [
            'deliverTime' => new Timestamp(new DateTimeImmutable('2026-12-11T22:00:00Z'), -1),
        ]);
    }

    public function testSendOverflowDeliverTimeNanosThrowsException()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->impl->send('Outbox', [1], 'payload', [
            'deliverTime' => new Timestamp(new DateTimeImmutable('2026-12-11T22:00:00Z'), 1000000000),
        ]);
    }

    public function testSendPayloadTypes()
    {
        $encodedProto = base64_encode('raw-proto-bytes');
        $this->impl->send('JsonQueue', [1], '{"event":"signup"}');
        $this->impl->send('PgJsonbQueue', [2], new PgJsonb('{"event":"signup"}'));
        $this->impl->send('ProtoQueue', [3], new Proto($encodedProto, 'my.Message'));

        $mutations = $this->impl->getMutations();
        $this->assertEquals('{"event":"signup"}', $mutations[0]['send']['payload']);
        $this->assertEquals('{"event":"signup"}', $mutations[1]['send']['payload']);
        $this->assertEquals($encodedProto, $mutations[2]['send']['payload']);
    }

    public function testSendCompositeKeyTypes()
    {
        $date = new Date(new DateTimeImmutable('2026-12-11'));
        $ts = new Timestamp(new DateTimeImmutable('2026-12-11T22:00:00Z'));
        $bytes = new Bytes('msg-id');

        $this->impl->send('CompositeQueue', [10, 'user', true, $date, $ts, $bytes], 'hello');

        $mutations = $this->impl->getMutations();
        $this->assertEquals([
            '10',
            'user',
            true,
            '2026-12-11',
            '2026-12-11T22:00:00.000000Z',
            base64_encode('msg-id'),
        ], $mutations[0]['send']['key']);
    }

    public function testSendEmptyQueueThrowsException()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->impl->send('', [1], 'payload');
    }

    public function testSendEmptyKeyThrowsException()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->impl->send('Outbox', [], 'payload');
    }

    public function testSendUnknownOptionThrowsException()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->impl->send('Outbox', [1], 'payload', ['deliverAt' => new DateTimeImmutable()]);
    }

    public function testAck()
    {
        $this->impl->ack('TestQueue', [2]);

        $mutations = $this->impl->getMutations();
        $this->assertEquals([
            'ack' => [
                'queue' => 'TestQueue',
                'key' => ['2'],
            ]
        ], $mutations[0]);
    }

    public function testAckIgnoreNotFound()
    {
        $this->impl->ack('TestQueue', ['tenant-1', 2], ['ignoreNotFound' => true]);

        $mutations = $this->impl->getMutations();
        $this->assertEquals([
            'ack' => [
                'queue' => 'TestQueue',
                'key' => ['tenant-1', '2'],
                'ignoreNotFound' => true,
            ]
        ], $mutations[0]);
    }

    public function testAckIgnoreNotFoundFalse()
    {
        $this->impl->ack('Outbox', ['a' => 'tenant-1', 'b' => 2], ['ignoreNotFound' => false]);

        $mutations = $this->impl->getMutations();
        $this->assertEquals([
            'ack' => [
                'queue' => 'Outbox',
                'key' => ['tenant-1', '2'],
                'ignoreNotFound' => false,
            ]
        ], $mutations[0]);
    }

    public function testAckEmptyQueueThrowsException()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->impl->ack('', [1]);
    }

    public function testAckEmptyKeyThrowsException()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->impl->ack('Outbox', []);
    }

    public function testAckUnknownOptionThrowsException()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->impl->ack('Outbox', [1], ['ignore_not_found' => true]);
    }

    public function testAckNonBoolIgnoreNotFoundThrowsException()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->impl->ack('Outbox', [1], ['ignoreNotFound' => 'false']);
    }

    public function testAckNullIgnoreNotFoundThrowsException()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->impl->ack('Outbox', [1], ['ignoreNotFound' => null]);
    }
}

//@codingStandardsIgnoreStart
class QueueMutationTraitImpl
{
    use MutationTrait {
        getMutations as public;
    }
    use QueueMutationTrait;

    private ValueMapper $mapper;

    public function __construct()
    {
        $this->mapper = new ValueMapper(false);
    }
}
//@codingStandardsIgnoreEnd
