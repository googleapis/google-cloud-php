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

use Google\ApiCore\InsecureCredentialsWrapper;
use Google\ApiCore\OperationResponse;
use Google\ApiCore\Page;
use Google\ApiCore\PagedListResponse;
use Google\ApiCore\ServerStream;
use Google\Auth\Cache\MemoryCacheItemPool;
use Google\Cloud\Core\Int64;
use Google\Cloud\Core\Iterator\ItemIterator;
use Google\Cloud\Core\LongRunning\LongRunningOperation;
use Google\Cloud\Core\Testing\GrpcTestTrait;
use Google\Cloud\Core\Testing\Snippet\Fixtures;
use Google\Cloud\Spanner\Admin\Database\V1\Client\DatabaseAdminClient;
use Google\Cloud\Spanner\Admin\Instance\V1\Client\InstanceAdminClient;
use Google\Cloud\Spanner\Admin\Instance\V1\Instance as InstanceProto;
use Google\Cloud\Spanner\Admin\Instance\V1\InstanceConfig;
use Google\Cloud\Spanner\Admin\Instance\V1\ListInstanceConfigsResponse;
use Google\Cloud\Spanner\Admin\Instance\V1\ListInstancesResponse;
use Google\Cloud\Spanner\Batch\BatchClient;
use Google\Cloud\Spanner\Bytes;
use Google\Cloud\Spanner\CommitTimestamp;
use Google\Cloud\Spanner\Database;
use Google\Cloud\Spanner\Date;
use Google\Cloud\Spanner\Instance;
use Google\Cloud\Spanner\InstanceConfiguration;
use Google\Cloud\Spanner\KeyRange;
use Google\Cloud\Spanner\KeySet;
use Google\Cloud\Spanner\Numeric;
use Google\Cloud\Spanner\PgJsonb;
use Google\Cloud\Spanner\PgNumeric;
use Google\Cloud\Spanner\PgOid;
use Google\Cloud\Spanner\Serializer;
use Google\Cloud\Spanner\SpannerClient;
use Google\Cloud\Spanner\Timestamp;
use Google\Cloud\Spanner\V1\BeginTransactionRequest;
use Google\Cloud\Spanner\V1\Client\SpannerClient as GapicSpannerClient;
use Google\Cloud\Spanner\V1\ExecuteSqlRequest;
use Google\Cloud\Spanner\V1\PartialResultSet;
use Google\Cloud\Spanner\V1\Partition;
use Google\Cloud\Spanner\V1\PartitionQueryRequest;
use Google\Cloud\Spanner\V1\PartitionResponse;
use Google\Cloud\Spanner\V1\ResultSetMetadata;
use Google\Cloud\Spanner\V1\Session;
use Google\Cloud\Spanner\V1\StructType;
use Google\Cloud\Spanner\V1\StructType\Field;
use Google\Cloud\Spanner\V1\Transaction as TransactionProto;
use Google\Cloud\Spanner\V1\TransactionOptions\IsolationLevel;
use Google\Cloud\Spanner\V1\TransactionOptions\ReadWrite\ReadLockMode;
use Google\Cloud\Spanner\V1\Type;
use Google\Cloud\Spanner\V1\TypeCode;
use Google\Protobuf\Duration;
use Google\Protobuf\Timestamp as TimestampProto;
use Google\Protobuf\Value;
use Grpc\Channel;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use ReflectionClass;

/**
 * @group spanner
 */
class SpannerClientTest extends TestCase
{
    use GrpcTestTrait;
    use ProphecyTrait;

    const PROJECT = 'my-awesome-project';
    const INSTANCE = 'inst';
    const DATABASE = 'db';
    const CONFIG = 'conf';
    const SESSION = 'sess';

    private $serializer;
    private SpannerClient $spannerClient;
    private $instanceAdminClient;
    private $gapicSpannerClient;
    private $directedReadOptionsIncludeReplicas;
    private $operationResponse;

