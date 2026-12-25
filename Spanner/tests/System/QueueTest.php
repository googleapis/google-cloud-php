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

namespace Google\Cloud\Spanner\Tests\System;

use DateTimeImmutable;
use Google\Cloud\Core\Exception\FailedPreconditionException;
use Google\Cloud\Core\Exception\NotFoundException;
use Google\Cloud\Core\Exception\ServiceException;
use Google\Cloud\Core\Testing\System\SystemTestCase;
use Google\Cloud\Spanner\Bytes;
use Google\Cloud\Spanner\Timestamp;
use Google\Cloud\Spanner\Transaction;
use Google\Rpc\Code;

/**
 * @group spanner
 * @group spanner-queue
 */
class QueueTest extends SystemTestCase
{
    use SystemTestCaseTrait;

    private static ?string $queueName = null;
    private static ?string $compositeQueueName = null;
    private static ?string $outboxTableName = null;

    /**
     * @beforeClass
     */
    public static function setUpTestFixtures(): void
    {
        self::skipEmulatorTests();
        self::setUpTestDatabase();

        $suffix = str_replace('.', '_', uniqid('', true));
        $queueName = 'TestQueue_' . $suffix;
        $compositeQueueName = 'TestCompositeQueue_' . $suffix;
        $outboxTableName = 'TestQueueOutbox_' . $suffix;

        try {
            $op = self::$database->updateDdlBatch([
                sprintf(
                    "CREATE QUEUE %s (
                        KeyId INT64 NOT NULL,
                        Payload BYTES(MAX) NOT NULL
                    ) PRIMARY KEY (KeyId),
                    OPTIONS (receive_mode = 'PULL')",
                    $queueName
                ),
                sprintf(
                    "CREATE QUEUE %s (
                        TenantId STRING(64) NOT NULL,
                        MessageId INT64 NOT NULL,
                        Payload STRING(MAX) NOT NULL
                    ) PRIMARY KEY (TenantId, MessageId),
                    OPTIONS (receive_mode = 'PULL')",
                    $compositeQueueName
                ),
                sprintf(
                    'CREATE TABLE %s (
                        Id INT64 NOT NULL,
                        Status STRING(64) NOT NULL
                    ) PRIMARY KEY (Id)',
                    $outboxTableName
                ),
            ]);
            $op->pollUntilComplete();
            $error = $op->error();
            if ($error) {
                $code = $error['code'] ?? null;
                $message = $error['message'] ?? json_encode($error);
                if ($code === Code::FAILED_PRECONDITION || $code === Code::UNIMPLEMENTED) {
                    self::markTestSkipped(
                        'Cloud Spanner Queues unavailable on this instance: ' . $message
                    );
                }
                self::fail('Failed to create test queues: ' . $message);
            }
        } catch (FailedPreconditionException $e) {
            self::markTestSkipped(
                'Cloud Spanner Queues requires an Enterprise or Enterprise Plus instance: ' . $e->getMessage()
            );
        } catch (ServiceException $e) {
            if ($e->getCode() === Code::UNIMPLEMENTED) {
                self::markTestSkipped(
                    'Cloud Spanner Queues is not enabled on this instance: ' . $e->getMessage()
                );
            }
            throw $e;
        }

        self::$queueName = $queueName;
        self::$compositeQueueName = $compositeQueueName;
        self::$outboxTableName = $outboxTableName;
    }

    /**
     * @afterClass
     */
    public static function tearDownTestFixtures(): void
    {
        if (!isset(self::$database)) {
            return;
        }

        $statements = [];
        if (self::$queueName !== null) {
            $statements[] = sprintf('DROP QUEUE IF EXISTS %s', self::$queueName);
        }
        if (self::$compositeQueueName !== null) {
            $statements[] = sprintf('DROP QUEUE IF EXISTS %s', self::$compositeQueueName);
        }
        if (self::$outboxTableName !== null) {
            $statements[] = sprintf('DROP TABLE IF EXISTS %s', self::$outboxTableName);
        }

        if (!empty($statements)) {
            self::$database->updateDdlBatch($statements)->pollUntilComplete();
        }
    }

    public function testSendAndAckWithDatabase()
    {
        $keyId = $this->randId();
        $payload = new Bytes('Hello, Queues!');

        self::$database->send(self::$queueName, [$keyId], $payload);

        $rows = iterator_to_array(self::$database->execute(
            sprintf('SELECT KeyId, Payload FROM %s WHERE KeyId = @id', self::$queueName),
            ['parameters' => ['id' => $keyId]]
        )->rows());

        $this->assertCount(1, $rows);
        $this->assertEquals($keyId, $rows[0]['KeyId']);
        $this->assertEquals('Hello, Queues!', (string) $rows[0]['Payload']->get());

        self::$database->ack(self::$queueName, [$keyId]);

        $remaining = iterator_to_array(self::$database->execute(
            sprintf('SELECT KeyId FROM %s WHERE KeyId = @id', self::$queueName),
            ['parameters' => ['id' => $keyId]]
        )->rows());

        $this->assertCount(0, $remaining);
    }

    public function testTransactionalOutboxWithCompositeKeyAndReceiveTvf()
    {
        $tenantId = 'tenant-' . $this->randId();
        $messageId = $this->randId();
        $payload = 'process-order-' . $messageId;

        // Atomically insert a table row and enqueue a composite-key message.
        self::$database->runTransaction(function (Transaction $tx) use ($tenantId, $messageId, $payload) {
            $tx->insert(self::$outboxTableName, [
                'Id' => $messageId,
                'Status' => 'PENDING',
            ]);
            $tx->send(self::$compositeQueueName, [$tenantId, $messageId], $payload);
            $tx->commit();
        });

        // Receive via the SQL RECEIVE_<Queue>() TVF.
        $received = null;
        $result = self::$database->execute(sprintf(
            "SELECT TenantId, MessageId, Payload FROM RECEIVE_%s(max_duration => '15s')",
            self::$compositeQueueName
        ));
        foreach ($result->rows() as $row) {
            if ($row['TenantId'] === $tenantId && $row['MessageId'] === $messageId) {
                $received = $row;
                break;
            }
        }

        $this->assertNotNull($received, 'Expected to receive queued message via RECEIVE_ TVF.');
        $this->assertEquals($payload, $received['Payload']);

        // Atomically update the table row and ack the message.
        self::$database->runTransaction(function (Transaction $tx) use ($tenantId, $messageId) {
            $tx->update(self::$outboxTableName, [
                'Id' => $messageId,
                'Status' => 'PROCESSED',
            ]);
            $tx->ack(self::$compositeQueueName, [$tenantId, $messageId]);
            $tx->commit();
        });

        $remaining = iterator_to_array(self::$database->execute(
            sprintf(
                'SELECT MessageId FROM %s WHERE TenantId = @tenant AND MessageId = @id',
                self::$compositeQueueName
            ),
            ['parameters' => ['tenant' => $tenantId, 'id' => $messageId]]
        )->rows());
        $this->assertCount(0, $remaining);
    }

    public function testSendWithDeliverTimeInTransaction()
    {
        $keyId = $this->randId();
        $deliverTime = new Timestamp(new DateTimeImmutable('+5 seconds'));

        self::$database->runTransaction(function (Transaction $tx) use ($keyId, $deliverTime) {
            $tx->send(
                self::$queueName,
                [$keyId],
                new Bytes('Delayed message'),
                ['deliverTime' => $deliverTime]
            );
            $tx->commit();
        });

        $rows = iterator_to_array(self::$database->execute(
            sprintf('SELECT KeyId, Payload FROM %s WHERE KeyId = @id', self::$queueName),
            ['parameters' => ['id' => $keyId]]
        )->rows());
        $this->assertCount(1, $rows);
        $this->assertEquals('Delayed message', (string) $rows[0]['Payload']->get());

        self::$database->runTransaction(function (Transaction $tx) use ($keyId) {
            $tx->ack(self::$queueName, [$keyId]);
            $tx->commit();
        });

        $remaining = iterator_to_array(self::$database->execute(
            sprintf('SELECT KeyId FROM %s WHERE KeyId = @id', self::$queueName),
            ['parameters' => ['id' => $keyId]]
        )->rows());
        $this->assertCount(0, $remaining);
    }

    public function testAckNotFoundAndIgnoreNotFound()
    {
        $missingKeyId = $this->randId();

        try {
            self::$database->ack(self::$queueName, [$missingKeyId]);
            $this->fail('Expected NotFoundException for missing queue message.');
        } catch (NotFoundException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $timestamp = self::$database->ack(
            self::$queueName,
            [$missingKeyId],
            ['ignoreNotFound' => true]
        );
        $this->assertInstanceOf(Timestamp::class, $timestamp);
    }

    public function testDmlInsertAndDeleteAssertRowsModified()
    {
        $keyId = $this->randId();

        self::$database->runTransaction(function (Transaction $tx) use ($keyId) {
            $inserted = $tx->executeUpdate(
                sprintf('INSERT INTO %s (KeyId, Payload) VALUES (@id, @payload)', self::$queueName),
                [
                    'parameters' => [
                        'id' => $keyId,
                        'payload' => new Bytes('DML payload'),
                    ],
                ]
            );
            $this->assertEquals(1, $inserted);
            $tx->commit();
        });

        self::$database->runTransaction(function (Transaction $tx) use ($keyId) {
            $deleted = $tx->executeUpdate(
                sprintf('DELETE FROM %s WHERE KeyId = @id ASSERT_ROWS_MODIFIED 1', self::$queueName),
                ['parameters' => ['id' => $keyId]]
            );
            $this->assertEquals(1, $deleted);
            $tx->commit();
        });
    }
}
