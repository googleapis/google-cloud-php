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

namespace Google\Cloud\BigQuery\Tests\Unit;

use Google\ApiCore\Call;
use Google\ApiCore\CredentialsWrapper;
use Google\ApiCore\ServerStream;
use Google\ApiCore\Transport\TransportInterface;
use Google\ApiCore\Transport\Grpc\ServerStreamingCallWrapper;
use Google\ApiCore\ValidationException;
use Google\Auth\FetchAuthTokenInterface;
use Google\Auth\HttpHandler\Guzzle6HttpHandler;
use Google\Cloud\BigQuery\ArrowQueryResults;
use Google\Cloud\BigQuery\BigNumeric;
use Google\Cloud\BigQuery\BigQueryClient;
use Google\Cloud\BigQuery\Bytes;
use Google\Cloud\BigQuery\Connection\ConnectionInterface;
use Google\Cloud\BigQuery\CopyJobConfiguration;
use Google\Cloud\BigQuery\Dataset;
use Google\Cloud\BigQuery\Date;
use Google\Cloud\BigQuery\Exception\JobException;
use Google\Cloud\BigQuery\ExtractJobConfiguration;
use Google\Cloud\BigQuery\Geography;
use Google\Cloud\BigQuery\Job;
use Google\Cloud\BigQuery\JobConfigurationInterface;
use Google\Cloud\BigQuery\Json;
use Google\Cloud\BigQuery\LoadJobConfiguration;
use Google\Cloud\BigQuery\Numeric;
use Google\Cloud\BigQuery\QueryJobConfiguration;
use Google\Cloud\BigQuery\QueryResults;
use Google\Cloud\BigQuery\Storage\V1\ArrowRecordBatch;
use Google\Cloud\BigQuery\Storage\V1\ArrowSchema;
use Google\Cloud\BigQuery\Storage\V1\ArrowSerializationOptions\CompressionCodec;
use Google\Cloud\BigQuery\Storage\V1\ArrowSerializationOptions\PicosTimestampPrecision;
use Google\Cloud\BigQuery\Storage\V1\Client\BigQueryReadClient;
use Google\Cloud\BigQuery\Storage\V1\CreateReadSessionRequest;
use Google\Cloud\BigQuery\Storage\V1\DataFormat;
use Google\Cloud\BigQuery\Storage\V1\ReadRowsRequest;
use Google\Cloud\BigQuery\Storage\V1\ReadRowsResponse;
use Google\Cloud\BigQuery\Storage\V1\ReadSession;
use Google\Cloud\BigQuery\Storage\V1\ReadStream;
use Google\Cloud\BigQuery\Time;
use Google\Cloud\BigQuery\Timestamp;
use Google\Cloud\Core\Exception\GoogleException;
use Google\Cloud\Core\Int64;
use Google\Cloud\Core\RequestBuilder;
use Google\Cloud\Core\Testing\GrpcTestTrait;
use Google\Cloud\Core\Testing\Snippet\Fixtures;
use Google\Cloud\Core\Testing\TestHelpers;
use Google\Cloud\Core\Upload\AbstractUploader;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Exception\ServerException;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Psr\Log\LoggerInterface;
use stdClass;

/**
 * @group bigquery
 */
class BigQueryClientTest extends TestCase
{
    use GrpcTestTrait;
    use ProphecyTrait;

    const JOB_ID = 'myJobId';
    const PROJECT_ID = 'myProjectId';
    const DATASET_ID = 'myDatasetId';
    const TABLE_ID = 'myTableId';
    const QUERY_STRING = 'someQuery';
    const LOCATION = 'asia-northeast1';

    public $connection;

    private $jobResponse = [
        'jobReference' => [
            'jobId' => self::JOB_ID
        ],
        'status' => [
            'state' => 'RUNNING'
        ]
    ];

    public function setUp(): void
    {
        $this->connection = $this->prophesize(ConnectionInterface::class);
    }

    public function getClient($options = [])
    {
        return TestHelpers::stub(
            BigQueryClient::class,
            [
                'options' => [
                    'projectId' => self::PROJECT_ID
                ] + $options
            ]
        );
    }

    public function testQueryConfig()
    {
        $query = $this->getClient()->queryConfig(self::QUERY_STRING);

        $this->assertInstanceOf(QueryJobConfiguration::class, $query);
    }

    public function testQueryUsesDefaultLocation()
    {
        $client = $this->getClient(['location' => self::LOCATION]);
        $query = $client->queryConfig(self::QUERY_STRING);

        $this->assertEquals(
            self::LOCATION,
            $query->toArray()['jobReference']['location']
        );
    }

    public function testRunsQuery()
    {
        $client = $this->getClient();
        $query = $client->query(self::QUERY_STRING, [
            'jobReference' => ['jobId' => self::JOB_ID]
        ]);
        $this->connection->insertJob([
            'projectId' => self::PROJECT_ID,
            'configuration' => [
                'query' => [
                    'query' => self::QUERY_STRING,
                    'useLegacySql' => false
                ]
            ],
            'jobReference' => [
                'projectId' => self::PROJECT_ID,
                'jobId' => self::JOB_ID
            ]
        ])
            ->willReturn([
                'jobReference' => ['jobId' => self::JOB_ID]
            ])
            ->shouldBeCalledTimes(1);

        $this->connection->getQueryResults(Argument::allOf(
            Argument::withEntry('projectId', self::PROJECT_ID),
            Argument::withEntry('jobId', self::JOB_ID)
        ))
            ->willReturn([
                'jobReference' => [
                    'jobId' => self::JOB_ID
                ],
                'jobComplete' => true
            ])
            ->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());
        $queryResults = $client->runQuery($query);

