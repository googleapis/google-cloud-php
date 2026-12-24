<?php
/**
 * Copyright 2016 Google Inc.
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

use Google\ApiCore\ApiException;
use Google\ApiCore\ServerStream;
use Google\Cloud\Core\ApiHelperTrait;
use Google\Cloud\Core\Int64;
use Google\Cloud\Core\Testing\GrpcTestTrait;
use Google\Cloud\Spanner\Batch\QueryPartition;
use Google\Cloud\Spanner\Batch\ReadPartition;
use Google\Cloud\Spanner\Database;
use Google\Cloud\Spanner\KeyRange;
use Google\Cloud\Spanner\KeySet;
use Google\Cloud\Spanner\Operation;
use Google\Cloud\Spanner\Result;
use Google\Cloud\Spanner\Serializer;
use Google\Cloud\Spanner\Session\SessionCache;
use Google\Cloud\Spanner\Snapshot;
use Google\Cloud\Spanner\Timestamp;
use Google\Cloud\Spanner\Transaction;
use Google\Cloud\Spanner\V1\BeginTransactionRequest;
use Google\Cloud\Spanner\V1\Client\SpannerClient;
use Google\Cloud\Spanner\V1\CommitRequest;
use Google\Cloud\Spanner\V1\CommitResponse;
use Google\Cloud\Spanner\V1\CommitResponse\CommitStats;
use Google\Cloud\Spanner\V1\ExecuteSqlRequest;
use Google\Cloud\Spanner\V1\MultiplexedSessionPrecommitToken;
use Google\Cloud\Spanner\V1\PartialResultSet;
use Google\Cloud\Spanner\V1\Partition;
use Google\Cloud\Spanner\V1\PartitionQueryRequest;
use Google\Cloud\Spanner\V1\PartitionReadRequest;
use Google\Cloud\Spanner\V1\PartitionResponse;
use Google\Cloud\Spanner\V1\RequestOptions;
use Google\Cloud\Spanner\V1\RequestOptions\ClientContext;
use Google\Cloud\Spanner\V1\RequestOptions\Priority;
use Google\Cloud\Spanner\V1\ResultSet;
use Google\Cloud\Spanner\V1\ResultSetMetadata;
use Google\Cloud\Spanner\V1\ResultSetStats;
use Google\Cloud\Spanner\V1\RollbackRequest;
use Google\Cloud\Spanner\V1\StructType;
use Google\Cloud\Spanner\V1\StructType\Field;
use Google\Cloud\Spanner\V1\Transaction as TransactionProto;
use Google\Cloud\Spanner\V1\TransactionOptions\IsolationLevel;
use Google\Cloud\Spanner\V1\TransactionOptions\ReadWrite\ReadLockMode;
use Google\Cloud\Spanner\V1\Type;
use Google\Protobuf\Duration;
use Google\Protobuf\Timestamp as TimestampProto;
use Google\Protobuf\Value;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;

/**
 * @group spanner
 */
class OperationTest extends TestCase
{
    use GrpcTestTrait;
    use ProphecyTrait;
    use ApiHelperTrait;

    const SESSION = 'projects/my-awesome-project/instances/my-instance/databases/my-database/sessions/session-id';
    const TRANSACTION = 'my-transaction-id';
    const TRANSACTION_TAG = 'my-transaction-tag';
    const DATABASE = 'projects/my-awesome-project/instances/my-instance/databases/my-database';
    const TIMESTAMP = '2017-01-09T18:05:22.534799Z';

    private $operation;
    private $session;
    private $spannerClient;
    private $serializer;

    public function setUp(): void
    {
        $this->checkAndSkipGrpcTests();

        $this->serializer = new Serializer();
        $this->spannerClient = $this->prophesize(SpannerClient::class);

        $this->operation = new Operation(
            $this->spannerClient->reveal(),
            $this->serializer,
        );

        $session = $this->prophesize(SessionCache::class);
        $session->name()->willReturn(self::SESSION);
        $this->session = $session->reveal();
    }

    public function testMutation()
    {
        $res = $this->operation->mutation(Operation::OP_INSERT, 'Posts', [
            'foo' => 'bar',
            'baz' => null
        ]);

        $this->assertEquals(Operation::OP_INSERT, array_keys($res)[0]);
        $this->assertEquals('Posts', $res[Operation::OP_INSERT]['table']);
        $this->assertEquals(['foo', 'baz'], $res[Operation::OP_INSERT]['columns']);
        $this->assertEquals(['bar', null], $res[Operation::OP_INSERT]['values']);
    }