    public function setUp(): void
    {
        $this->checkAndSkipGrpcTests();

        $this->serializer = new Serializer();

        $this->directedReadOptionsIncludeReplicas = [
            'includeReplicas' => [
                'replicaSelections' => [
                    'location' => 'us-central1',
                    'type' => 'READ_WRITE',
                    'autoFailoverDisabled' => false
                ]
            ]
        ];

        $this->instanceAdminClient = $this->prophesize(InstanceAdminClient::class);
        $this->gapicSpannerClient = $this->prophesize(GapicSpannerClient::class);
        $this->gapicSpannerClient->addMiddleware(Argument::cetera());
        $this->gapicSpannerClient->prependMiddleware(Argument::cetera());
        $this->gapicSpannerClient->createSession(Argument::cetera())->willReturn(new Session([
            'name' => self::SESSION,
            'multiplexed' => true,
            'create_time' => new TimestampProto(['seconds' => time()]),
        ]));
        $this->spannerClient = new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'directedReadOptions' => $this->directedReadOptionsIncludeReplicas,
            'gapicSpannerClient' => $this->gapicSpannerClient->reveal(),
            'gapicSpannerInstanceAdminClient' => $this->instanceAdminClient->reveal(),
            'cacheItemPool' => new MemoryCacheItemPool(),
        ]);

        $this->operationResponse = $this->prophesize(OperationResponse::class);
    }

    public function testBatch()
    {
        $batch = $this->spannerClient->batch('foo', 'bar');
        $this->assertInstanceOf(BatchClient::class, $batch);

        $ref = new ReflectionClass($batch);
        $prop = $ref->getProperty('session');

        $this->assertEquals(
            self::SESSION,
            $prop->getValue($batch)->name()
        );
    }

    /**
     * @group spanner-admin
     */
    public function testInstanceConfigurations()
    {
        $page = $this->prophesize(Page::class);
        $page->getResponseObject()
            ->willReturn(new ListInstanceConfigsResponse([
                'instance_configs' => [
                    new InstanceConfig([
                        'name' => InstanceAdminClient::instanceConfigName(self::PROJECT, self::CONFIG),
                        'display_name' => 'Bar'
                    ]),
                    new InstanceConfig([
                        'name' => InstanceAdminClient::instanceConfigName(self::PROJECT, self::CONFIG),
                        'display_name' => 'Bat'
                    ]),
                ]
            ]));
        $pagedListResponse = $this->prophesize(PagedListResponse::class);
        $pagedListResponse->getPage()
            ->willReturn($page->reveal());

        $this->instanceAdminClient->listInstanceConfigs(
            Argument::that(function ($request) {
                return $request->getParent() == InstanceAdminClient::projectName(self::PROJECT);
            }),
            Argument::type('array')
        )
            ->shouldBeCalled()
            ->willReturn($pagedListResponse->reveal());

        $configs = $this->spannerClient->instanceConfigurations();

        $this->assertInstanceOf(ItemIterator::class, $configs);

        $configs = iterator_to_array($configs);
        $this->assertCount(2, $configs);
        $this->assertInstanceOf(InstanceConfiguration::class, $configs[0]);
        $this->assertInstanceOf(InstanceConfiguration::class, $configs[1]);
    }

    /**
     * @group spanner-admin
     */
    public function testPagedInstanceConfigurations()
    {
        $page1 = $this->prophesize(Page::class);
        $page1->getResponseObject()
            ->willReturn(new ListInstanceConfigsResponse([
                'instance_configs' => [
                    new InstanceConfig([
                        'name' => 'projects/foo/instanceConfigs/bar',
                        'display_name' => 'Bar'
                    ])
                ],
                'next_page_token' => 'fooBar'
            ]));

        $pagedListResponse1 = $this->prophesize(PagedListResponse::class);
        $pagedListResponse1->getPage()
            ->willReturn($page1->reveal());

        $page2 = $this->prophesize(Page::class);
        $page2->getResponseObject()
            ->willReturn(new ListInstanceConfigsResponse([
                'instance_configs' => [
                    new InstanceConfig([
                        'name' => 'projects/foo/instanceConfigs/bat',
                        'display_name' => 'Bat'
                    ])
                ]
            ]));

        $pagedListResponse2 = $this->prophesize(PagedListResponse::class);
        $pagedListResponse2->getPage()
            ->willReturn($page2->reveal());

        $iteration = 0;
        $this->instanceAdminClient->listInstanceConfigs(
            Argument::that(function ($request) use (&$iteration) {
                $iteration++;
                return $this->serializer->encodeMessage($request)['parent']
                    == InstanceAdminClient::projectName(self::PROJECT) && $iteration == 1;
            }),
            Argument::type('array')
        )
            ->shouldBeCalled()
            ->willReturn($pagedListResponse1->reveal());

        $this->instanceAdminClient->listInstanceConfigs(
            Argument::that(function ($request) use (&$iteration) {
                return $this->serializer->encodeMessage($request)['parent']
                    == InstanceAdminClient::projectName(self::PROJECT) && $iteration == 2;
            }),
            Argument::type('array')
        )
            ->shouldBeCalled()
            ->willReturn($pagedListResponse2->reveal());

        $configs = $this->spannerClient->instanceConfigurations();

        $this->assertInstanceOf(ItemIterator::class, $configs);

        $configs = iterator_to_array($configs);
        $this->assertCount(2, $configs);
        $this->assertInstanceOf(InstanceConfiguration::class, $configs[0]);
        $this->assertInstanceOf(InstanceConfiguration::class, $configs[1]);
    }

    /**
     * @group spanner-admin
     */
    public function testInstanceConfiguration()
    {
        $config = $this->spannerClient->instanceConfiguration('bar');

        $this->assertInstanceOf(InstanceConfiguration::class, $config);
        $this->assertEquals('bar', InstanceAdminClient::parseName($config->name())['instance_config']);
    }

    /**
     * @group spanner-admin
     */
    public function testCreateInstance()
    {
        $this->instanceAdminClient->createInstance(
            Argument::that(function ($request) use (&$iteration) {
                $message = $this->serializer->encodeMessage($request);
                $this->assertEquals(
                    $message['instance']['name'],
                    InstanceAdminClient::instanceName(self::PROJECT, self::INSTANCE)
                );
                $this->assertEquals(
                    $message['instance']['config'],
                    InstanceAdminClient::instanceConfigName(self::PROJECT, self::CONFIG)
                );
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalled()
            ->willReturn($this->operationResponse->reveal());

        $config = $this->prophesize(InstanceConfiguration::class);
        $config->name()->willReturn(InstanceAdminClient::instanceConfigName(self::PROJECT, self::CONFIG));

        $operation = $this->spannerClient->createInstance($config->reveal(), self::INSTANCE);

        $this->assertInstanceOf(LongRunningOperation::class, $operation);
    }

    /**
     * @group spanner-admin
     */
    public function testCreateInstanceWithNodes()
    {
        $this->instanceAdminClient->createInstance(
            Argument::that(function ($request) {
                $message = $this->serializer->encodeMessage($request);
                if ($message['instance']['name'] !== InstanceAdminClient::instanceName(self::PROJECT, self::INSTANCE)) {
                    return false;
                }

                if ($message['instance']['config'] !== InstanceAdminClient::instanceConfigName(
                    self::PROJECT,
                    self::CONFIG
                )) {
                    return false;
                }

                return isset($message['instance']['nodeCount']) && $message['instance']['nodeCount'] === 2;
            }),
            Argument::type('array')
        )
            ->shouldBeCalled()
            ->willReturn($this->operationResponse->reveal());

        $config = $this->prophesize(InstanceConfiguration::class);
        $config->name()->willReturn(InstanceAdminClient::instanceConfigName(self::PROJECT, self::CONFIG));

        $operation = $this->spannerClient->createInstance($config->reveal(), self::INSTANCE, [
            'nodeCount' => 2
        ]);

        $this->assertInstanceOf(LongRunningOperation::class, $operation);
    }

    /**
     * @group spanner-admin
     */
    public function testCreateInstanceWithProcessingUnits()
    {
        $this->instanceAdminClient->createInstance(
            Argument::that(function ($request) {
                $message = $this->serializer->encodeMessage($request);
                if ($message['instance']['name'] !== InstanceAdminClient::instanceName(
                    self::PROJECT,
                    self::INSTANCE
                )) {
                    return false;
                }
                if ($message['instance']['config'] !== InstanceAdminClient::instanceConfigName(
                    self::PROJECT,
                    self::CONFIG
                )) {
                    return false;
                }

                return isset($message['instance']['processingUnits'])
                    && $message['instance']['processingUnits'] === 2000;
            }),
            Argument::type('array')
        )
            ->shouldBeCalled()
            ->willReturn($this->operationResponse->reveal());

        $config = $this->prophesize(InstanceConfiguration::class);
        $config->name()->willReturn(InstanceAdminClient::instanceConfigName(self::PROJECT, self::CONFIG));

        $operation = $this->spannerClient->createInstance($config->reveal(), self::INSTANCE, [
            'processingUnits' => 2000
        ]);

        $this->assertInstanceOf(LongRunningOperation::class, $operation);
    }

    /**
     * @group spanner-admin
     */
    public function testCreateInstanceRaisesInvalidArgument()
    {
        $this->expectException(InvalidArgumentException::class);

        $config = $this->prophesize(InstanceConfiguration::class);

        $this->spannerClient->createInstance($config->reveal(), self::INSTANCE, [
            'nodeCount' => 2,
            'processingUnits' => 2000,
        ]);
    }

    /**
     * @group spanner-admin
     */
    public function testInstance()
    {
        $i = $this->spannerClient->instance('foo');
        $this->assertInstanceOf(Instance::class, $i);
        $this->assertEquals('foo', InstanceAdminClient::parseName($i->name())['instance']);
    }

    /**
     * @group spanner-admin
     */
    public function testInstanceWithInstanceArray()
    {
        $i = $this->spannerClient->instance('foo', ['key' => 'val']);
        $this->assertEquals('val', $i->info()['key']);
    }

    /**
     * @group spanner-admin
     */
    public function testInstances()
    {
        $page = $this->prophesize(Page::class);
        $page->getResponseObject()
            ->willReturn(new ListInstancesResponse([
                'instances' => [
                    new InstanceProto(['name' => 'projects/test-project/instances/foo']),
                    new InstanceProto(['name' => 'projects/test-project/instances/bar']),
                ]
            ]));
        $pagedListResponse = $this->prophesize(PagedListResponse::class);
        $pagedListResponse->getPage()
            ->willReturn($page->reveal());
        $this->instanceAdminClient->listInstances(
            Argument::that(function ($request) {
                $this->assertEquals(
                    $request->getParent(),
                    InstanceAdminClient::projectName(self::PROJECT)
                );
                return true;
            }),
            Argument::type('array')
        )
            ->shouldBeCalled()
            ->willReturn($pagedListResponse->reveal());

        $instances = $this->spannerClient->instances();
        $this->assertInstanceOf(ItemIterator::class, $instances);

        $instances = iterator_to_array($instances);
        $this->assertCount(2, $instances);
        $this->assertEquals('foo', InstanceAdminClient::parseName($instances[0]->name())['instance']);
        $this->assertEquals('bar', InstanceAdminClient::parseName($instances[1]->name())['instance']);
    }

    public function testConnect()
    {
        $database = $this->spannerClient->connect(self::INSTANCE, self::DATABASE);
        $this->assertInstanceOf(Database::class, $database);
        $this->assertEquals(self::DATABASE, DatabaseAdminClient::parseName($database->name())['database']);
    }

    public function testConnectWithInstance()
    {
        $inst = $this->spannerClient->instance(self::INSTANCE);
        $database = $this->spannerClient->connect($inst, self::DATABASE);
        $this->assertInstanceOf(Database::class, $database);
        $this->assertEquals(self::DATABASE, DatabaseAdminClient::parseName($database->name())['database']);
    }

    public function testKeyset()
    {
        $ks = $this->spannerClient->keySet();
        $this->assertInstanceOf(KeySet::class, $ks);
    }

    public function testKeyRange()
    {
        $kr = $this->spannerClient->keyRange();
        $this->assertInstanceOf(KeyRange::class, $kr);
    }

    public function testBytes()
    {
        $b = $this->spannerClient->bytes('foo');
        $this->assertInstanceOf(Bytes::class, $b);
        $this->assertEquals(base64_encode('foo'), (string) $b);
    }

    public function testDate()
    {
        $d = $this->spannerClient->date(new \DateTime());
        $this->assertInstanceOf(Date::class, $d);
    }

    public function testTimestamp()
    {
        $ts = $this->spannerClient->timestamp(new \DateTime());
        $this->assertInstanceOf(Timestamp::class, $ts);
    }

    public function testNumeric()
    {
        $n = $this->spannerClient->numeric('12345.123456789');
        $this->assertInstanceOf(Numeric::class, $n);
    }

    public function testPgNumeric()
    {
        $decimalVal = $this->spannerClient->pgNumeric('12345.123456789');
        $this->assertInstanceOf(PgNumeric::class, $decimalVal);

        $scientificVal = $this->spannerClient->pgNumeric('1.09E100');
        $this->assertInstanceOf(PgNumeric::class, $scientificVal);
    }

    public function testPgJsonB()
    {
        $strVal = $this->spannerClient->pgJsonb('{}');
        $this->assertInstanceOf(PgJsonb::class, $strVal);

        $arrVal = $this->spannerClient->pgJsonb(['a' => 1, 'b' => 2]);
        $this->assertInstanceOf(PgJsonb::class, $arrVal);

        $stub = $this->prophesize('stdClass');
        $stub->willImplement('JsonSerializable');
        $stub->jsonSerialize()->willReturn(['a' => 1, 'b' => null]);
        $objVal = $this->spannerClient->pgJsonb($stub->reveal());
        $this->assertInstanceOf(PgJsonb::class, $objVal);
    }

    public function testPgOid()
    {
        $oidVal = $this->spannerClient->pgOid('123');
        $this->assertInstanceOf(PgOid::class, $oidVal);
    }

    public function testInt64()
    {
        $i64 = $this->spannerClient->int64('123');
        $this->assertInstanceOf(Int64::class, $i64);
    }

    public function testDuration()
    {
        $d = $this->spannerClient->duration(10, 1);
        $this->assertInstanceOf(Duration::class, $d);
    }

    public function testCommitTimestamp()
    {
        $t = $this->spannerClient->commitTimestamp();
        $this->assertInstanceOf(CommitTimestamp::class, $t);
    }

    public function testSpannerClientDatabaseRole()
    {
        $instance = $this->prophesize(Instance::class);
        $instance->database(Argument::any(), Argument::withEntry('databaseRole', 'Reader'))->shouldBeCalled();
        $this->spannerClient->connect($instance->reveal(), self::DATABASE, ['databaseRole' => 'Reader']);
    }

    public function testSpannerClientWithDirectedRead()
    {
        $instance = $this->spannerClient->instance('testInstance');
        $this->assertEquals(
            $instance->directedReadOptions(),
            $this->directedReadOptionsIncludeReplicas
        );
    }

    public function testClientPassesIsolationLevel()
    {
        /** @var SpannerClient $client */
        $client = new SpannerClient([
            'projectId' => self::PROJECT,
            'directedReadOptions' => $this->directedReadOptionsIncludeReplicas,
            'isolationLevel' => IsolationLevel::REPEATABLE_READ,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
        ]);

        $reflectedClient = new ReflectionClass($client);
        $property = $reflectedClient->getProperty('isolationLevel');
        $this->assertEquals(
            IsolationLevel::REPEATABLE_READ,
            $property->getValue($client)
        );

        $instance = $client->instance('test');
        $reflectedInstance = new ReflectionClass($instance);
        $property = $reflectedInstance->getProperty('isolationLevel');
        $this->assertEquals(
            IsolationLevel::REPEATABLE_READ,
            $property->getValue($instance)
        );

        $database = $instance->database('test');
        $reflectedDb = new ReflectionClass($database);
        $property = $reflectedDb->getProperty('isolationLevel');
        $this->assertEquals(
            IsolationLevel::REPEATABLE_READ,
            $property->getValue($database)
        );
    }

    public function testTransactionHasCorrectIsolationLevel()
    {
        /** @var SpannerClient $client */
        $client = new SpannerClient([
            'projectId' => self::PROJECT,
            'directedReadOptions' => $this->directedReadOptionsIncludeReplicas,
            'isolationLevel' => IsolationLevel::REPEATABLE_READ,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
        ]);

        $reflectedClient = new ReflectionClass($client);
        $property = $reflectedClient->getProperty('isolationLevel');
        $this->assertEquals(
            IsolationLevel::REPEATABLE_READ,
            $property->getValue($client)
        );

        $instance = $client->instance('test');
        $reflectedInstance = new ReflectionClass($instance);
        $property = $reflectedInstance->getProperty('isolationLevel');
        $this->assertEquals(
            IsolationLevel::REPEATABLE_READ,
            $property->getValue($instance)
        );

        $database = $instance->database('test');
        $reflectedDb = new ReflectionClass($database);
        $property = $reflectedDb->getProperty('isolationLevel');
        $this->assertEquals(
            IsolationLevel::REPEATABLE_READ,
            $property->getValue($database)
        );
    }

    public function testClientPassesReadLockMode()
    {
        /** @var SpannerClient $client */
        $client = new SpannerClient([
            'projectId' => self::PROJECT,
            'directedReadOptions' => $this->directedReadOptionsIncludeReplicas,
            'readLockMode' => ReadLockMode::PESSIMISTIC,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
        ]);

        $reflectedClient = new ReflectionClass($client);
        $property = $reflectedClient->getProperty('readLockMode');
        $this->assertEquals(
            ReadLockMode::PESSIMISTIC,
            $property->getValue($client)
        );

        $instance = $client->instance('test');
        $reflectedInstance = new ReflectionClass($instance);
        $property = $reflectedInstance->getProperty('readLockMode');
        $this->assertEquals(
            ReadLockMode::PESSIMISTIC,
            $property->getValue($instance)
        );

        $database = $instance->database('test');
        $reflectedDb = new ReflectionClass($database);
        $property = $reflectedDb->getProperty('readLockMode');
        $this->assertEquals(
            ReadLockMode::PESSIMISTIC,
            $property->getValue($database)
        );
    }

    public function testTransactionHasCorrectReadLockMode()
    {
        /** @var SpannerClient $client */
        $client = new SpannerClient([
            'projectId' => self::PROJECT,
            'directedReadOptions' => $this->directedReadOptionsIncludeReplicas,
            'readLockMode' => ReadLockMode::PESSIMISTIC,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
        ]);

        $reflectedClient = new ReflectionClass($client);
        $property = $reflectedClient->getProperty('readLockMode');
        $this->assertEquals(
            ReadLockMode::PESSIMISTIC,
            $property->getValue($client)
        );

        $instance = $client->instance('test');
        $reflectedInstance = new ReflectionClass($instance);
        $property = $reflectedInstance->getProperty('readLockMode');
        $this->assertEquals(
            ReadLockMode::PESSIMISTIC,
            $property->getValue($instance)
        );

        $database = $instance->database('test');
        $reflectedDb = new ReflectionClass($database);
        $property = $reflectedDb->getProperty('readLockMode');
        $this->assertEquals(
            ReadLockMode::PESSIMISTIC,
            $property->getValue($database)
        );
    }

    /**
     * @runInSeparateProcess
     */
    public function testOptionsWithoutChannelIncreasesChannelId()
    {
        $this->assertEquals(1, $this->getTotalChannel($this->spannerClient));

        /** @var SpannerClient $client */
        $client2 = new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'directedReadOptions' => $this->directedReadOptionsIncludeReplicas,
            'gapicSpannerClient' => $this->gapicSpannerClient->reveal(),
            'gapicSpannerInstanceAdminClient' => $this->instanceAdminClient->reveal(),
            'cacheItemPool' => new MemoryCacheItemPool()
        ]);

        $this->assertEquals(2, $this->getTotalChannel($client2));
    }

    /**
     * @runInSeparateProcess
     */
    public function testOptionsWithChannelDoesNotIncreasesChannelId()
    {
        $channel = $this->prophesize(Channel::class);
        $revealedChannel = $channel->reveal();

        $client = new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'directedReadOptions' => $this->directedReadOptionsIncludeReplicas,
            'gapicSpannerClient' => $this->gapicSpannerClient->reveal(),
            'gapicSpannerInstanceAdminClient' => $this->instanceAdminClient->reveal(),
            'cacheItemPool' => new MemoryCacheItemPool(),
            'transportOptions' => [
                'grpc' => [
                    'channel' => $revealedChannel
                ]
            ]
        ]);

        // This is 2 as the setUp method generates one client and the id 1 gets clawed before this test runs.
        $this->assertEquals(2, $this->getTotalChannel($client));

        $client2 = new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'directedReadOptions' => $this->directedReadOptionsIncludeReplicas,
            'gapicSpannerClient' => $this->gapicSpannerClient->reveal(),
            'gapicSpannerInstanceAdminClient' => $this->instanceAdminClient->reveal(),
            'cacheItemPool' => new MemoryCacheItemPool(),
            'transportOptions' => [
                'grpc' => [
                    'channel' => $revealedChannel
                ]
            ]
        ]);

        // This number should not increase
        $this->assertEquals(2, $this->getTotalChannel($client));
    }

    /**
     * @runInSeparateProcess
     */
    public function testCreateMultipleInstancesWithAndWithoutChannels()
    {
        // The setup method should have the first channel created
        $this->assertEquals(1, $this->getTotalChannel($this->spannerClient));

        $channel = $this->prophesize(Channel::class);
        $revealedChannel = $channel->reveal();

        // This client is using a shared channel. This has not been previously used, so this should increase the count.
        $client = new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'directedReadOptions' => $this->directedReadOptionsIncludeReplicas,
            'gapicSpannerClient' => $this->gapicSpannerClient->reveal(),
            'gapicSpannerInstanceAdminClient' => $this->instanceAdminClient->reveal(),
            'cacheItemPool' => new MemoryCacheItemPool(),
            'transportOptions' => [
                'grpc' => [
                    'channel' => $revealedChannel
                ]
            ]
        ]);
        $this->assertEquals(2, $this->getTotalChannel($client));

        // This client is not using a shared channel, increasing the total once more to 3 channels.
        $client2 = new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'directedReadOptions' => $this->directedReadOptionsIncludeReplicas,
            'gapicSpannerClient' => $this->gapicSpannerClient->reveal(),
            'gapicSpannerInstanceAdminClient' => $this->instanceAdminClient->reveal(),
            'cacheItemPool' => new MemoryCacheItemPool(),
        ]);

        $this->assertEquals(3, $this->getTotalChannel($client2));

        $channel2 = $this->prophesize(Channel::class);
        $revealedChannel2 = $channel2->reveal();

        // This is using an entirely new Channel. This should increase the total channels to 4.
        $client3 = new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'directedReadOptions' => $this->directedReadOptionsIncludeReplicas,
            'gapicSpannerClient' => $this->gapicSpannerClient->reveal(),
            'gapicSpannerInstanceAdminClient' => $this->instanceAdminClient->reveal(),
            'cacheItemPool' => new MemoryCacheItemPool(),
            'transportOptions' => [
                'grpc' => [
                    'channel' => $revealedChannel2
                ]
            ]
        ]);
        $this->assertEquals(4, $this->getTotalChannel($client3));

        // This is using the channel created at the beginning of the test and should be shared.
        // As this has been seen before, the total should not increase.
        $client4 = new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'directedReadOptions' => $this->directedReadOptionsIncludeReplicas,
            'gapicSpannerClient' => $this->gapicSpannerClient->reveal(),
            'gapicSpannerInstanceAdminClient' => $this->instanceAdminClient->reveal(),
            'cacheItemPool' => new MemoryCacheItemPool(),
            'transportOptions' => [
                'grpc' => [
                    'channel' => $revealedChannel
                ]
            ]
        ]);

        $this->assertEquals(4, $this->getTotalChannel($client4));
    }

    private function getTotalChannel(SpannerClient $client): int
    {
        $reflection = new ReflectionClass($client);
        $property = $reflection->getProperty('totalActiveChannels');
        return $property->getValue($client);
    }

    public function testConfigureKeepAlive()
    {
        $client = new SpannerClient([
            'projectId' => 'test-project',
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
        ]);
        $reflection = new ReflectionClass($client);
        $method = $reflection->getMethod('configureKeepAlive');

        $config = [];
        $newConfig = $method->invoke($client, $config);

        $this->assertArrayHasKey('transportConfig', $newConfig);
        $this->assertArrayHasKey('grpc', $newConfig['transportConfig']);
        $this->assertArrayHasKey('stubOpts', $newConfig['transportConfig']['grpc']);
        $this->assertArrayHasKey('grpc.keepalive_time_ms', $newConfig['transportConfig']['grpc']['stubOpts']);
        $this->assertEquals(
            120 * 1000, // 120 seconds x 1000
            $newConfig['transportConfig']['grpc']['stubOpts']['grpc.keepalive_time_ms']
        );

        // Test that it doesn't overwrite existing config
        $config = [
            'transportConfig' => [
                'grpc' => [
                    'stubOpts' => [
                        'foo' => 'bar'
                    ]
                ]
            ]
        ];
        $newConfig = $method->invoke($client, $config);
        $this->assertEquals('bar', $newConfig['transportConfig']['grpc']['stubOpts']['foo']);
        $this->assertEquals(
            120 * 1000, // 120 seconds x 1000
            $newConfig['transportConfig']['grpc']['stubOpts']['grpc.keepalive_time_ms']
        );
    }

    public function testBuiltinMetricsDisabledByDefault()
    {
        $gapicSpannerClient = $this->prophesize(GapicSpannerClient::class);
        $gapicSpannerClient->prependMiddleware(Argument::any())
            ->shouldBeCalledTimes(1);
        $gapicSpannerClient->addMiddleware(Argument::any())
            ->shouldBeCalledTimes(1);

        new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'gapicSpannerClient' => $gapicSpannerClient->reveal(),
        ]);
    }

    public function testBuiltinMetricsCanBeEnabled()
    {
        $gapicSpannerClient = $this->prophesize(GapicSpannerClient::class);
        $gapicSpannerClient->prependMiddleware(Argument::any())
            ->shouldBeCalledTimes(2);
        $gapicSpannerClient->addMiddleware(Argument::any())
            ->shouldBeCalledTimes(2);

        new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'gapicSpannerClient' => $gapicSpannerClient->reveal(),
            'enableBuiltInMetrics' => true,
        ]);
    }

    /**
     * @runInSeparateProcess
     */
    public function testSpannerClientInstantiatesWithoutDelayWhenMetricsDisabled()
    {
        // This test ensures that the SpannerClient does not hit the GCE metadata server
        // when enableBuiltInMetrics is false, which prevents a 1.5 second delay.
        // It's run in a separate process to ensure the GCE static cache is empty.
        $start = microtime(true);
        new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE()
        ]);
        $end = microtime(true);

        // Assert that the client instantiated quickly.
        // If it probed the GCE metadata server without a mock, it would take ~1.5s to time out.
        $this->assertLessThan(1.0, $end - $start);
    }

    public function testBuiltInMetricsDisabledOutsideDefaultUniverseDomain()
    {
        $gapicSpannerClient = $this->prophesize(GapicSpannerClient::class);
        $gapicSpannerClient->prependMiddleware(Argument::any())
            ->shouldBeCalledTimes(1);
        $gapicSpannerClient->addMiddleware(Argument::any())
            ->shouldBeCalledTimes(1);

        new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'gapicSpannerClient' => $gapicSpannerClient->reveal(),
            'enableBuiltInMetrics' => true,
            'universeDomain' => 'example.com',
        ]);
    }

    public function testBuiltInMetricsRequiresStrictBoolean()
    {
        $gapicSpannerClient = $this->prophesize(GapicSpannerClient::class);
        $gapicSpannerClient->prependMiddleware(Argument::any())
            ->shouldBeCalledTimes(1);
        $gapicSpannerClient->addMiddleware(Argument::any())
            ->shouldBeCalledTimes(1);

        new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'gapicSpannerClient' => $gapicSpannerClient->reveal(),
            'enableBuiltInMetrics' => 'false',
        ]);
    }

    /**
     * @runInSeparateProcess
     */
    public function testBuiltInMetricsDisabledWhenUniverseDomainEnvVarSet()
    {
        putenv('GOOGLE_CLOUD_UNIVERSE_DOMAIN=example.com');
        $gapicSpannerClient = $this->prophesize(GapicSpannerClient::class);
        $gapicSpannerClient->prependMiddleware(Argument::any())
            ->shouldBeCalledTimes(1);
        $gapicSpannerClient->addMiddleware(Argument::any())
            ->shouldBeCalledTimes(1);

        new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'gapicSpannerClient' => $gapicSpannerClient->reveal(),
            'enableBuiltInMetrics' => true,
        ]);
    }

    public function testConnectAndBatchForwardClientContext()
    {
        $this->gapicSpannerClient->createSession(Argument::cetera())->willReturn(new Session([
            'name' => GapicSpannerClient::sessionName(
                self::PROJECT,
                self::INSTANCE,
                self::DATABASE,
                self::SESSION
            ),
            'multiplexed' => true,
            'create_time' => new TimestampProto(['seconds' => time()]),
        ]));

        $client = new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'clientContext' => [
                'secureContext' => [
                    'env' => 'prod',
                    'tenant_id' => 'client-tenant',
                ],
            ],
            'gapicSpannerClient' => $this->gapicSpannerClient->reveal(),
            'gapicSpannerInstanceAdminClient' => $this->instanceAdminClient->reveal(),
            'cacheItemPool' => new MemoryCacheItemPool(),
        ]);

        $partial = new PartialResultSet([
            'metadata' => new ResultSetMetadata([
                'row_type' => new StructType([
                    'fields' => [
                        new Field([
                            'name' => 'col',
                            'type' => new Type(['code' => TypeCode::STRING]),
                        ]),
                    ],
                ]),
            ]),
            'values' => [new Value(['string_value' => 'ok'])],
        ]);
        $makeStream = function () use ($partial) {
            $stream = $this->prophesize(ServerStream::class);
            $stream->readAll()->will(function () use ($partial) {
                yield $partial;
            });
            return $stream->reveal();
        };

        // connect() merges client + database + per-request clientContext.
        $this->gapicSpannerClient->executeStreamingSql(
            Argument::that(function (ExecuteSqlRequest $request) {
                $encoded = $this->serializer->encodeMessage($request->getRequestOptions()->getClientContext());
                $sql = $request->getSql();
                if ($sql === 'SELECT 1') {
                    $this->assertEquals([
                        'secureContext' => [
                            'env' => 'prod',
                            'tenant_id' => 'db-tenant',
                            'user_id' => 'u1',
                        ],
                    ], $encoded);
                } elseif ($sql === 'SELECT 3') {
                    $this->assertEquals([
                        'secureContext' => [
                            'env' => 'prod',
                            'tenant_id' => 'inst-db-tenant',
                        ],
                    ], $encoded);
                } else {
                    $this->assertEquals([
                        'secureContext' => [
                            'env' => 'prod',
                            'tenant_id' => 'batch-tenant',
                        ],
                    ], $encoded);
                }
                return true;
            }),
            Argument::any()
        )->shouldBeCalledTimes(3)->willReturn($makeStream(), $makeStream(), $makeStream());

        $database = $client->connect(self::INSTANCE, self::DATABASE, [
            'clientContext' => [
                'secureContext' => ['tenant_id' => 'db-tenant'],
            ],
        ]);
        iterator_to_array($database->execute('SELECT 1', [
            'requestOptions' => [
                'clientContext' => [
                    'secureContext' => ['user_id' => 'u1'],
                ],
            ],
        ])->rows());

        // instance()->database() inherits client default and merges database-level clientContext.
        $instanceDb = $client->instance(self::INSTANCE)->database(self::DATABASE, [
            'clientContext' => [
                'secureContext' => ['tenant_id' => 'inst-db-tenant'],
            ],
        ]);
        iterator_to_array($instanceDb->execute('SELECT 3')->rows());

        // batch() omits secureContext on BeginTransaction and applies client + batch context on partition execution.
        $this->gapicSpannerClient->beginTransaction(
            Argument::that(function (BeginTransactionRequest $request) {
                $requestOptions = $request->getRequestOptions();
                $this->assertTrue($requestOptions === null || !$requestOptions->hasClientContext());
                return true;
            }),
            Argument::any()
        )->shouldBeCalledOnce()->willReturn(new TransactionProto([
            'id' => 'batch-txn',
            'read_timestamp' => new TimestampProto(['seconds' => time()]),
        ]));

        $this->gapicSpannerClient->partitionQuery(
            Argument::type(PartitionQueryRequest::class),
            Argument::any()
        )->shouldBeCalledOnce()->willReturn(new PartitionResponse([
            'partitions' => [new Partition(['partition_token' => 'tok-1'])],
        ]));

        $batch = $client->batch(self::INSTANCE, self::DATABASE, [
            'clientContext' => [
                'secureContext' => ['tenant_id' => 'batch-tenant'],
            ],
        ]);
        $snapshot = $batch->snapshot();
        $this->assertStringNotContainsString('secureContext', base64_decode($snapshot->serialize()));
        $partitions = $snapshot->partitionQuery('SELECT 2');
        $this->assertArrayNotHasKey('requestOptions', $partitions[0]->options());
        iterator_to_array($snapshot->executePartition($partitions[0])->rows());
    }

    public function testBuiltInMetricsDisabledWithCustomApiEndpoint()
    {
        $gapicSpannerClient = $this->prophesize(GapicSpannerClient::class);
        $gapicSpannerClient->prependMiddleware(Argument::any())
            ->shouldBeCalledTimes(1);
        $gapicSpannerClient->addMiddleware(Argument::any())
            ->shouldBeCalledTimes(1);

        new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'gapicSpannerClient' => $gapicSpannerClient->reveal(),
            'apiEndpoint' => 'spanner.example.com:443',
            'enableBuiltInMetrics' => true,
        ]);
    }

    public function testBuiltInMetricsDisabledWithEmulatorEnvVar()
    {
        $previousEmulatorHost = getenv('SPANNER_EMULATOR_HOST');
        putenv('SPANNER_EMULATOR_HOST=localhost:9010');

        try {
            $gapicSpannerClient = $this->prophesize(GapicSpannerClient::class);
            $gapicSpannerClient->prependMiddleware(Argument::any())
                ->shouldBeCalledTimes(1);
            $gapicSpannerClient->addMiddleware(Argument::any())
                ->shouldBeCalledTimes(1);

            new SpannerClient([
                'projectId' => self::PROJECT,
                'gapicSpannerClient' => $gapicSpannerClient->reveal(),
                'enableBuiltInMetrics' => true,
            ]);
        } finally {
            if ($previousEmulatorHost === false) {
                putenv('SPANNER_EMULATOR_HOST');
            } else {
                putenv('SPANNER_EMULATOR_HOST=' . $previousEmulatorHost);
            }
        }
    }

    public function testBuiltInMetricsDisabledWithHasEmulatorOption()
    {
        $gapicSpannerClient = $this->prophesize(GapicSpannerClient::class);
        $gapicSpannerClient->prependMiddleware(Argument::any())
            ->shouldBeCalledTimes(1);
        $gapicSpannerClient->addMiddleware(Argument::any())
            ->shouldBeCalledTimes(1);

        new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'gapicSpannerClient' => $gapicSpannerClient->reveal(),
            'hasEmulator' => true,
            'enableBuiltInMetrics' => true,
        ]);
    }

    public function testBuiltInMetricsDisabledWithInsecureCredentials()
    {
        $gapicSpannerClient = $this->prophesize(GapicSpannerClient::class);
        $gapicSpannerClient->prependMiddleware(Argument::any())
            ->shouldBeCalledTimes(1);
        $gapicSpannerClient->addMiddleware(Argument::any())
            ->shouldBeCalledTimes(1);

        new SpannerClient([
            'projectId' => self::PROJECT,
            'credentials' => new InsecureCredentialsWrapper(),
            'gapicSpannerClient' => $gapicSpannerClient->reveal(),
            'enableBuiltInMetrics' => true,
        ]);
    }
}