        $this->assertInstanceOf(QueryResults::class, $queryResults);
        $this->assertEquals(self::JOB_ID, $queryResults->identity()['jobId']);
    }

    public function testRunQueryStateless()
    {
        $client = $this->getClient();
        $query = $client->query(self::QUERY_STRING);

        $this->connection->query(Argument::allOf(
            Argument::withEntry('projectId', self::PROJECT_ID),
            Argument::withEntry('query', self::QUERY_STRING),
            Argument::withEntry('jobCreationMode', 'JOB_CREATION_OPTIONAL')
        ))
            ->willReturn([
                'jobComplete' => true,
                'schema' => ['fields' => []],
                'rows' => []
            ])
            ->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());
        $queryResults = $client->runQuery($query);

        $this->assertInstanceOf(QueryResults::class, $queryResults);
        $this->assertEquals('', $queryResults->identity()['jobId']);
        $this->assertTrue($queryResults->isComplete());
    }

    public function testRunQueryStatelessWithPagination()
    {
        $client = $this->getClient();
        $query = $client->query(self::QUERY_STRING);

        $this->connection->query(Argument::allOf(
            Argument::withEntry('projectId', self::PROJECT_ID),
            Argument::withEntry('query', self::QUERY_STRING),
            Argument::withEntry('jobCreationMode', 'JOB_CREATION_OPTIONAL')
        ))
            ->willReturn([
                'jobComplete' => true,
                'jobReference' => [
                    'jobId' => self::JOB_ID,
                    'projectId' => self::PROJECT_ID
                ],
                'schema' => [
                    'fields' => [
                        ['name' => 'col1', 'type' => 'STRING']
                    ]
                ],
                'rows' => [
                    ['f' => [['v' => 'val1']]]
                ],
                'pageToken' => 'next-page-token'
            ])
            ->shouldBeCalledTimes(1);

        $this->connection->getQueryResults(Argument::allOf(
            Argument::withEntry('projectId', self::PROJECT_ID),
            Argument::withEntry('jobId', self::JOB_ID),
            Argument::withEntry('pageToken', 'next-page-token')
        ))
            ->willReturn([
                'jobComplete' => true,
                'rows' => [
                    ['f' => [['v' => 'val2']]]
                ]
            ])
            ->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());
        $results = $client->runQuery($query);
        $rows = iterator_to_array($results);

        $this->assertCount(2, $rows);
        $this->assertEquals('val1', $rows[0]['col1']);
        $this->assertEquals('val2', $rows[1]['col1']);
    }

    public function testRunQueryJobQueryEndpointReturnsAJob()
    {
        $client = $this->getClient();
        $query = $client->query(self::QUERY_STRING);

        $this->connection->query(Argument::allOf(
            Argument::withEntry('projectId', self::PROJECT_ID),
            Argument::withEntry('query', self::QUERY_STRING),
            Argument::withEntry('jobCreationMode', 'JOB_CREATION_OPTIONAL')
        ))
            ->willReturn([
                'jobReference' => ['jobId' => self::JOB_ID]
            ])
            ->shouldBeCalledTimes(1);

        $this->connection->insertJob(Argument::any())
            ->shouldNotBeCalled();

        $this->connection->getQueryResults(Argument::allOf(
            Argument::withEntry('projectId', self::PROJECT_ID),
            Argument::withEntry('jobId', self::JOB_ID)
        ))
            ->willReturn([
                'jobReference' => [
                    'jobId' => self::JOB_ID
                ],
                'jobComplete' => true
            ])
            ->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());
        $queryResults = $client->runQuery($query);

        $this->assertInstanceOf(QueryResults::class, $queryResults);
        $this->assertEquals(self::JOB_ID, $queryResults->identity()['jobId']);
        $this->assertTrue($queryResults->isComplete());
    }

    /**
     * @dataProvider queryOptionsDataProvider
     */
    public function testRunQueryNonStatelessUsesStatefulPath(string $optionName, mixed $value)
    {
        $client = $this->getClient();
        $query = $client->query(self::QUERY_STRING);
        $query->$optionName($value);

        $this->connection->query(Argument::any())
            ->shouldNotbeCalled();

        $this->connection->insertJob(Argument::any())
            ->willReturn([
                'jobReference' => ['jobId' => self::JOB_ID]
            ])
            ->shouldBeCalledTimes(1);

        $this->connection->getQueryResults(Argument::any())
            ->willReturn([
                'jobReference' => [
                    'jobId' => self::JOB_ID
                ],
                'jobComplete' => true
            ])
            ->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());
        $queryResults = $client->runQuery($query);

        $this->assertInstanceOf(QueryResults::class, $queryResults);
        $this->assertNotEmpty($queryResults->identity()['jobId']);
        $this->assertTrue($queryResults->isComplete());
    }

    public function testRunQueryUsingJobUsesStatefulPath()
    {
        $client = $this->getClient();
        $query = $client->query(self::QUERY_STRING, [
            'jobReference' => ['jobId' => self::JOB_ID]
        ]);

        $this->connection->query(Argument::any())
            ->shouldNotbeCalled();

        $this->connection->insertJob(Argument::any())
            ->willReturn([
                'jobReference' => ['jobId' => self::JOB_ID]
            ])
            ->shouldBeCalledTimes(1);

        $this->connection->getQueryResults(Argument::any())
            ->willReturn([
                'jobReference' => [
                    'jobId' => self::JOB_ID
                ],
                'jobComplete' => true
            ])
            ->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());
        $queryResults = $client->runQuery($query);

        $this->assertInstanceOf(QueryResults::class, $queryResults);
        $this->assertNotEmpty($queryResults->identity()['jobId']);
        $this->assertTrue($queryResults->isComplete());
    }

    public function testRunQueryStatelessWhichReturnsJob()
    {
        $client = $this->getClient();
        $query = $client->query(self::QUERY_STRING);

        $this->connection->query(Argument::allOf(
            Argument::withEntry('projectId', self::PROJECT_ID),
            Argument::withEntry('query', self::QUERY_STRING),
            Argument::withEntry('jobCreationMode', 'JOB_CREATION_OPTIONAL')
        ))
            ->willReturn([
                'jobReference' => [
                    'jobId' => self::JOB_ID,
                    'projectId' => self::PROJECT_ID,
                    'location' => self::LOCATION
                ],
                'jobComplete' => false,
                'schema' => ['fields' => []],
                'rows' => []
            ])
            ->shouldBeCalledTimes(1);

        $this->connection->getQueryResults(Argument::allOf(
            Argument::withEntry('projectId', self::PROJECT_ID),
            Argument::withEntry('jobId', self::JOB_ID)
        ))
            ->willReturn([
                'jobReference' => [
                    'jobId' => self::JOB_ID
                ],
                'jobComplete' => true
            ])
            ->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());
        $queryResults = $client->runQuery($query);

        $this->assertInstanceOf(QueryResults::class, $queryResults);
        $this->assertEquals(self::JOB_ID, $queryResults->identity()['jobId']);
        $this->assertTrue($queryResults->isComplete());
    }

    public function testRunsQueryWithRetry()
    {
        $client = $this->getClient();
        $query = $client->query(self::QUERY_STRING, [
            'jobReference' => ['jobId' => self::JOB_ID]
        ]);
        $this->connection->insertJob([
            'projectId' => self::PROJECT_ID,
            'configuration' => [
                'query' => [
                    'query' => self::QUERY_STRING,
                    'useLegacySql' => false
                ]
            ],
            'jobReference' => [
                'projectId' => self::PROJECT_ID,
                'jobId' => self::JOB_ID
            ]
        ])
            ->willReturn([
                'jobReference' => [
                    'jobId' => self::JOB_ID
                ],
                'jobComplete' => false
            ])
            ->shouldBeCalledTimes(1);

        $this->connection->getQueryResults(Argument::allOf(
            Argument::withEntry('projectId', self::PROJECT_ID),
            Argument::withEntry('jobId', self::JOB_ID)
        ))
            ->willReturn([
                'jobReference' => [
                    'jobId' => self::JOB_ID
                ],
                'jobComplete' => true
            ])
            ->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());
        $queryResults = $client->runQuery($query);

        $this->assertInstanceOf(QueryResults::class, $queryResults);
        $this->assertEquals(self::JOB_ID, $queryResults->identity()['jobId']);
    }

    public function testStartQuery()
    {
        $client = $this->getClient();
        $query = $client->query(self::QUERY_STRING, [
            'jobReference' => ['jobId' => self::JOB_ID]
        ]);
        $this->connection->insertJob([
            'projectId' => self::PROJECT_ID,
            'configuration' => [
                'query' => [
                    'query' => self::QUERY_STRING,
                    'useLegacySql' => false
                ]
            ],
            'jobReference' => [
                'projectId' => self::PROJECT_ID,
                'jobId' => self::JOB_ID
            ]
        ])
            ->willReturn([
                'jobReference' => ['jobId' => self::JOB_ID]
            ])
            ->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());
        $job = $client->startQuery($query);

        $this->assertInstanceOf(Job::class, $job);
        $this->assertEquals(self::JOB_ID, $job->id());
    }

    public function testGetsJob()
    {
        $client = $this->getClient();
        $client->___setProperty('connection', $this->connection->reveal());
        $this->assertInstanceOf(Job::class, $client->job(self::JOB_ID));
    }

    public function testGetsJobsWithNoResults()
    {
        $client = $this->getClient();
        $this->connection->listJobs(['projectId' => self::PROJECT_ID])
            ->willReturn([])
            ->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());
        $jobs = iterator_to_array($client->jobs());

        $this->assertEmpty($jobs);
    }

    public function testGetsJobsWithoutToken()
    {
        $client = $this->getClient();
        $this->connection->listJobs(['projectId' => self::PROJECT_ID])
            ->willReturn([
                'jobs' => [
                    ['jobReference' => ['jobId' => self::JOB_ID]]
                ]
            ])
            ->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());
        $jobs = iterator_to_array($client->jobs());

        $this->assertEquals(self::JOB_ID, $jobs[0]->id());
    }

    public function testGetsJobsWithToken()
    {
        $client = $this->getClient();
        $token = 'token';
        $this->connection->listJobs(['projectId' => self::PROJECT_ID])
            ->willReturn([
                'nextPageToken' => $token,
                'jobs' => [
                    ['jobReference' => ['jobId' => 'someOtherJobId']]
                ]
            ])->shouldBeCalledTimes(1);
        $this->connection->listJobs([
            'projectId' => self::PROJECT_ID,
            'pageToken' => $token
        ])
            ->willReturn([
                'jobs' => [
                    ['jobReference' => ['jobId' => self::JOB_ID]]
                ]
            ])->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());
        $job = iterator_to_array($client->jobs());

        $this->assertEquals(self::JOB_ID, $job[1]->id());
    }

    public function testGetsJobsWithTimeFilter()
    {
        $client = $this->getClient();
        $now = round(microtime(true) * 1000);
        $max = $now + 1000;
        $min = $now - 1000;
        $token = 'token';
        $this->connection->listJobs([
            'projectId' => self::PROJECT_ID,
            'maxCreationTime' => $max,
            'minCreationTime' => $min
        ])->willReturn([
            'jobs' => [
                ['jobReference' => ['jobId' => self::JOB_ID]]
            ]
        ])->shouldBeCalledTimes(1);
        $client->___setProperty('connection', $this->connection->reveal());
        $job = iterator_to_array($client->jobs([
            'minCreationTime' => $min,
            'maxCreationTime' => $max,
        ]));

        $this->assertEquals(self::JOB_ID, $job[0]->id());
    }

    public function testGetsDataset()
    {
        $client = $this->getClient();
        $client->___setProperty('connection', $this->connection->reveal());
        $dataset = $client->dataset(self::DATASET_ID);
        $this->assertInstanceOf(Dataset::class, $dataset);
        $this->assertEquals(self::PROJECT_ID, $dataset->identity()['projectId']);
    }

    public function testGetsDatasetWithOtherProjectId()
    {
        $projectId = 'otherProjectId';
        $client = $this->getClient();
        $client->___setProperty('connection', $this->connection->reveal());
        $dataset = $client->dataset(self::DATASET_ID, $projectId);
        $this->assertInstanceOf(Dataset::class, $dataset);
        $this->assertEquals($projectId, $dataset->identity()['projectId']);
    }

    public function testGetsDatasetsWithNoResults()
    {
        $client = $this->getClient();
        $this->connection->listDatasets(Argument::withEntry('projectId', self::PROJECT_ID))
            ->willReturn([])
            ->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());
        $datasets = iterator_to_array($client->datasets());

        $this->assertEmpty($datasets);
    }

    public function testGetsDatasetsWithoutToken()
    {
        $client = $this->getClient();
        $this->connection->listDatasets(Argument::withEntry('projectId', self::PROJECT_ID))
            ->willReturn([
                'datasets' => [
                    ['datasetReference' => ['datasetId' => self::DATASET_ID]]
                ]
            ])
            ->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());
        $datasets = iterator_to_array($client->datasets());

        $this->assertEquals(self::DATASET_ID, $datasets[0]->id());
    }

    public function testGetsDatasetsWithToken()
    {
        $client = $this->getClient();
        $this->connection->listDatasets(Argument::allOf(
            Argument::withEntry('projectId', self::PROJECT_ID),
            Argument::not(Argument::withKey('pageToken'))
        ))
            ->willReturn([
                'nextPageToken' => 'token',
                'datasets' => [
                    ['datasetReference' => ['datasetId' => 'someOtherdatasetId']]
                ]
            ])->shouldBeCalledTimes(1);

        $this->connection->listDatasets(Argument::allOf(
            Argument::withEntry('projectId', self::PROJECT_ID),
            Argument::withEntry('pageToken', 'token')
        ))
            ->willReturn([
                'datasets' => [
                    ['datasetReference' => ['datasetId' => self::DATASET_ID]]
                ]
            ])->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());
        $dataset = iterator_to_array($client->datasets());

        $this->assertEquals(self::DATASET_ID, $dataset[1]->id());
    }

    public function testCreatesDataset()
    {
        $client = $this->getClient();
        $this->connection->insertDataset(Argument::allOf(
            Argument::withEntry('projectId', self::PROJECT_ID),
            Argument::withEntry('datasetReference', [
                'datasetId' => self::DATASET_ID,
            ]),
            Argument::withEntry('friendlyName', 'A dataset.')
        ))
            ->willReturn([
                'datasetReference' => [
                    'datasetId' => self::DATASET_ID
                ]
            ])
            ->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());

        $dataset = $client->createDataset(self::DATASET_ID, [
            'metadata' => [
                'friendlyName' => 'A dataset.'
            ]
        ]);

        $this->assertInstanceOf(Dataset::class, $dataset);
    }

    public function testCreatesDatasetWithDefaultLocation()
    {
        $client = $this->getClient(['location' => self::LOCATION]);
        $this->connection->insertDataset([
            'friendlyName' => 'A dataset.',
            'location' => self::LOCATION,
            'projectId' => self::PROJECT_ID,
            'datasetReference' => [
                'datasetId' => self::DATASET_ID
            ],
            'retries' => 0
        ])
            ->willReturn([
                'datasetReference' => [
                    'datasetId' => self::DATASET_ID
                ]
            ])
            ->shouldBeCalledTimes(1);
        $client->___setProperty('connection', $this->connection->reveal());

        $dataset = $client->createDataset(self::DATASET_ID, [
            'metadata' => [
                'friendlyName' => 'A dataset.'
            ]
        ]);

        $this->assertInstanceOf(Dataset::class, $dataset);
    }

    /**
     * @dataProvider jobConfigDataProvider
     */
    public function testRunJob($expectedData, $expectedMethod, $returnedData)
    {
        $client = $this->getClient(['location' => self::LOCATION]);

        $jobConfig = $this->prophesize(JobConfigurationInterface::class);
        $jobConfig->toArray()
            ->willReturn($expectedData);
        $this->connection->$expectedMethod($expectedData)
            ->willReturn($returnedData)
            ->shouldBeCalledTimes(1);

        $this->connection->getJob(Argument::allOf(
            Argument::withEntry('projectId', self::PROJECT_ID),
            Argument::withEntry('jobId', self::JOB_ID)
        ))
            ->willReturn([
                'status' => [
                    'state' => 'DONE'
                ]
            ])
            ->shouldBeCalledTimes(1);

        $client->___setProperty('connection', $this->connection->reveal());
        $job = $client->runJob($jobConfig->reveal());

        $this->assertInstanceOf(Job::class, $job);
        $this->assertTrue($job->isComplete());
    }

    /**
     * @dataProvider jobConfigDataProvider
     */
    public function testStartJob($expectedData, $expectedMethod, $returnedData)
    {
        $client = $this->getClient(['location' => self::LOCATION]);

        $jobConfig = $this->prophesize(JobConfigurationInterface::class);
        $jobConfig->toArray()
            ->willReturn($expectedData);
        $this->connection->$expectedMethod($expectedData)
            ->willReturn($returnedData)
            ->shouldBeCalledTimes(1);

        $this->connection->getJob(Argument::any())
            ->shouldNotBeCalled();

        $client->___setProperty('connection', $this->connection->reveal());
        $job = $client->startJob($jobConfig->reveal());

        $this->assertInstanceOf(Job::class, $job);
        $this->assertFalse($job->isComplete());
        $this->assertEquals($this->jobResponse, $job->info());
    }

    public function queryOptionsDataProvider()
    {
        $destinationTable = $this->getClient()
            ->dataset(self::DATASET_ID)
            ->table('dummyTable');

        return [
            [
                'useLegacySql', true
            ],
            [
                'destinationTable', $destinationTable
            ],
            [
                'tableDefinitions', ['testDefinition']
            ],
            [
                'createDisposition', 'CREATE_IF_NEEDED'
            ],
            [
                'writeDisposition', 'WRITE_TRUNCATE'
            ],
            [
                'maximumBillingTier', 1
            ],
            [
                'timePartitioning', ['test']
            ],
            [
                'rangePartitioning', ['testRange']
            ],
            [
                'clustering', ['testClustering']
            ],
            [
                'destinationEncryptionConfiguration', ['ALLOW_FIELD_ADDITION']
            ],
            [
                'schemaUpdateOptions', ['ALLOW_FIELD_ADDITION']
            ],
            [
                'dryRun', true
            ],
            [
                'priority', 'BATCH'
            ]
        ];
    }

    public function jobConfigDataProvider()
    {
        $expected = [
            'projectId' => self::PROJECT_ID,
            'jobReference' => [
                'projectId' => self::PROJECT_ID,
                'jobId' => self::JOB_ID
            ]
        ];

        $uploader = $this->prophesize(AbstractUploader::class);
        $uploader->upload()
            ->willReturn($this->jobResponse)
            ->shouldBeCalledTimes(1);

        return [
            [
                $expected,
                'insertJob',
                $this->jobResponse
            ],
            [
                $expected + ['data' => 'abc'],
                'insertJobUpload',
                $uploader->reveal()
            ],
            [
                $expected + ['configuration' => [
                    'load' => [
                        'createSession' => true,
                        'connectionProperties' => [
                            'key' => 'session_id',
                            'value' => 'sessionId'
                        ]
                    ]
                ]],
                'insertJob',
                $this->jobResponse
            ]
        ];
    }

    public function testGetsBytes()
    {
        $bytes = $this->getClient()->bytes('1234');

        $this->assertInstanceOf(Bytes::class, $bytes);
    }

    public function testGetsNumeric()
    {
        $numeric = $this->getClient()->numeric('9');

        $this->assertInstanceOf(Numeric::class, $numeric);
    }

    public function testGetsBigNumeric()
    {
        $numeric = $this->getClient()->bigNumeric('9');

        $this->assertInstanceOf(BigNumeric::class, $numeric);
    }

    public function testGetsDate()
    {
        $date = $this->getClient()->date(new \DateTime());

        $this->assertInstanceOf(Date::class, $date);
    }

    public function testInt64()
    {
        $i = 1111;
        $i64 = $this->getClient()->int64($i);
        $this->assertInstanceOf(Int64::class, $i64);
        $this->assertEquals((string)$i, $i64->get());
    }

    public function testGetsTime()
    {
        $time = $this->getClient()->time(new \DateTime());

        $this->assertInstanceOf(Time::class, $time);
    }

    public function testGetsTimestamp()
    {
        $timestamp = $this->getClient()->timestamp(new \DateTime());

        $this->assertInstanceOf(Timestamp::class, $timestamp);
    }

    public function testDefaultLocationPropagatesToTable()
    {
        $client = $this->getClient(['location' => self::LOCATION]);
        $table = $client->dataset(self::DATASET_ID)
            ->table(self::TABLE_ID);

        $this->assertEquals(
            self::LOCATION,
            $table->load('1234')->toArray()['jobReference']['location']
        );
    }

    public function testDefaultLocationPropagatesToJob()
    {
        $client = $this->getClient(['location' => self::LOCATION]);

        $this->assertEquals(
            self::LOCATION,
            $client->job(self::JOB_ID)->identity()['location']
        );
    }

    public function testExplicitLocationPropagatesToJob()
    {
        $client = $this->getClient();

        $this->assertEquals(
            self::LOCATION,
            $client->job(
                self::JOB_ID,
                ['location' => self::LOCATION]
            )->identity()['location']
        );
    }

    public function testGetServiceAccount()
    {
        $expectedEmail = uniqid() . '@bigquery-encryption.iam.gserviceaccount.com';
        $client = $this->getClient();
        $this->connection->getServiceAccount([
            'projectId' => self::PROJECT_ID,
        ])
            ->willReturn([
                "kind" => "bigquery#getServiceAccountResponse",
                "email" => $expectedEmail
            ])
            ->shouldBeCalledTimes(1);
        $client->___setProperty('connection', $this->connection->reveal());
        $serviceAccount = $client->getServiceAccount();

        $this->assertEquals($expectedEmail, $serviceAccount);
    }

    public function testGetsGeography()
    {
        $geography = $this->getClient()->geography('POINT(10 20)');

        $this->assertInstanceOf(Geography::class, $geography);
    }

    public function testCopy()
    {
        $jobConfig = $this->getClient()->copy([
            'location' => 'world',
        ]);
        $this->assertInstanceOf(CopyJobConfiguration::class, $jobConfig);
        $config = $jobConfig->toArray();
        $this->assertEquals(self::PROJECT_ID, $config['projectId']);
        $this->assertEquals(self::PROJECT_ID, $config['jobReference']['projectId']);
        $this->assertEquals('world', $config['location']);
    }

    public function testExtract()
    {
        $jobConfig = $this->getClient()->extract([
            'location' => 'world',
        ]);
        $this->assertInstanceOf(ExtractJobConfiguration::class, $jobConfig);
        $config = $jobConfig->toArray();
        $this->assertEquals(self::PROJECT_ID, $config['projectId']);
        $this->assertEquals(self::PROJECT_ID, $config['jobReference']['projectId']);
        $this->assertEquals('world', $config['location']);
    }

    public function testLoad()
    {
        $jobConfig = $this->getClient()->load([
            'location' => 'world',
        ]);
        $this->assertInstanceOf(LoadJobConfiguration::class, $jobConfig);
        $config = $jobConfig->toArray();
        $this->assertEquals(self::PROJECT_ID, $config['projectId']);
        $this->assertEquals(self::PROJECT_ID, $config['jobReference']['projectId']);
        $this->assertEquals('world', $config['location']);
    }

    public function testGetsJson()
    {
        $json = $this->getClient()->json(json_encode(['id' => 1]));

        $this->assertInstanceOf(Json::class, $json);
    }

    /**
     * @runInSeparateProcess
     */
    public function testEnablingLoggerWithFlagLogsToStdOut()
    {
        putenv('GOOGLE_SDK_PHP_LOGGING=true');
        $client = new BigQueryClient([
            'projectId' => self::PROJECT_ID,
            'keyFilePath' => Fixtures::KEYFILE_STUB_FIXTURE()
        ]);

        $output = $this->getActualOutput();
        $parsed = json_decode($output, true);
        $this->assertNotFalse($parsed);
        $this->assertArrayHasKey('severity', $parsed);
    }

    /**
     * @runInSeparateProcess
     */
    public function testDisableLoggerWithOptionsDoesNotLogToStdOut()
    {
        putenv('GOOGLE_SDK_PHP_LOGGING=true');
        $client = new BigQueryClient([
            'projectId' => self::PROJECT_ID,
            'keyFilePath' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'logger' => false
        ]);

        $output = $this->getActualOutput();
        $this->assertEmpty($output);
    }

    public function testPassingTheWrongLoggerRaisesAnException()
    {
        $this->expectException(ValidationException::class);

        $client = new BigQueryClient([
            'projectId' => self::PROJECT_ID,
            'keyFilePath' => Fixtures::KEYFILE_STUB_FIXTURE(),
            'logger' => new stdClass()
        ]);
    }

    public function testRetryLogging()
    {
        $doneJobResponse = $this->jobResponse;
        $doneJobResponse['status']['state'] = 'DONE';

        $apiMockHandler = new MockHandler([
            new ServerException(
                'Transient error',
                new Request('POST', ''),
                new Response(502)
            ),
            new Response(200, [], json_encode($this->jobResponse)),
            new Response(200, [], json_encode($doneJobResponse))
        ]);

        $authMockHandler = new MockHandler([
            new Response(200, [], json_encode(['access_token' => 'token']))
        ]);

        $retryCallOptionAppeared = false;
        $logger = $this->prophesize(LoggerInterface::class);
        $logger->debug(
            Argument::that(function (string $jsonString) use (&$retryCallOptionAppeared) {
                $jsonParsed = json_decode($jsonString, true);
                if (isset($jsonParsed['jsonPayload']['retryAttempt'])) {
                    $retryCallOptionAppeared = true;
                }
                return true;
            })
        )->shouldBeCalled();

        $credentials = $this->prophesize(FetchAuthTokenInterface::class);
        $credentials->fetchAuthToken(Argument::any())
            ->willReturn(['access_token' => 'foo']);

        $apiHandlerStack = HandlerStack::create($apiMockHandler);
        $apiHttpClient = new Client(['handler' => $apiHandlerStack]);

        $authHandlerStack = HandlerStack::create($authMockHandler);
        $authHttpClient = new Client(['handler' => $authHandlerStack]);

        $client = new BigQueryClient([
            'credentials' => $credentials->reveal(),
            'projectId' => self::PROJECT_ID,
            'logger' => $logger->reveal(),
            'httpHandler' => new Guzzle6HttpHandler($apiHttpClient, $logger->reveal()),
            'authHttpHandler' => new Guzzle6HttpHandler($authHttpClient)
        ]);

        $queryConfig = $client->query(
            'SELECT * FROM `random_project.random_dataset.random_table`'
        );

        $client->startQuery($queryConfig);
        $this->assertTrue($retryCallOptionAppeared);
    }

    public function testRunQueryArrowDiscoveryDocumentSerializesArrowRequestFields()
    {
        $serviceDefinitionPath = __DIR__ . '/../../src/Connection/ServiceDefinition/bigquery-v2.json';
        $builder = new RequestBuilder($serviceDefinitionPath, 'https://bigquery.googleapis.com/');

        $request = $builder->build('jobs', 'query', [
            'projectId' => self::PROJECT_ID,
            'query' => self::QUERY_STRING,
            'useLegacySql' => false,
            'jobCreationMode' => 'JOB_CREATION_OPTIONAL',
            'queryResultsFormat' => 'ARROW',
            'arrowSerializationOptions' => [
                'bufferCompression' => 'LZ4_FRAME',
                'picosTimestampPrecision' => 'TIMESTAMP_PRECISION_NANOS',
            ],
        ]);

        $body = json_decode((string) $request->getBody(), true);
        $this->assertSame('ARROW', $body['queryResultsFormat']);
        $this->assertSame('JOB_CREATION_OPTIONAL', $body['jobCreationMode']);
        $this->assertSame([
            'bufferCompression' => 'LZ4_FRAME',
            'picosTimestampPrecision' => 'TIMESTAMP_PRECISION_NANOS',
        ], $body['arrowSerializationOptions']);
    }

    public function testRunQueryArrowSinglePageInlineWithoutJob()
    {
        $schemaBytes = "ARROW_SCHEMA_BYTES";
        $batchBytes = "ARROW_BATCH_1_BYTES";

        $this->connection->query(Argument::allOf(
            Argument::withEntry('projectId', self::PROJECT_ID),
            Argument::withEntry('queryResultsFormat', 'ARROW'),
            Argument::withEntry('jobCreationMode', 'JOB_CREATION_OPTIONAL'),
            Argument::withEntry('timeoutMs', 10000),
            Argument::withEntry('arrowSerializationOptions', [
                'picosTimestampPrecision' => 'TIMESTAMP_PRECISION_MICROS',
            ])
        ))
            ->willReturn([
                'jobComplete' => true,
                'queryId' => 'myQueryId',
                'pageRowCount' => '3',
                'arrowSchema' => ['serializedSchema' => base64_encode($schemaBytes)],
                'arrowRecordBatch' => ['serializedRecordBatch' => base64_encode($batchBytes)],
            ])
            ->shouldBeCalledTimes(1);

        $transport = $this->prophesize(TransportInterface::class);
        $transport->startServerStreamingCall(Argument::any(), Argument::any())->shouldNotBeCalled();
        $transport->startUnaryCall(Argument::any(), Argument::any())->shouldNotBeCalled();

        $client = $this->getArrowClient($transport->reveal());
        $result = $client->runQueryArrow($client->query(self::QUERY_STRING));

        $this->assertInstanceOf(ArrowQueryResults::class, $result);
        $this->assertSame('myQueryId', $result->queryId());
        $this->assertNull($result->jobReference());
        $this->assertNull($result->job());
        $this->assertSame($schemaBytes, $result->schemaBytes());
        $this->assertSame([$batchBytes], iterator_to_array($result));
    }

    public function testRunQueryArrowCallerJobCreationModeOverride()
    {
        $this->connection->query(Argument::withEntry('jobCreationMode', 'JOB_CREATION_REQUIRED'))
            ->willReturn([
                'jobComplete' => true,
                'queryId' => 'myQueryId',
                'jobReference' => [
                    'projectId' => self::PROJECT_ID,
                    'location' => 'US',
                    'jobId' => self::JOB_ID,
                ],
                'arrowSchema' => ['serializedSchema' => base64_encode('S')],
                'arrowRecordBatch' => [],
            ])
            ->shouldBeCalledTimes(1);

        $transport = $this->prophesize(TransportInterface::class);
        $client = $this->getArrowClient($transport->reveal());
        $result = $client->runQueryArrow($client->query(self::QUERY_STRING), [
            'jobCreationMode' => 'JOB_CREATION_REQUIRED',
        ]);

        $this->assertSame(self::JOB_ID, $result->jobReference()['jobId']);
    }

    public function testRunQueryArrowFailedJobsQueryDoesNotRetryAsJobsInsert()
    {
        $this->connection->query(Argument::any())
            ->willThrow(new GoogleException('Syntax error in SQL'))
            ->shouldBeCalledTimes(1);
        $this->connection->insertJob(Argument::any())->shouldNotBeCalled();

        $transport = $this->prophesize(TransportInterface::class);
        $client = $this->getArrowClient($transport->reveal());

        $this->expectException(GoogleException::class);
        $this->expectExceptionMessage('Syntax error in SQL');
        $client->runQueryArrow($client->query('SELECT * FROM broken'));
    }

    public function testRunQueryArrowIncompleteJobsQueryWaitsWithMaxResultsZero()
    {
        $schemaBytes = "INCOMPLETE_SCHEMA";
        $batchBytes = "INCOMPLETE_BATCH";
        $expectedStreamName = sprintf(
            'projects/%s/locations/%s/jobs/%s/streams/_default',
            self::PROJECT_ID,
            self::LOCATION,
            self::JOB_ID
        );

        $this->connection->query(Argument::withEntry('queryResultsFormat', 'ARROW'))
            ->willReturn([
                'jobComplete' => false,
                'queryId' => 'myQueryId',
                'jobReference' => [
                    'projectId' => self::PROJECT_ID,
                    'location' => self::LOCATION,
                    'jobId' => self::JOB_ID,
                ],
            ])
            ->shouldBeCalledTimes(1);

        $this->connection->getQueryResults(Argument::withEntry('maxResults', 0))
            ->willReturn([
                'jobComplete' => true,
                'jobReference' => [
                    'projectId' => self::PROJECT_ID,
                    'location' => self::LOCATION,
                    'jobId' => self::JOB_ID,
                ],
                'schema' => [
                    'fields' => [['name' => 'id', 'type' => 'INTEGER']],
                ],
            ])
            ->shouldBeCalledTimes(1);

        $transport = $this->prophesize(TransportInterface::class);
        $transport->startServerStreamingCall(
            Argument::that(function (Call $call) use ($expectedStreamName) {
                $req = $call->getMessage();
                return $req instanceof ReadRowsRequest
                    && $req->getReadStream() === $expectedStreamName
                    && (int) $req->getOffset() === 0;
            }),
            Argument::any()
        )
            ->willReturn($this->createFakeArrowServerStream([
                $this->makeArrowReadRowsResponse($batchBytes, 10, $schemaBytes),
            ]))
            ->shouldBeCalledTimes(1);

        $client = $this->getArrowClient($transport->reveal());
        $result = $client->runQueryArrow($client->query(self::QUERY_STRING));

        $this->assertSame($schemaBytes, $result->schemaBytes());
        $this->assertSame([$batchBytes], iterator_to_array($result));
    }

    public function testRunQueryArrowFailedWaitDoesNotCallReadRows()
    {
        $this->connection->query(Argument::any())
            ->willReturn([
                'jobComplete' => false,
                'queryId' => 'myQueryId',
                'jobReference' => [
                    'projectId' => self::PROJECT_ID,
                    'location' => 'US',
                    'jobId' => self::JOB_ID,
                ],
            ])
            ->shouldBeCalledTimes(1);

        $this->connection->getQueryResults(Argument::withEntry('maxResults', 0))
            ->willThrow(new JobException('Job failed', $this->prophesize(Job::class)->reveal()))
            ->shouldBeCalledTimes(1);

        $transport = $this->prophesize(TransportInterface::class);
        $transport->startServerStreamingCall(Argument::any(), Argument::any())->shouldNotBeCalled();

        $client = $this->getArrowClient($transport->reveal());

        $this->expectException(JobException::class);
        $client->runQueryArrow($client->query(self::QUERY_STRING));
    }

    public function testRunQueryArrowJobsInsertAnonymousDestinationOmitsArrowFields()
    {
        $schemaBytes = "INSERT_ANON_SCHEMA";
        $batchBytes = "INSERT_ANON_BATCH";

        $this->connection->query(Argument::any())->shouldNotBeCalled();
        $this->connection->insertJob(Argument::that(function (array $args) {
            return !array_key_exists('queryResultsFormat', $args)
                && !array_key_exists('arrowSerializationOptions', $args)
                && !array_key_exists('queryResultsFormat', $args['configuration']['query'] ?? []);
        }))
            ->willReturn([
                'jobReference' => [
                    'projectId' => self::PROJECT_ID,
                    'location' => self::LOCATION,
                    'jobId' => self::JOB_ID,
                ],
                'status' => ['state' => 'RUNNING'],
            ])
            ->shouldBeCalledTimes(1);

        $this->connection->getQueryResults(Argument::withEntry('maxResults', 0))
            ->willReturn([
                'jobComplete' => true,
                'jobReference' => [
                    'projectId' => self::PROJECT_ID,
                    'location' => self::LOCATION,
                    'jobId' => self::JOB_ID,
                ],
                'schema' => [
                    'fields' => [['name' => 'id', 'type' => 'INTEGER']],
                ],
            ])
            ->shouldBeCalledTimes(1);

        $expectedStreamName = sprintf(
            'projects/%s/locations/%s/jobs/%s/streams/_default',
            self::PROJECT_ID,
            self::LOCATION,
            self::JOB_ID
        );

        $transport = $this->prophesize(TransportInterface::class);
        $transport->startUnaryCall(Argument::any(), Argument::any())->shouldNotBeCalled();
        $transport->startServerStreamingCall(
            Argument::that(function (Call $call) use ($expectedStreamName) {
                $req = $call->getMessage();
                return $req instanceof ReadRowsRequest
                    && $req->getReadStream() === $expectedStreamName
                    && (int) $req->getOffset() === 0
                    && $req->getArrowSerializationOptions() !== null
                    && $req->getArrowSerializationOptions()->getBufferCompression() === CompressionCodec::LZ4_FRAME;
            }),
            Argument::any()
        )
            ->willReturn($this->createFakeArrowServerStream([
                $this->makeArrowReadRowsResponse($batchBytes, 50, $schemaBytes),
            ]))
            ->shouldBeCalledTimes(1);

        $client = $this->getArrowClient($transport->reveal());
        // Setting priority('BATCH') makes isStateless() false, routing to jobs.insert with anonymous destination.
        $query = $client->query(self::QUERY_STRING)->priority('BATCH');
        $result = $client->runQueryArrow($query, [
            'arrowSerializationOptions' => [
                'bufferCompression' => 'LZ4_FRAME',
            ],
        ]);

        $this->assertNull($result->queryId());
        $this->assertSame(self::JOB_ID, $result->jobReference()['jobId']);
        $this->assertSame($schemaBytes, $result->schemaBytes());
        $this->assertSame([$batchBytes], iterator_to_array($result));
    }

    public function testRunQueryArrowJobsInsertExplicitDestinationUsesCreateReadSession()
    {
        $schemaBytes = "DEST_SCHEMA";
        $batchBytes = "DEST_BATCH";
        $sessionStreamName = 'projects/' . self::PROJECT_ID . '/locations/' . self::LOCATION
            . '/sessions/sess123/streams/stream0';

        $this->connection->query(Argument::any())->shouldNotBeCalled();
        $this->connection->insertJob(Argument::any())
            ->willReturn([
                'jobReference' => [
                    'projectId' => self::PROJECT_ID,
                    'location' => self::LOCATION,
                    'jobId' => self::JOB_ID,
                ],
                'status' => ['state' => 'RUNNING'],
            ])
            ->shouldBeCalledTimes(1);

        $this->connection->getQueryResults(Argument::withEntry('maxResults', 0))
            ->willReturn([
                'jobComplete' => true,
                'jobReference' => [
                    'projectId' => self::PROJECT_ID,
                    'location' => self::LOCATION,
                    'jobId' => self::JOB_ID,
                ],
                'schema' => [
                    'fields' => [['name' => 'id', 'type' => 'INTEGER']],
                ],
            ])
            ->shouldBeCalledTimes(1);

        $readSession = (new ReadSession())
            ->setArrowSchema((new ArrowSchema())->setSerializedSchema($schemaBytes))
            ->setStreams([(new ReadStream())->setName($sessionStreamName)]);

        $transport = $this->prophesize(TransportInterface::class);
        $transport->startUnaryCall(
            Argument::that(function (Call $call) {
                $req = $call->getMessage();
                return $req instanceof CreateReadSessionRequest
                    && $req->getMaxStreamCount() === 1
                    && $req->getReadSession()->getDataFormat() === DataFormat::ARROW
                    && $req->getReadSession()->getReadOptions()->getArrowSerializationOptions()
                        ->getPicosTimestampPrecision() === PicosTimestampPrecision::TIMESTAMP_PRECISION_NANOS;
            }),
            Argument::any()
        )
            ->willReturn(Create::promiseFor($readSession))
            ->shouldBeCalledTimes(1);

        $transport->startServerStreamingCall(
            Argument::that(function (Call $call) use ($sessionStreamName) {
                $req = $call->getMessage();
                return $req instanceof ReadRowsRequest
                    && $req->getReadStream() === $sessionStreamName
                    && (int) $req->getOffset() === 0
                    && $req->getArrowSerializationOptions() === null;
            }),
            Argument::any()
        )
            ->willReturn($this->createFakeArrowServerStream([
                $this->makeArrowReadRowsResponse($batchBytes, 12),
            ]))
            ->shouldBeCalledTimes(1);

        $client = $this->getArrowClient($transport->reveal());
        $destTable = $client->dataset(self::DATASET_ID)->table(self::TABLE_ID);
        $query = $client->query(self::QUERY_STRING)->destinationTable($destTable);
        $result = $client->runQueryArrow($query, [
            'arrowSerializationOptions' => [
                'picosTimestampPrecision' => 'TIMESTAMP_PRECISION_NANOS',
            ],
        ]);

        $this->assertSame($schemaBytes, $result->schemaBytes());
        $this->assertSame([$batchBytes], iterator_to_array($result));
    }

    public function testRunQueryArrowInlineBatchWithoutSchemaThrowsGoogleException()
    {
        $this->connection->query(Argument::any())
            ->willReturn([
                'jobComplete' => true,
                'queryId' => 'myQueryId',
                'arrowRecordBatch' => ['serializedRecordBatch' => base64_encode('ORPHAN_INLINE')],
            ])
            ->shouldBeCalledTimes(1);

        $transport = $this->prophesize(TransportInterface::class);
        $client = $this->getArrowClient($transport->reveal());

        $this->expectException(GoogleException::class);
        $this->expectExceptionMessage('before its schema');
        $client->runQueryArrow($client->query(self::QUERY_STRING));
    }

    public function testRunQueryArrowInvalidSerializationOptionRejectedBeforeAnyRequest()
    {
        $this->connection->query(Argument::any())->shouldNotBeCalled();
        $this->connection->insertJob(Argument::any())->shouldNotBeCalled();

        $transport = $this->prophesize(TransportInterface::class);
        $client = $this->getArrowClient($transport->reveal());

        $this->expectException(\InvalidArgumentException::class);
        $client->runQueryArrow($client->query(self::QUERY_STRING), [
            'arrowSerializationOptions' => [
                'bufferCompression' => 'SNAPPY',
            ],
        ]);
    }

    public function testRunQueryArrowMissingGrpcExtensionThrowsBeforeAnyRequest()
    {
        $this->connection->query(Argument::any())->shouldNotBeCalled();
        $this->connection->insertJob(Argument::any())->shouldNotBeCalled();

        $client = new class (
            ['projectId' => self::PROJECT_ID],
            $this->connection->reveal()
        ) extends BigQueryClient {
            public function __construct(array $config, ConnectionInterface $connection)
            {
                parent::__construct($config);
                $this->connection = $connection;
            }

            protected function isGrpcLoaded()
            {
                return false;
            }
        };

        $this->expectException(GoogleException::class);
        $this->expectExceptionMessage('ext-grpc');
        $client->runQueryArrow($client->query(self::QUERY_STRING));
    }

    public function testRunQueryArrowReusesSharedReadClientAcrossStreamingQueries()
    {
        $schemaBytes = 'SHARED_SCHEMA';
        $batch1 = 'Q1_BATCH';
        $batch2 = 'Q2_BATCH';

        $this->connection->query(Argument::any())
            ->willReturn([
                'jobComplete' => true,
                'queryId' => 'myQueryId',
                'jobReference' => [
                    'projectId' => self::PROJECT_ID,
                    'location' => 'US',
                    'jobId' => self::JOB_ID,
                ],
                'pageRowCount' => '0',
                'pageToken' => 'tok',
                'arrowSchema' => ['serializedSchema' => base64_encode($schemaBytes)],
            ])
            ->shouldBeCalledTimes(2);

        $transport = $this->prophesize(TransportInterface::class);
        $transport->startServerStreamingCall(Argument::type(Call::class), Argument::any())
            ->willReturn(
                $this->createFakeArrowServerStream([$this->makeArrowReadRowsResponse($batch1, 5)]),
                $this->createFakeArrowServerStream([$this->makeArrowReadRowsResponse($batch2, 5)])
            )
            ->shouldBeCalledTimes(2);

        $client = $this->getArrowClient($transport->reveal());
        $r1 = $client->runQueryArrow($client->query(self::QUERY_STRING));
        $r2 = $client->runQueryArrow($client->query(self::QUERY_STRING));

        $this->assertSame([$batch1], iterator_to_array($r1));
        $this->assertSame([$batch2], iterator_to_array($r2));
    }

    public function testRunQueryArrowPopulatesClientConfigForSharedReadClient()
    {
        $credentials = $this->prophesize(FetchAuthTokenInterface::class)->reveal();
        $logger = $this->prophesize(LoggerInterface::class)->reveal();

        $client = new BigQueryClient([
            'projectId' => self::PROJECT_ID,
            'credentialsFetcher' => $credentials,
            'universeDomain' => 'example.com',
            'logger' => $logger,
        ]);

        $universeDomainProp = new \ReflectionProperty(BigQueryClient::class, 'universeDomain');
        $loggerProp = new \ReflectionProperty(BigQueryClient::class, 'logger');

        $this->assertSame('example.com', $universeDomainProp->getValue($client));
        $this->assertSame($logger, $loggerProp->getValue($client));
    }

    public function testGetSharedReadClientConstructsAndCachesBigQueryReadClient()
    {
        $this->checkAndSkipGrpcTests();

        $credentials = $this->prophesize(FetchAuthTokenInterface::class)->reveal();
        $logger = $this->prophesize(LoggerInterface::class)->reveal();

        $client = new BigQueryClient([
            'projectId' => self::PROJECT_ID,
            'credentialsFetcher' => $credentials,
            'universeDomain' => 'googleapis.com',
            'logger' => $logger,
        ]);

        $method = new \ReflectionMethod(BigQueryClient::class, 'getSharedReadClient');
        $first = $method->invoke($client);
        $second = $method->invoke($client);

        $this->assertInstanceOf(BigQueryReadClient::class, $first);
        $this->assertSame($first, $second);
    }

    public function testRunQueryArrowCustomTimeoutMs()
    {
        $this->connection->query(Argument::withEntry('timeoutMs', 25000))
            ->willReturn([
                'jobComplete' => true,
                'queryId' => 'myQueryId',
                'arrowSchema' => ['serializedSchema' => base64_encode('S')],
            ])
            ->shouldBeCalledTimes(1);

        $transport = $this->prophesize(TransportInterface::class);
        $client = $this->getArrowClient($transport->reveal());
        $result = $client->runQueryArrow($client->query(self::QUERY_STRING), [
            'timeoutMs' => 25000,
        ]);

        $this->assertSame('S', $result->schemaBytes());
    }

    public function testRunQueryArrowDryRun()
    {
        $this->connection->query(Argument::any())->shouldNotBeCalled();
        $this->connection->insertJob(Argument::any())
            ->willReturn([
                'jobReference' => [
                    'projectId' => self::PROJECT_ID,
                    'location' => 'US',
                ],
                'configuration' => ['dryRun' => true],
                'status' => ['state' => 'DONE'],
            ])
            ->shouldBeCalledTimes(1);
        $this->connection->getQueryResults(Argument::any())->shouldNotBeCalled();

        $transport = $this->prophesize(TransportInterface::class);
        $transport->startServerStreamingCall(Argument::any(), Argument::any())->shouldNotBeCalled();
        $transport->startUnaryCall(Argument::any(), Argument::any())->shouldNotBeCalled();

        $client = $this->getArrowClient($transport->reveal());
        $query = $client->query(self::QUERY_STRING)->dryRun(true);
        $result = $client->runQueryArrow($query);

        $this->assertSame('', $result->schemaBytes());
        $this->assertSame([], iterator_to_array($result));
    }

    public function testRunQueryArrowInvalidBase64SchemaThrowsGoogleException()
    {
        $this->connection->query(Argument::any())
            ->willReturn([
                'jobComplete' => true,
                'queryId' => 'myQueryId',
                'arrowSchema' => ['serializedSchema' => '!!!not-valid-base64!!!'],
            ])
            ->shouldBeCalledTimes(1);

        $transport = $this->prophesize(TransportInterface::class);
        $client = $this->getArrowClient($transport->reveal());

        $this->expectException(GoogleException::class);
        $this->expectExceptionMessage('Invalid base64 encoding in arrowSchema.serializedSchema.');
        $client->runQueryArrow($client->query(self::QUERY_STRING));
    }

    public function testRunQueryArrowInvalidBase64BatchThrowsGoogleException()
    {
        $this->connection->query(Argument::any())
            ->willReturn([
                'jobComplete' => true,
                'queryId' => 'myQueryId',
                'arrowSchema' => ['serializedSchema' => base64_encode('S')],
                'arrowRecordBatch' => ['serializedRecordBatch' => '!!!not-valid-base64!!!'],
            ])
            ->shouldBeCalledTimes(1);

        $transport = $this->prophesize(TransportInterface::class);
        $client = $this->getArrowClient($transport->reveal());

        $this->expectException(GoogleException::class);
        $this->expectExceptionMessage('Invalid base64 encoding in arrowRecordBatch.serializedRecordBatch.');
        $client->runQueryArrow($client->query(self::QUERY_STRING));
    }

    public function testRunQueryArrowIncompleteDdlReturnsEmptyWithoutCallingReadRows()
    {
        $this->connection->query(Argument::withEntry('queryResultsFormat', 'ARROW'))
            ->willReturn([
                'jobComplete' => false,
                'queryId' => 'myQueryId',
                'jobReference' => [
                    'projectId' => self::PROJECT_ID,
                    'location' => 'US',
                    'jobId' => self::JOB_ID,
                ],
            ])
            ->shouldBeCalledTimes(1);

        $this->connection->getQueryResults(Argument::withEntry('maxResults', 0))
            ->willReturn([
                'jobComplete' => true,
                'jobReference' => [
                    'projectId' => self::PROJECT_ID,
                    'location' => 'US',
                    'jobId' => self::JOB_ID,
                ],
            ])
            ->shouldBeCalledTimes(1);

        $transport = $this->prophesize(TransportInterface::class);
        $transport->startServerStreamingCall(Argument::any(), Argument::any())->shouldNotBeCalled();
        $transport->startUnaryCall(Argument::any(), Argument::any())->shouldNotBeCalled();

        $client = $this->getArrowClient($transport->reveal());
        $result = $client->runQueryArrow($client->query('CREATE TABLE my_dataset.t (id INT64)'));

        $this->assertSame('', $result->schemaBytes());
        $this->assertSame([], iterator_to_array($result));
    }

    public function testRunQueryArrowInvalidIntegerEnumRejectedBeforeAnyRequest()
    {
        $this->connection->query(Argument::any())->shouldNotBeCalled();

        $transport = $this->prophesize(TransportInterface::class);
        $client = $this->getArrowClient($transport->reveal());

        $this->expectException(\InvalidArgumentException::class);
        $client->runQueryArrow($client->query(self::QUERY_STRING), [
            'arrowSerializationOptions' => [
                'bufferCompression' => 999,
            ],
        ]);
    }

    public function testRunQueryArrowPreservesSnakeCasePicosTimestampPrecision()
    {
        $this->connection->query(Argument::withEntry('arrowSerializationOptions', [
            'picosTimestampPrecision' => 'TIMESTAMP_PRECISION_PICOS',
        ]))
            ->willReturn([
                'jobComplete' => true,
                'queryId' => 'myQueryId',
                'arrowSchema' => ['serializedSchema' => base64_encode('S')],
            ])
            ->shouldBeCalledTimes(1);

        $transport = $this->prophesize(TransportInterface::class);
        $client = $this->getArrowClient($transport->reveal());
        $result = $client->runQueryArrow($client->query(self::QUERY_STRING), [
            'arrowSerializationOptions' => [
                'picos_timestamp_precision' => 'TIMESTAMP_PRECISION_PICOS',
            ],
        ]);

        $this->assertSame('S', $result->schemaBytes());
    }

    private function getArrowClient(TransportInterface $transport)
    {
        $credentials = $this->getMockBuilder(CredentialsWrapper::class)
            ->disableOriginalConstructor()
            ->getMock();
        $readClient = new BigQueryReadClient([
            'transport' => $transport,
            'credentials' => $credentials,
        ]);

        $connection = $this->connection->reveal();

        return new class (
            ['projectId' => self::PROJECT_ID],
            $connection,
            $readClient
        ) extends BigQueryClient {
            public function __construct(array $config, ConnectionInterface $connection, BigQueryReadClient $readClient)
            {
                parent::__construct($config);
                $this->connection = $connection;
                $this->readClient = $readClient;
            }

            protected function isGrpcLoaded()
            {
                return true;
            }
        };
    }

    private function makeArrowReadRowsResponse(
        string $batchBytes,
        int $rowCount,
        string|null $schemaBytes = null
    ): ReadRowsResponse {
        $response = (new ReadRowsResponse())
            ->setRowCount($rowCount)
            ->setArrowRecordBatch((new ArrowRecordBatch())->setSerializedRecordBatch($batchBytes));

        if ($schemaBytes !== null) {
            $response->setArrowSchema((new ArrowSchema())->setSerializedSchema($schemaBytes));
        }

        return $response;
    }

    private function createFakeArrowServerStream(array $responses): ServerStream
    {
        $call = $this->prophesize(ServerStreamingCallWrapper::class);
        $stream = $this->prophesize(ServerStream::class);
        $stream->getServerStreamingCall()->willReturn($call->reveal());
        $stream->readAll()->will(function () use ($responses) {
            foreach ($responses as $response) {
                yield $response;
            }
        });

        return $stream->reveal();
    }
}