    public function testDeleteMutation()
    {
        $keys = ['foo', 'bar'];
        $range = new KeyRange([
            'startType' => KeyRange::TYPE_CLOSED,
            'start' => ['foo'],
            'endType' => KeyRange::TYPE_OPEN,
            'end' => ['bar']
        ]);

        $keySet = new KeySet([
            'keys' => $keys,
            'ranges' => [$range]
        ]);

        $res = $this->operation->deleteMutation('Posts', $keySet);

        $this->assertEquals('Posts', $res['delete']['table']);
        $this->assertEquals($keys, $res['delete']['keySet']['keys']);
        $this->assertEquals($range->keyRangeObject(), $res['delete']['keySet']['ranges'][0]);
    }

    public function testCommit()
    {
        $mutation = $this->operation->mutation(Operation::OP_INSERT, 'Posts', ['foo' => 'bar']);

        $this->spannerClient->commit(
            Argument::that(function ($request) {
                $this->assertEquals('Posts', $request->getMutations()[0]->getInsert()->getTable());
                $this->assertEquals(
                    $this->serializer->encodeMessage($request->getMutations()[0]->getInsert())['values'],
                    [['bar']]
                );
                $this->assertEquals(
                    $request->getMutations()[0]->getInsert()->getColumns()[0],
                    'foo'
                );
                $this->assertEquals(self::TRANSACTION, $request->getTransactionId());
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalledOnce()
            ->willReturn($this->commitResponse());

        $response = $this->operation->commit($this->session, [$mutation], [
            'transactionId' => self::TRANSACTION
        ]);

        $this->assertInstanceOf(CommitResponse::class, $response);
    }

    public function testCommitWithReturnCommitStats()
    {
        $mutation = $this->operation->mutation(Operation::OP_INSERT, 'Posts', ['foo' => 'bar']);

        $this->spannerClient->commit(
            Argument::that(function ($request) {
                $this->assertEquals('Posts', $request->getMutations()[0]->getInsert()->getTable());
                $this->assertEquals('foo', $request->getTransactionId());
                $this->assertEquals(true, $request->getReturnCommitStats());
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalledOnce()
            ->willReturn($this->commitResponse([
                'commit_stats' => new CommitStats(['mutation_count' => 1])
            ]));

        $response = $this->operation->commit($this->session, [$mutation], [
            'transactionId' => 'foo',
            'returnCommitStats' => true
        ]);

        $this->assertEquals(strtotime(self::TIMESTAMP), $response->getCommitTimestamp()->getSeconds());
        $this->assertEquals(1, $response->getCommitStats()->getMutationCount());
    }

    public function testCommitWithMaxCommitDelay()
    {
        $duration = new Duration(['seconds' => 0, 'nanos' => 100000000]);
        $mutation = $this->operation->mutation(Operation::OP_INSERT, 'Posts', ['foo' => 'bar']);

        $this->spannerClient->commit(
            Argument::that(function ($request) use ($duration) {
                $this->assertEquals('Posts', $request->getMutations()[0]->getInsert()->getTable());
                $this->assertEquals('foo', $request->getTransactionId());
                $this->assertEquals(
                    $duration->getSeconds(),
                    $request->getMaxCommitDelay()->getSeconds()
                );
                $this->assertEquals(
                    $duration->getNanos(),
                    $request->getMaxCommitDelay()->getNanos()
                );
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalledOnce()
            ->willReturn($this->commitResponse());

        $response = $this->operation->commit($this->session, [$mutation], [
            'transactionId' => 'foo',
            'maxCommitDelay' => $duration,
        ]);

        $this->assertEquals(strtotime(self::TIMESTAMP), $response->getCommitTimestamp()->getSeconds());
    }

    public function testCommitWithExistingTransaction()
    {
        $mutation = $this->operation->mutation(Operation::OP_INSERT, 'Posts', ['foo' => 'bar']);

        $this->spannerClient->commit(
            Argument::that(function ($request) {
                $this->assertEquals('Posts', $request->getMutations()[0]->getInsert()->getTable());
                $this->assertEquals(self::TRANSACTION, $request->getTransactionId());
                return !$request->hasSingleUseTransaction();
            }),
            Argument::type('array')
        )
            ->shouldBeCalledOnce()
            ->willReturn($this->commitResponse());

        $response = $this->operation->commit($this->session, [$mutation], [
            'transactionId' => self::TRANSACTION
        ]);

        $this->assertInstanceOf(CommitResponse::class, $response);
    }

    public function testRollback()
    {
        $this->spannerClient->rollback(
            Argument::that(function ($request) {
                $this->assertEquals(self::TRANSACTION, $request->getTransactionId());
                $this->assertEquals(self::SESSION, $request->getSession());
                return true;
            }),
            Argument::type('array')
        )->shouldBeCalledOnce();

        $this->operation->rollback($this->session, self::TRANSACTION);
    }

    public function testExecute()
    {
        $sql = 'SELECT * FROM Posts WHERE ID = @id';
        $params = ['id' => 10];

        $this->spannerClient->executeStreamingSql(
            Argument::that(function ($request) use ($sql) {
                $data = $this->serializer->encodeMessage($request);
                $this->assertEquals($sql, $request->getSql());
                $this->assertEquals(self::SESSION, $request->getSession());
                $this->assertEquals(['id' => '10'], $data['params']);
                $this->assertEquals(
                    ['id' => ['code' => Database::TYPE_INT64, 'typeAnnotation' => 0, 'protoTypeFqn' => '']],
                    $data['paramTypes'],
                );
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalledOnce()
            ->willReturn($this->executeAndReadResponseStream());

        $res = $this->operation->execute($this->session, $sql, [
            'parameters' => $params
        ]);

        $this->assertInstanceOf(Result::class, $res);
        $rows = iterator_to_array($res->rows());
        $this->assertEquals(10, $rows[0]['ID']);
    }

    public function testExecuteWithClientLevelOptions()
    {
        $operation = new Operation(
            $this->spannerClient->reveal(),
            $this->serializer,
            [
                'returnInt64AsObject' => true,
                'defaultQueryOptions' => ['optimizerVersion' => '8'],
            ]
        );

        $this->spannerClient->executeStreamingSql(
            Argument::that(function (ExecuteSqlRequest $request) {
                $this->assertEquals('8', $request->getQueryOptions()?->getOptimizerVersion());
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalledOnce()
            ->willReturn($this->executeAndReadResponseStream());

        $res = $operation->execute($this->session, 'SELECT * FROM Posts');

        $rows = iterator_to_array($res->rows());
        $this->assertInstanceOf(Int64::class, $rows[0]['ID']);
        $this->assertEquals('10', $rows[0]['ID']->get());
    }

    public function testRollbackWithRouteToLeaderDisabled()
    {
        $operation = new Operation(
            $this->spannerClient->reveal(),
            $this->serializer,
            ['routeToLeader' => false]
        );

        $this->spannerClient->rollback(
            Argument::type(RollbackRequest::class),
            Argument::withEntry('route-to-leader', false)
        )
            ->shouldBeCalledOnce();

        $operation->rollback($this->session, self::TRANSACTION);
    }

    public function testRead()
    {
        $this->spannerClient->streamingRead(
            Argument::that(function ($request) {
                $this->assertEquals('Posts', $request->getTable());
                $this->assertEquals(self::SESSION, $request->getSession());
                $this->assertTrue($request->getKeySet()->getAll());
                $this->assertEquals(['foo'], $this->serializer->encodeMessage($request)['columns']);
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalledOnce()
            ->willReturn($this->executeAndReadResponseStream());

        $res = $this->operation->read($this->session, 'Posts', new KeySet(['all' => true]), ['foo']);
        $this->assertInstanceOf(Result::class, $res);
        $rows = iterator_to_array($res->rows());
        $this->assertEquals(10, $rows[0]['ID']);
    }

    public function testReadWithTransaction()
    {
        $this->spannerClient->streamingRead(
            Argument::that(function ($request) {
                $this->assertEquals('Posts', $request->getTable());
                $this->assertEquals(self::SESSION, $request->getSession());
                $this->assertTrue($request->getKeySet()->getAll());
                $this->assertEquals(['foo'], $this->serializer->encodeMessage($request)['columns']);
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalledOnce()
            ->willReturn($this->executeAndReadResponseStream(self::TRANSACTION));

        $res = $this->operation->read($this->session, 'Posts', new KeySet(['all' => true]), ['foo'], [
            'transactionContext' => Database::CONTEXT_READWRITE
        ]);

        $res->rows()->next();

        $this->assertInstanceOf(Transaction::class, $res->transaction());
        $this->assertEquals(self::TRANSACTION, $res->transaction()->id());
    }

    public function testReadWithSnapshot()
    {
        $this->spannerClient->streamingRead(
            Argument::that(function ($request) {
                $this->assertEquals('Posts', $request->getTable());
                $this->assertEquals(self::SESSION, $request->getSession());
                $this->assertTrue($request->getKeySet()->getAll());
                $this->assertEquals(['foo'], $this->serializer->encodeMessage($request)['columns']);
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalledOnce()
            ->willReturn($this->executeAndReadResponseStream(self::TRANSACTION));

        $res = $this->operation->read($this->session, 'Posts', new KeySet(['all' => true]), ['foo'], [
            'transactionContext' => Database::CONTEXT_READ
        ]);
        $res->rows()->next();

        $this->assertInstanceOf(Snapshot::class, $res->snapshot());
        $this->assertEquals(self::TRANSACTION, $res->snapshot()->id());
    }

    public function testTransaction()
    {
        $this->spannerClient->beginTransaction(
            Argument::that(function ($request) {
                $this->assertEquals($request->getSession(), $this->session->name());
                return $request->getRequestOptions()->getTransactionTag() == self::TRANSACTION_TAG;
            }),
            Argument::type('array')
        )
            ->shouldBeCalledOnce()
            ->willReturn(new TransactionProto(['id' => self::TRANSACTION]));

        $t = $this->operation->transaction($this->session, ['tag' => self::TRANSACTION_TAG]);
        $this->assertInstanceOf(Transaction::class, $t);
        $this->assertEquals(self::TRANSACTION, $t->id());
    }

    public function testTransactioWithIsolationLevel()
    {
        $this->spannerClient->beginTransaction(
            Argument::that(function (BeginTransactionRequest $request) {
                $this->assertNotNull($txnOptions = $request->getOptions());
                $this->assertEquals(IsolationLevel::REPEATABLE_READ, $txnOptions->getIsolationLevel());
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalled()
            ->willReturn(new TransactionProto(['id' => self::TRANSACTION]));

        $t = $this->operation->transaction($this->session, [
            'transactionOptions' => ['isolationLevel' => IsolationLevel::REPEATABLE_READ]
        ]);
        $this->assertInstanceOf(Transaction::class, $t);
        $this->assertEquals(self::TRANSACTION, $t->id());
    }

    public function testTransactionNoTag()
    {
        $this->spannerClient->beginTransaction(
            Argument::that(function ($request) {
                $this->assertEquals($request->getSession(), $this->session->name());
                $this->assertEquals(0, $request->getRequestOptions()->getPriority());
                $this->assertEquals('', $request->getRequestOptions()->getRequestTag());
                $this->assertEquals('', $request->getRequestOptions()->getTransactionTag());
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalled()
            ->willReturn(new TransactionProto(['id' => self::TRANSACTION]));

        $t = $this->operation->transaction($this->session);
        $this->assertInstanceOf(Transaction::class, $t);
        $this->assertEquals(self::TRANSACTION, $t->id());
    }

    public function testTransactionWithReadLockMode()
    {
        $this->spannerClient->beginTransaction(
            Argument::that(function (BeginTransactionRequest $request) {
                $this->assertNotNull($txnOptions = $request->getOptions());
                $this->assertNotNull($readWriteTxnOptions = $txnOptions->getReadWrite());
                $this->assertEquals(ReadLockMode::OPTIMISTIC, $readWriteTxnOptions->getReadLockMode());
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalledOnce()
            ->willReturn(new TransactionProto(['id' => 'foo']));

        $transaction = $this->operation->transaction($this->session, [
            'transactionOptions' => ['readWrite' => ['readLockMode' => ReadLockMode::OPTIMISTIC]]
        ]);

        $this->assertEquals('foo', $transaction->id());
    }

    public function testExecuteAndExecuteUpdateWithReadLockMode()
    {
        $sql = 'SELECT example FROM sql_query';

        $stream = $this->prophesize(ServerStream::class);
        $stream->readAll()
            ->shouldBeCalledTimes(2)
            ->willReturn([new ResultSet(['stats' => new ResultSetStats(['row_count_exact' => 0])])]);

        $this->spannerClient->executeStreamingSql(
            Argument::that(function (ExecuteSqlRequest $request) {
                $this->assertNotNull($transaction = $request->getTransaction());
                $this->assertNotNull($txnOptions = $transaction->getBegin());
                $this->assertNotNull($readWriteTxnOptions = $txnOptions->getReadWrite());
                $this->assertEquals(ReadLockMode::OPTIMISTIC, $readWriteTxnOptions->getReadLockMode());
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalledTimes(2)
            ->willReturn($stream->reveal());

        $lockModeOptions = [
            'transaction' => [
                'begin' => [
                    'readWrite' => ['readLockMode' => ReadLockMode::OPTIMISTIC],
                ]
            ]
         ];

        $this->operation->execute($this->session, $sql, $lockModeOptions);

        $transaction = $this->prophesize(Transaction::class)->reveal();
        $this->operation->executeUpdate($this->session, $transaction, $sql, $lockModeOptions);
    }

    public function testTransactionWithExcludeTxnFromChangeStreams()
    {
        $this->spannerClient->beginTransaction(
            Argument::that(function (BeginTransactionRequest $request) {
                $this->assertTrue($request->getOptions()->getExcludeTxnFromChangeStreams());
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalled()
            ->willReturn(new TransactionProto(['id' => 'foo']));

        $transaction = $this->operation->transaction($this->session, [
           'transactionOptions' => ['excludeTxnFromChangeStreams' => true]
        ]);

        $this->assertEquals('foo', $transaction->id());
    }

    public function testTransactionWithPrecommitToken()
    {
        $precommitToken = new MultiplexedSessionPrecommitToken([
            'precommit_token' => 'my-precommit-token',
        ]);
        $this->spannerClient->beginTransaction(
            Argument::cetera()
        )
            ->shouldBeCalled()
            ->willReturn(new TransactionProto([
                'id' => self::TRANSACTION,
                'precommit_token' => $precommitToken,
            ]));

        $t = $this->operation->transaction($this->session);
        $this->assertInstanceOf(Transaction::class, $t);
        $this->assertEquals(self::TRANSACTION, $t->id());

        $ref = new \ReflectionClass(Transaction::class);
        $prop = $ref->getProperty('precommitToken');
        $this->assertNotNull($prop->getValue($t));
        $this->assertEquals($precommitToken, $prop->getValue($t));
    }

    public function testExecuteAndExecuteUpdateWithExcludeTxnFromChangeStreams()
    {
        $sql = 'SELECT example FROM sql_query';

        $resultSet = new ResultSet(['stats' => new ResultSetStats(['row_count_exact' => 0])]);
        $stream = $this->prophesize(ServerStream::class);
        $stream->readAll()->shouldBeCalledTimes(2)->willReturn([$resultSet]);

        $this->spannerClient->executeStreamingSql(
            Argument::that(function (ExecuteSqlRequest $request) {
                $this->assertTrue($request->getTransaction()->getBegin()->getExcludeTxnFromChangeStreams());
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalledTimes(2)
            ->willReturn($stream->reveal());

        $this->operation->execute($this->session, $sql, [
           'transaction' => ['begin' => ['excludeTxnFromChangeStreams' => true]]
        ]);

        $transaction = $this->prophesize(Transaction::class)->reveal();

        $this->operation->executeUpdate($this->session, $transaction, $sql, [
           'transaction' => ['begin' => ['excludeTxnFromChangeStreams' => true]]
        ]);
    }

    public function testSnapshot()
    {
        $this->spannerClient->beginTransaction(
            Argument::that(function ($request) {
                return $request->getSession() == $this->session->name();
            }),
            Argument::type('array')
        )
            ->shouldBeCalled()
            ->willReturn(new TransactionProto(['id' => self::TRANSACTION]));

        $snap = $this->operation->snapshot($this->session);
        $this->assertInstanceOf(Snapshot::class, $snap);
        $this->assertEquals(Snapshot::TYPE_PRE_ALLOCATED, $snap->type());
        $this->assertEquals(self::TRANSACTION, $snap->id());
    }

    public function testSnapshotSingleUse()
    {
        $this->spannerClient->beginTransaction(Argument::cetera())->shouldNotBeCalled();

        $snap = $this->operation->snapshot($this->session, ['singleUse' => true]);
        $this->assertInstanceOf(Snapshot::class, $snap);
        $this->assertEquals(Snapshot::TYPE_SINGLE_USE, $snap->type());
        $this->assertNull($snap->id());
    }

    public function testSnapshotWithTimestamp()
    {
        $this->spannerClient->beginTransaction(
            Argument::that(function ($request) {
                return $request->getSession() == $this->session->name();
            }),
            Argument::type('array')
        )
            ->shouldBeCalled()
            ->willReturn(new TransactionProto([
                'id' => self::TRANSACTION,
                'read_timestamp' => new TimestampProto(['seconds' => (new \DateTime(self::TIMESTAMP))->format('U')])
            ]));

        $snap = $this->operation->snapshot($this->session);
        $this->assertInstanceOf(Snapshot::class, $snap);
        $this->assertEquals(self::TRANSACTION, $snap->id());
        $this->assertInstanceOf(Timestamp::class, $snap->readTimestamp());
    }

    public function testPartitionQuery()
    {
        $sql = 'SELECT * FROM Posts WHERE ID = @id';
        $params = ['id' => 10];
        $transactionId = 'foo';

        $partitionToken1 = 'token1';
        $partitionToken2 = 'token2';

        $this->spannerClient->partitionQuery(
            Argument::that(function ($request) use ($sql, $transactionId, $partitionToken1, $partitionToken2) {
                $this->assertEquals($request->getSql(), $sql);
                $this->assertEquals(self::SESSION, $request->getSession());
                $this->assertEquals(
                    ['id' => '10'],
                    json_decode($request->getParams()->serializeToJsonString(), true)
                );
                $this->assertEquals(Database::TYPE_INT64, $request->getParamTypes()['id']->getCode());
                $this->assertEquals($transactionId, $request->getTransaction()->getId());
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalled()
            ->willReturn(new PartitionResponse([
                'partitions' => [
                    new Partition(['partition_token' => $partitionToken1]),
                    new Partition(['partition_token' => $partitionToken2]),
                ]
            ]));

        $res = $this->operation->partitionQuery($this->session, $transactionId, $sql, [
            'parameters' => $params,
            'dataBoostEnabled' => true
        ]);

        $this->assertContainsOnlyInstancesOf(QueryPartition::class, $res);
        $this->assertCount(2, $res);
        $this->assertEquals($partitionToken1, $res[0]->token());
        $this->assertEquals($partitionToken2, $res[1]->token());
        $this->assertTrue($res[0]->options()['dataBoostEnabled']);
    }

    public function testPartitionRead()
    {
        $params = ['id' => 10];
        $transactionId = 'foo';

        $partitionToken1 = 'token1';
        $partitionToken2 = 'token2';

        $this->spannerClient->partitionRead(
            Argument::that(function ($request) {
                $this->assertEquals('Posts', $request->getTable());
                $this->assertEquals(self::SESSION, $request->getSession());
                $this->assertEquals(true, $request->getKeySet()->getAll());
                $this->assertEquals(['foo'], $this->serializer->encodeMessage($request)['columns']);
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalled()
            ->willReturn(new PartitionResponse([
                'partitions' => [
                    new Partition(['partition_token' => $partitionToken1]),
                    new Partition(['partition_token' => $partitionToken2]),
                ]
            ]));

        $res = $this->operation->partitionRead(
            $this->session,
            $transactionId,
            'Posts',
            new KeySet(['all' => true]),
            ['foo']
        );

        $this->assertContainsOnlyInstancesOf(ReadPartition::class, $res);
        $this->assertCount(2, $res);
        $this->assertEquals($partitionToken1, $res[0]->token());
        $this->assertEquals($partitionToken2, $res[1]->token());
    }

    public function testPartitionReadWithOptions()
    {
        $transactionId = 'foo';
        $partitionToken1 = 'token1';
        $options = [
            'headers' => ['custom-header' => 'value'],
            'retrySettings' => ['retriesEnabled' => false],
            'timeoutMillis' => 1234,
            'transportOptions' => ['grpc' => ['timeout' => 100]],
            'dataBoostEnabled' => true,
        ];

        $this->spannerClient->partitionRead(
            Argument::any(),
            Argument::that(function (array $callOptions) {
                $this->assertEquals($callOptions['headers']['custom-header'], 'value');
                $this->assertEquals($callOptions['retrySettings'], ['retriesEnabled' => false]);
                $this->assertEquals($callOptions['timeoutMillis'], 1234);
                $this->assertEquals($callOptions['transportOptions'], ['grpc' => ['timeout' => 100]]);
                return true;
            })
        )
            ->shouldBeCalled()
            ->willReturn(new PartitionResponse([
                'partitions' => [
                    new Partition(['partition_token' => $partitionToken1]),
                ]
            ]));

        $res = $this->operation->partitionRead(
            $this->session,
            $transactionId,
            'Posts',
            new KeySet(['all' => true]),
            ['foo'],
            $options
        );

        $this->assertContainsOnlyInstancesOf(ReadPartition::class, $res);
        $this->assertCount(1, $res);
        $this->assertEquals($partitionToken1, $res[0]->token());
        $this->assertTrue($res[0]->options()['dataBoostEnabled']);
    }

    public function testCommitWithPrecommitTokenOnRetry()
    {
        $precommitToken = new MultiplexedSessionPrecommitToken([
            'precommit_token' => '123',
        ]);
        $failureResponse = (new CommitResponse())
            ->setPrecommitToken($precommitToken);
        $callCount = 0;
        $this->spannerClient->commit(
            Argument::that(function (CommitRequest $request) use (&$callCount, $precommitToken) {
                $callCount++;
                if ($callCount === 1) {
                    $this->assertCount(1, $request->getMutations());
                    $this->assertNull($request->getPrecommitToken());
                } else {
                    $this->assertCount(0, $request->getMutations());
                    $this->assertEquals($precommitToken, $request->getPrecommitToken());
                }
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalledTimes(2)
            ->willReturn(
                $failureResponse,
                $this->commitResponse()
            );

        $mutation = $this->operation->mutation(Operation::OP_INSERT, 'Posts', ['foo' => 'bar']);
        $response = $this->operation->commit($this->session, [$mutation]);
        $this->assertInstanceOf(CommitResponse::class, $response);
    }

    public function testCommitWithPrecommitTokenOnRetryOnlyRetriesOnce()
    {
        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Commit has not submitted');

        $failureResponse = (new CommitResponse())
            ->setPrecommitToken(new MultiplexedSessionPrecommitToken([
                'precommit_token' => '123',
            ]));
        $this->spannerClient->commit(
            Argument::type(CommitRequest::class),
            Argument::type('array')
        )
            ->shouldBeCalledTimes(2)
            ->willReturn(
                $failureResponse,
                $failureResponse,
            );

        $mutation = $this->operation->mutation(Operation::OP_INSERT, 'Posts', ['foo' => 'bar']);
        $response = $this->operation->commit($this->session, [$mutation]);
        $this->assertInstanceOf(CommitResponse::class, $response);
    }

    public function testMergeClientContextMergesLayersImmutably()
    {
        $base = $this->operation->mergeClientContext([
            'secureContext' => [
                'env' => 'prod',
                'user_id' => 'default-user',
                'level' => 0,
                'active' => false,
                'empty_str' => '',
                'nullable' => null,
            ],
        ]);
        $this->assertInstanceOf(ClientContext::class, $base);

        $merged = $this->operation->mergeClientContext($base, [
            'secureContext' => [
                'user_id' => 'override-user',
                'role' => 'admin',
                'flag' => true,
            ],
        ]);
        $this->assertInstanceOf(ClientContext::class, $merged);

        // Ensure $base MapField was not mutated and falsy values are preserved.
        $baseEncoded = $this->serializer->encodeMessage($base);
        $this->assertEquals([
            'secureContext' => [
                'env' => 'prod',
                'user_id' => 'default-user',
                'level' => 0,
                'active' => false,
                'empty_str' => '',
                'nullable' => null,
            ],
        ], $baseEncoded);

        $mergedEncoded = $this->serializer->encodeMessage($merged);
        $this->assertEquals([
            'secureContext' => [
                'env' => 'prod',
                'user_id' => 'override-user',
                'level' => 0,
                'active' => false,
                'empty_str' => '',
                'nullable' => null,
                'role' => 'admin',
                'flag' => true,
            ],
        ], $mergedEncoded);

        // Empty and null inputs normalize to null so no empty ClientContext is sent.
        $this->assertNull($this->operation->mergeClientContext());
        $this->assertNull($this->operation->mergeClientContext(null, []));
        $this->assertNull($this->operation->mergeClientContext(['secureContext' => []]));
        $this->assertNull($this->operation->mergeClientContext(new ClientContext()));
    }

    public function testMergeRequestOptionsPrecedenceAndImmutability()
    {
        $operation = new Operation(
            $this->spannerClient->reveal(),
            $this->serializer,
            [
                'defaultClientContext' => [
                    'secureContext' => [
                        'env' => 'prod',
                        'tenant_id' => 'client-tenant',
                        'role' => 'guest',
                    ],
                ],
                'clientContext' => [
                    'secureContext' => [
                        'tenant_id' => 'db-tenant',
                        'user_id' => 'db-user',
                    ],
                ],
            ]
        );

        $scopedRequestOptions = $this->serializer->decodeMessage(new RequestOptions(), [
            'clientContext' => [
                'secureContext' => ['role' => 'editor'],
            ],
        ]);

        // First call overrides role and adds an ephemeral key while preserving sibling options.
        $mergedFirst = $operation->mergeRequestOptions([
            'requestOptions' => [
                'requestTag' => 'q-tag',
                'priority' => Priority::PRIORITY_HIGH,
                'clientContext' => [
                    'secureContext' => [
                        'role' => 'admin',
                        'ephemeral' => 'only-first',
                    ],
                ],
            ],
        ], $scopedRequestOptions);

        $this->assertEquals('q-tag', $mergedFirst['requestOptions']['requestTag']);
        $this->assertEquals(Priority::PRIORITY_HIGH, $mergedFirst['requestOptions']['priority']);
        $this->assertEquals([
            'secureContext' => [
                'env' => 'prod',
                'tenant_id' => 'db-tenant',
                'user_id' => 'db-user',
                'role' => 'admin',
                'ephemeral' => 'only-first',
            ],
        ], $this->serializer->encodeMessage($mergedFirst['requestOptions']['clientContext']));

        // Second call with no per-request or scoped context must still see unmodified defaults.
        $mergedSecond = $operation->mergeRequestOptions([]);
        $this->assertEquals([
            'secureContext' => [
                'env' => 'prod',
                'tenant_id' => 'db-tenant',
                'user_id' => 'db-user',
                'role' => 'guest',
            ],
        ], $this->serializer->encodeMessage($mergedSecond['requestOptions']['clientContext']));

        // When allowSecureContext is false, secureContext is stripped while sibling fields remain.
        $stripped = $operation->mergeRequestOptions([
            'requestOptions' => [
                'requestTag' => 'r-tag',
                'clientContext' => [
                    'secureContext' => ['role' => 'admin'],
                ],
            ],
        ], $scopedRequestOptions, false);
        $this->assertEquals(['requestTag' => 'r-tag'], $stripped['requestOptions']);

        // When array requestOptions only contained clientContext, requestOptions is unset entirely.
        $strippedEmpty = $operation->mergeRequestOptions([
            'requestOptions' => [
                'clientContext' => [
                    'secureContext' => ['role' => 'admin'],
                ],
            ],
        ], $scopedRequestOptions, false);
        $this->assertArrayNotHasKey('requestOptions', $strippedEmpty);

        // RequestOptions proto input merges immutably when allowSecureContext is true.
        $protoInput = $this->serializer->decodeMessage(new RequestOptions(), [
            'requestTag' => 'proto-tag',
            'priority' => Priority::PRIORITY_LOW,
            'clientContext' => [
                'secureContext' => ['role' => 'proto-role'],
            ],
        ]);
        $mergedProto = $operation->mergeRequestOptions(
            ['requestOptions' => $protoInput],
            $scopedRequestOptions,
            true
        );
        $this->assertInstanceOf(RequestOptions::class, $mergedProto['requestOptions']);
        $this->assertEquals('proto-tag', $mergedProto['requestOptions']->getRequestTag());
        $this->assertEquals(Priority::PRIORITY_LOW, $mergedProto['requestOptions']->getPriority());
        $this->assertEquals([
            'secureContext' => [
                'env' => 'prod',
                'tenant_id' => 'db-tenant',
                'user_id' => 'db-user',
                'role' => 'proto-role',
            ],
        ], $this->serializer->encodeMessage($mergedProto['requestOptions']->getClientContext()));
        // Caller proto was not mutated.
        $this->assertEquals([
            'secureContext' => ['role' => 'proto-role'],
        ], $this->serializer->encodeMessage($protoInput->getClientContext()));

        // RequestOptions proto input strips clientContext immutably when allowSecureContext is false.
        $strippedProto = $operation->mergeRequestOptions(
            ['requestOptions' => $protoInput],
            $scopedRequestOptions,
            false
        );
        $this->assertFalse($strippedProto['requestOptions']->hasClientContext());
        $this->assertEquals('proto-tag', $strippedProto['requestOptions']->getRequestTag());
        $this->assertTrue($protoInput->hasClientContext());
    }

    public function testPartitionQueryAndReadDoNotSerializeRequestOptions()
    {
        $requestOptions = [
            'clientContext' => [
                'secureContext' => ['worker' => 'batch-1'],
            ],
        ];

        $this->spannerClient->partitionQuery(
            Argument::type(PartitionQueryRequest::class),
            Argument::any()
        )->shouldBeCalledOnce()->willReturn(new PartitionResponse([
            'partitions' => [new Partition(['partition_token' => 'q-tok'])],
        ]));

        $this->spannerClient->partitionRead(
            Argument::type(PartitionReadRequest::class),
            Argument::any()
        )->shouldBeCalledOnce()->willReturn(new PartitionResponse([
            'partitions' => [new Partition(['partition_token' => 'r-tok'])],
        ]));

        $queryPartitions = $this->operation->partitionQuery(
            $this->session,
            self::TRANSACTION,
            'SELECT 1',
            ['requestOptions' => $requestOptions]
        );
        $this->assertArrayNotHasKey('requestOptions', $queryPartitions[0]->options());
        $this->assertStringNotContainsString('secureContext', base64_decode($queryPartitions[0]->serialize()));

        $readPartitions = $this->operation->partitionRead(
            $this->session,
            self::TRANSACTION,
            'Users',
            new KeySet(['all' => true]),
            ['id'],
            ['requestOptions' => $requestOptions]
        );
        $this->assertArrayNotHasKey('requestOptions', $readPartitions[0]->options());
        $this->assertStringNotContainsString('secureContext', base64_decode($readPartitions[0]->serialize()));
    }

    private function executeAndReadResponseStream(?string $transactionId = null)
    {
        $stream = $this->prophesize(ServerStream::class);
        $stream->readAll()->willReturn($this->executeAndReadResponse($transactionId));

        return $stream->reveal();
    }

    private function executeAndReadResponse(?string $transactionId = null)
    {
        $transactionMetadata = [];
        if ($transactionId) {
            $transactionMetadata = ['transaction' => new TransactionProto(['id' => $transactionId])];
        }
        yield new PartialResultSet([
            'metadata' => new ResultSetMetadata([
                'row_type' => new StructType([
                    'fields' => [
                        new Field([
                            'name' => 'ID',
                            'type' => new Type(['code' => Database::TYPE_INT64])
                        ]),
                    ]
                ])
            ] + $transactionMetadata),
            'values' => [
                new Value(['string_value' => '10'])
            ]
        ]);
    }

    private function commitResponse($commit = [])
    {
        return new CommitResponse($commit + [
            'commit_timestamp' => new TimestampProto([
                'seconds' => (new \DateTime(self::TIMESTAMP))->format('U'),
                'nanos' => 534799000
            ])
        ]);
    }
}
