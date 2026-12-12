<?php
/**
 * Copyright 2026 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *      http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace Google\Cloud\BigQuery\Tests\Unit;

use Google\ApiCore\ApiException;
use Google\ApiCore\Call;
use Google\ApiCore\CredentialsWrapper;
use Google\ApiCore\ServerStream;
use Google\ApiCore\Transport\Grpc\ServerStreamingCallWrapper;
use Google\ApiCore\Transport\TransportInterface;
use Google\Cloud\BigQuery\ArrowQueryResults;
use Google\Cloud\BigQuery\Job;
use Google\Cloud\BigQuery\Storage\V1\ArrowRecordBatch;
use Google\Cloud\BigQuery\Storage\V1\ArrowSchema;
use Google\Cloud\BigQuery\Storage\V1\ArrowSerializationOptions;
use Google\Cloud\BigQuery\Storage\V1\ArrowSerializationOptions\CompressionCodec;
use Google\Cloud\BigQuery\Storage\V1\ArrowSerializationOptions\PicosTimestampPrecision;
use Google\Cloud\BigQuery\Storage\V1\Client\BigQueryReadClient;
use Google\Cloud\BigQuery\Storage\V1\CreateReadSessionRequest;
use Google\Cloud\BigQuery\Storage\V1\DataFormat;
use Google\Cloud\BigQuery\Storage\V1\ReadRowsRequest;
use Google\Cloud\BigQuery\Storage\V1\ReadRowsResponse;
use Google\Cloud\BigQuery\Storage\V1\ReadSession;
use Google\Cloud\BigQuery\Storage\V1\ReadStream;
use Google\Cloud\Core\Exception\GoogleException;
use Google\Rpc\Code;
use GuzzleHttp\Promise\Create;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;

/**
 * @group bigquery
 */
class ArrowQueryResultsTest extends TestCase
{
    use ProphecyTrait;

    private const PROJECT_ID = 'myProjectId';
    private const DATASET_ID = 'myDatasetId';
    private const TABLE_ID = 'myTableId';
    private const JOB_ID = 'myJobId';
    private const QUERY_ID = 'myQueryId';
    private const LOCATION = 'asia-northeast1';

    private $transport;

    public function setUp(): void
    {
        $this->transport = $this->prophesize(TransportInterface::class);
    }

    private function createReadClientFactory(): callable
    {
        $credentials = $this->getMockBuilder(CredentialsWrapper::class)
            ->disableOriginalConstructor()
            ->getMock();
        $readClient = new BigQueryReadClient([
            'transport' => $this->transport->reveal(),
            'credentials' => $credentials,
        ]);

        return function () use ($readClient) {
            return $readClient;
        };
    }

    private function createFakeServerStream(
        array $responses,
        ApiException|null $errorAfter = null,
        &$cancelled = false
    ): ServerStream {
        $call = $this->prophesize(ServerStreamingCallWrapper::class);
        $call->cancel()->will(function () use (&$cancelled) {
            $cancelled = true;
        });

        $stream = $this->prophesize(ServerStream::class);
        $stream->getServerStreamingCall()->willReturn($call->reveal());
        $stream->readAll()->will(function () use ($responses, $errorAfter) {
            foreach ($responses as $response) {
                yield $response;
            }
            if ($errorAfter !== null) {
                throw $errorAfter;
            }
        });

        return $stream->reveal();
    }

    private function makeReadRowsResponse(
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

    public function testMetadataAndSingleInlineBatch()
    {
        $schemaBytes = 'INLINE_SCHEMA';
        $batchBytes = 'INLINE_BATCH';
        $jobRef = [
            'projectId' => self::PROJECT_ID,
            'location' => self::LOCATION,
            'jobId' => self::JOB_ID,
        ];
        $job = $this->prophesize(Job::class)->reveal();

        $this->transport->startServerStreamingCall(Argument::any(), Argument::any())->shouldNotBeCalled();
        $this->transport->startUnaryCall(Argument::any(), Argument::any())->shouldNotBeCalled();

        $results = new ArrowQueryResults(
            $schemaBytes,
            $batchBytes,
            false,
            3,
            self::QUERY_ID,
            $jobRef,
            $job,
            null,
            null,
            $this->createReadClientFactory()
        );

        $this->assertSame(self::QUERY_ID, $results->queryId());
        $this->assertSame($jobRef, $results->jobReference());
        $this->assertSame($job, $results->job());
        $this->assertSame($schemaBytes, $results->schemaBytes());
        $this->assertSame([$batchBytes], iterator_to_array($results->recordBatchBytes()));
    }

    public function testInlineFirstPageThenDefaultJobStreamContinuation()
    {
        $schemaBytes = 'SCHEMA_BYTES';
        $batch1 = 'BATCH_INLINE';
        $batch2 = 'BATCH_STREAM_1';
        $batch3 = 'BATCH_STREAM_2';
        $expectedStreamName = sprintf(
            'projects/%s/locations/%s/jobs/%s/streams/_default',
            self::PROJECT_ID,
            self::LOCATION,
            self::JOB_ID
        );

        $protoOpts = (new ArrowSerializationOptions())
            ->setBufferCompression(CompressionCodec::ZSTD)
            ->setPicosTimestampPrecision(PicosTimestampPrecision::TIMESTAMP_PRECISION_NANOS);

        $this->transport->startUnaryCall(Argument::any(), Argument::any())->shouldNotBeCalled();
        $this->transport->startServerStreamingCall(
            Argument::that(function (Call $call) use ($expectedStreamName) {
                $req = $call->getMessage();
                if (!$req instanceof ReadRowsRequest) {
                    return false;
                }
                $opts = $req->getArrowSerializationOptions();
                return $req->getReadStream() === $expectedStreamName
                    && (int) $req->getOffset() === 25
                    && $opts !== null
                    && $opts->getBufferCompression() === CompressionCodec::ZSTD
                    && $opts->getPicosTimestampPrecision() === PicosTimestampPrecision::TIMESTAMP_PRECISION_NANOS;
            }),
            Argument::any()
        )
            ->willReturn($this->createFakeServerStream([
                $this->makeReadRowsResponse($batch2, 40),
                $this->makeReadRowsResponse($batch3, 35),
            ]))
            ->shouldBeCalledTimes(1);

        $results = new ArrowQueryResults(
            $schemaBytes,
            $batch1,
            true,
            25,
            self::QUERY_ID,
            [
                'projectId' => self::PROJECT_ID,
                'location' => self::LOCATION,
                'jobId' => self::JOB_ID,
            ],
            null,
            null,
            $protoOpts,
            $this->createReadClientFactory()
        );

        $this->assertSame($schemaBytes, $results->schemaBytes());
        $this->assertSame([$batch1, $batch2, $batch3], iterator_to_array($results->recordBatchBytes()));
    }

    public function testNoInlineBatchStreamsFromOffsetZero()
    {
        $schemaBytes = 'CACHED_SCHEMA';
        $batch1 = 'CACHED_BATCH_1';

        $this->transport->startServerStreamingCall(
            Argument::that(function (Call $call) {
                $req = $call->getMessage();
                return $req instanceof ReadRowsRequest && (int) $req->getOffset() === 0;
            }),
            Argument::any()
        )
            ->willReturn($this->createFakeServerStream([
                $this->makeReadRowsResponse($batch1, 100),
            ]))
            ->shouldBeCalledTimes(1);

        $results = new ArrowQueryResults(
            $schemaBytes,
            null,
            true,
            0,
            self::QUERY_ID,
            [
                'projectId' => self::PROJECT_ID,
                'location' => 'US',
                'jobId' => self::JOB_ID,
            ],
            null,
            null,
            null,
            $this->createReadClientFactory()
        );

        $this->assertSame($schemaBytes, $results->schemaBytes());
        $this->assertSame([$batch1], iterator_to_array($results));
    }

    public function testSchemaBytesPrimesStreamWithoutLosingFirstBatch()
    {
        $schemaBytes = 'PRIMED_SCHEMA';
        $batch1 = 'PRIMED_B1';
        $batch2 = 'PRIMED_B2';

        $this->transport->startServerStreamingCall(Argument::type(Call::class), Argument::any())
            ->willReturn($this->createFakeServerStream([
                $this->makeReadRowsResponse($batch1, 10, $schemaBytes),
                $this->makeReadRowsResponse($batch2, 5),
            ]))
            ->shouldBeCalledTimes(1);

        $results = new ArrowQueryResults(
            null,
            null,
            true,
            0,
            self::QUERY_ID,
            [
                'projectId' => self::PROJECT_ID,
                'location' => 'US',
                'jobId' => self::JOB_ID,
            ],
            null,
            null,
            null,
            $this->createReadClientFactory()
        );

        $this->assertSame($schemaBytes, $results->schemaBytes());
        $this->assertSame([$batch1, $batch2], iterator_to_array($results));
    }

    public function testExplicitDestinationTableUsesCreateReadSessionMaxStreamCountOne()
    {
        $schemaBytes = 'DEST_SCHEMA';
        $batch1 = 'DEST_BATCH_1';
        $sessionStreamName = 'projects/' . self::PROJECT_ID . '/locations/' . self::LOCATION
            . '/sessions/sess123/streams/stream0';

        $protoOpts = (new ArrowSerializationOptions())
            ->setBufferCompression(CompressionCodec::ZSTD)
            ->setPicosTimestampPrecision(PicosTimestampPrecision::TIMESTAMP_PRECISION_NANOS);

        $readSession = (new ReadSession())
            ->setArrowSchema((new ArrowSchema())->setSerializedSchema($schemaBytes))
            ->setStreams([(new ReadStream())->setName($sessionStreamName)]);

        $this->transport->startUnaryCall(
            Argument::that(function (Call $call) {
                $req = $call->getMessage();
                if (!$req instanceof CreateReadSessionRequest) {
                    return false;
                }
                $session = $req->getReadSession();
                $arrowOpts = $session->getReadOptions()->getArrowSerializationOptions();
                return $req->getParent() === 'projects/' . self::PROJECT_ID
                    && $req->getMaxStreamCount() === 1
                    && $session->getDataFormat() === DataFormat::ARROW
                    && $session->getTable() === sprintf(
                        'projects/%s/datasets/%s/tables/%s',
                        self::PROJECT_ID,
                        self::DATASET_ID,
                        self::TABLE_ID
                    )
                    && $arrowOpts->getBufferCompression() === CompressionCodec::ZSTD
                    && $arrowOpts->getPicosTimestampPrecision() === PicosTimestampPrecision::TIMESTAMP_PRECISION_NANOS;
            }),
            Argument::any()
        )
            ->willReturn(Create::promiseFor($readSession))
            ->shouldBeCalledTimes(1);

        $this->transport->startServerStreamingCall(
            Argument::that(function (Call $call) use ($sessionStreamName) {
                $req = $call->getMessage();
                return $req instanceof ReadRowsRequest
                    && $req->getReadStream() === $sessionStreamName
                    && (int) $req->getOffset() === 0
                    && $req->getArrowSerializationOptions() === null;
            }),
            Argument::any()
        )
            ->willReturn($this->createFakeServerStream([
                $this->makeReadRowsResponse($batch1, 12),
            ]))
            ->shouldBeCalledTimes(1);

        $results = new ArrowQueryResults(
            null,
            null,
            true,
            0,
            null,
            [
                'projectId' => self::PROJECT_ID,
                'location' => self::LOCATION,
                'jobId' => self::JOB_ID,
            ],
            null,
            [
                'projectId' => self::PROJECT_ID,
                'datasetId' => self::DATASET_ID,
                'tableId' => self::TABLE_ID,
            ],
            $protoOpts,
            $this->createReadClientFactory()
        );

        $this->assertSame($schemaBytes, $results->schemaBytes());
        $this->assertSame([$batch1], iterator_to_array($results));
    }

    public function testStreamResumesOnUnavailableAndRstStreamAtNextUnreadOffset()
    {
        $schemaBytes = 'RESUME_SCHEMA';
        $batch1 = 'RESUME_INLINE';
        $batch2 = 'RESUME_S1';
        $batch3 = 'RESUME_S2';

        $callCount = 0;
        $offsetsSeen = [];
        $self = $this;
        $this->transport->startServerStreamingCall(Argument::type(Call::class), Argument::any())
            ->will(function ($args) use ($self, &$callCount, &$offsetsSeen, $batch2, $batch3) {
                /** @var ReadRowsRequest $req */
                $req = $args[0]->getMessage();
                $offsetsSeen[] = (int) $req->getOffset();
                $callCount++;

                if ($callCount === 1) {
                    return $self->createFakeServerStream(
                        [$self->makeReadRowsResponse($batch2, 15)],
                        new ApiException('temporarily unavailable', Code::UNAVAILABLE, 'UNAVAILABLE')
                    );
                }
                if ($callCount === 2) {
                    return $self->createFakeServerStream(
                        [],
                        new ApiException('Received RST_STREAM with error code 2', Code::INTERNAL, 'INTERNAL')
                    );
                }

                return $self->createFakeServerStream([$self->makeReadRowsResponse($batch3, 20)]);
            });

        $results = $this->createNoSleepResults(
            $schemaBytes,
            $batch1,
            true,
            10,
            self::QUERY_ID,
            [
                'projectId' => self::PROJECT_ID,
                'location' => 'US',
                'jobId' => self::JOB_ID,
            ],
            null,
            null,
            null,
            $this->createReadClientFactory()
        );

        $this->assertSame([$batch1, $batch2, $batch3], iterator_to_array($results));
        $this->assertSame([10, 25, 25], $offsetsSeen);
        $this->assertCount(2, $results->sleepDelays);
    }

    public function testStreamExhaustsRetriesAndRethrowsApiException()
    {
        $self = $this;
        $attempts = 0;
        $this->transport->startServerStreamingCall(Argument::type(Call::class), Argument::any())
            ->will(function () use ($self, &$attempts) {
                $attempts++;
                return $self->createFakeServerStream(
                    [],
                    new ApiException('still unavailable', Code::UNAVAILABLE, 'UNAVAILABLE')
                );
            });

        $results = $this->createNoSleepResults(
            'SCHEMA',
            null,
            true,
            0,
            self::QUERY_ID,
            [
                'projectId' => self::PROJECT_ID,
                'location' => 'US',
                'jobId' => self::JOB_ID,
            ],
            null,
            null,
            null,
            $this->createReadClientFactory()
        );

        try {
            iterator_to_array($results);
            $this->fail('Expected ApiException after exhausting retries');
        } catch (ApiException $e) {
            $this->assertSame(Code::UNAVAILABLE, $e->getCode());
            // 1 initial attempt + 3 retries = 4 total calls.
            $this->assertSame(4, $attempts);
            $this->assertCount(3, $results->sleepDelays);
        }
    }

    public function testNonRetryableStreamErrorRaisesAfterEarlierBatches()
    {
        $batch1 = 'ERR_B1';

        $this->transport->startServerStreamingCall(Argument::type(Call::class), Argument::any())
            ->willReturn($this->createFakeServerStream(
                [$this->makeReadRowsResponse($batch1, 5)],
                new ApiException('permission denied', Code::PERMISSION_DENIED, 'PERMISSION_DENIED')
            ))
            ->shouldBeCalledTimes(1);

        $results = new ArrowQueryResults(
            'ERR_SCHEMA',
            null,
            true,
            0,
            self::QUERY_ID,
            [
                'projectId' => self::PROJECT_ID,
                'location' => 'US',
                'jobId' => self::JOB_ID,
            ],
            null,
            null,
            null,
            $this->createReadClientFactory()
        );

        $seen = [];
        try {
            foreach ($results as $batch) {
                $seen[] = $batch;
            }
            $this->fail('Expected ApiException was not thrown');
        } catch (ApiException $e) {
            $this->assertSame(Code::PERMISSION_DENIED, $e->getCode());
            $this->assertSame([$batch1], $seen);
        }
    }

    public function testEarlyExitCancelsOnlyActiveReadRowsCall()
    {
        $cancelled = false;
        $this->transport->startServerStreamingCall(Argument::type(Call::class), Argument::any())
            ->willReturn($this->createFakeServerStream([
                $this->makeReadRowsResponse('B1', 10),
                $this->makeReadRowsResponse('B2', 10),
                $this->makeReadRowsResponse('B3', 10),
            ], null, $cancelled))
            ->shouldBeCalledTimes(1);

        $results = new ArrowQueryResults(
            'CANCEL_SCHEMA',
            null,
            true,
            0,
            self::QUERY_ID,
            [
                'projectId' => self::PROJECT_ID,
                'location' => 'US',
                'jobId' => self::JOB_ID,
            ],
            null,
            null,
            null,
            $this->createReadClientFactory()
        );

        $seen = [];
        foreach ($results->recordBatchBytes() as $batch) {
            $seen[] = $batch;
            break;
        }

        $this->assertSame(['B1'], $seen);
        $this->assertTrue($cancelled, 'Active ReadRows ServerStreamingCall must be cancelled on early break.');
    }

    public function testEarlyExitOnFirstBatchAfterPrimingSchemaBytesCancelsReadRowsCall()
    {
        $cancelled = false;
        $this->transport->startServerStreamingCall(Argument::type(Call::class), Argument::any())
            ->willReturn($this->createFakeServerStream([
                $this->makeReadRowsResponse('B1', 10, 'PRIMED_CANCEL_SCHEMA'),
                $this->makeReadRowsResponse('B2', 10),
            ], null, $cancelled))
            ->shouldBeCalledTimes(1);

        $results = new ArrowQueryResults(
            null,
            null,
            true,
            0,
            self::QUERY_ID,
            [
                'projectId' => self::PROJECT_ID,
                'location' => 'US',
                'jobId' => self::JOB_ID,
            ],
            null,
            null,
            null,
            $this->createReadClientFactory()
        );

        // Prime the stream via schemaBytes() first, then break immediately on the buffered first batch.
        $this->assertSame('PRIMED_CANCEL_SCHEMA', $results->schemaBytes());
        $seen = [];
        foreach ($results->recordBatchBytes() as $batch) {
            $seen[] = $batch;
            break;
        }

        $this->assertSame(['B1'], $seen);
        $this->assertTrue($cancelled, 'Primed ReadRows ServerStreamingCall must be cancelled on early break.');
    }

    public function testEmptyResultWithInlineSchema()
    {
        $schemaBytes = 'EMPTY_SCHEMA';

        $this->transport->startServerStreamingCall(Argument::any(), Argument::any())->shouldNotBeCalled();

        $results = new ArrowQueryResults(
            $schemaBytes,
            null,
            false,
            0,
            self::QUERY_ID,
            null,
            null,
            null,
            null,
            $this->createReadClientFactory()
        );

        $this->assertSame($schemaBytes, $results->schemaBytes());
        $this->assertSame([], iterator_to_array($results));
    }

    public function testEmptyDefaultStreamFetchesSchemaFromDestinationTableViaCreateReadSession()
    {
        $schemaBytes = 'EMPTY_STREAM_SCHEMA';

        $job = $this->prophesize(Job::class);
        $job->info()->willReturn([]);
        $job->reload()->willReturn([
            'configuration' => [
                'query' => [
                    'destinationTable' => [
                        'projectId' => self::PROJECT_ID,
                        'datasetId' => '_anon_dataset',
                        'tableId' => '_anon_table',
                    ],
                ],
            ],
        ])->shouldBeCalledTimes(1);

        $this->transport->startServerStreamingCall(Argument::type(Call::class), Argument::any())
            ->willReturn($this->createFakeServerStream([]))
            ->shouldBeCalledTimes(1);

        $readSession = (new ReadSession())
            ->setArrowSchema((new ArrowSchema())->setSerializedSchema($schemaBytes))
            ->setStreams([]);

        $this->transport->startUnaryCall(
            Argument::that(function (Call $call) {
                $req = $call->getMessage();
                return $req instanceof CreateReadSessionRequest
                    && $req->getMaxStreamCount() === 1
                    && $req->getReadSession()->getDataFormat() === DataFormat::ARROW
                    && $req->getReadSession()->getTable() === sprintf(
                        'projects/%s/datasets/_anon_dataset/tables/_anon_table',
                        self::PROJECT_ID
                    );
            }),
            Argument::any()
        )
            ->willReturn(Create::promiseFor($readSession))
            ->shouldBeCalledTimes(1);

        $results = new ArrowQueryResults(
            null,
            null,
            true,
            0,
            self::QUERY_ID,
            [
                'projectId' => self::PROJECT_ID,
                'location' => 'US',
                'jobId' => self::JOB_ID,
            ],
            $job->reveal(),
            null,
            null,
            $this->createReadClientFactory()
        );

        $this->assertSame($schemaBytes, $results->schemaBytes());
        $this->assertSame([], iterator_to_array($results));
    }

    public function testEmptyDdlOrDryRunReturnsEmptySchema()
    {
        $results = new ArrowQueryResults(
            null,
            null,
            false,
            0,
            self::QUERY_ID,
            null,
            null,
            null,
            null,
            $this->createReadClientFactory()
        );

        $this->assertSame('', $results->schemaBytes());
        $this->assertSame([], iterator_to_array($results));
    }

    public function testRecordBatchBeforeSchemaThrowsGoogleException()
    {
        $this->transport->startServerStreamingCall(Argument::type(Call::class), Argument::any())
            ->willReturn($this->createFakeServerStream([
                $this->makeReadRowsResponse('ORPHAN_BATCH', 1),
            ]));

        $results = new ArrowQueryResults(
            null,
            null,
            true,
            0,
            self::QUERY_ID,
            [
                'projectId' => self::PROJECT_ID,
                'location' => 'US',
                'jobId' => self::JOB_ID,
            ],
            null,
            null,
            null,
            $this->createReadClientFactory()
        );

        $this->expectException(GoogleException::class);
        $this->expectExceptionMessage('before its schema');
        iterator_to_array($results);
    }

    public function testBreakOnInlineBatchExhaustsResultForSubsequentIterations()
    {
        $this->transport->startServerStreamingCall(Argument::any(), Argument::any())->shouldNotBeCalled();

        $results = new ArrowQueryResults(
            'SCHEMA',
            'INLINE_BATCH',
            true,
            5,
            self::QUERY_ID,
            [
                'projectId' => self::PROJECT_ID,
                'location' => 'US',
                'jobId' => self::JOB_ID,
            ],
            null,
            null,
            null,
            $this->createReadClientFactory()
        );

        $firstPass = [];
        foreach ($results->recordBatchBytes() as $batch) {
            $firstPass[] = $batch;
            break;
        }

        $this->assertSame(['INLINE_BATCH'], $firstPass);
        // Second iteration must yield nothing and must not start streaming page 2+.
        $this->assertSame([], iterator_to_array($results->recordBatchBytes()));
    }

    public function testFailedPrimingDoesNotPoisonSubsequentSchemaBytesCall()
    {
        $self = $this;
        $calls = 0;
        $this->transport->startServerStreamingCall(Argument::type(Call::class), Argument::any())
            ->will(function () use ($self, &$calls) {
                $calls++;
                if ($calls === 1) {
                    return $self->createFakeServerStream(
                        [],
                        new ApiException('denied', Code::PERMISSION_DENIED, 'PERMISSION_DENIED')
                    );
                }
                return $self->createFakeServerStream([
                    $self->makeReadRowsResponse('B1', 1, 'RECOVERED_SCHEMA'),
                ]);
            })
            ->shouldBeCalledTimes(2);

        $results = new ArrowQueryResults(
            null,
            null,
            true,
            0,
            self::QUERY_ID,
            [
                'projectId' => self::PROJECT_ID,
                'location' => 'US',
                'jobId' => self::JOB_ID,
            ],
            null,
            null,
            null,
            $this->createReadClientFactory()
        );

        try {
            $results->schemaBytes();
            $this->fail('Expected ApiException on first priming attempt');
        } catch (ApiException $e) {
            $this->assertSame(Code::PERMISSION_DENIED, $e->getCode());
        }

        $this->assertSame('RECOVERED_SCHEMA', $results->schemaBytes());
        $this->assertSame(['B1'], iterator_to_array($results->recordBatchBytes()));
    }

    public function testFailedCreateReadSessionDoesNotPoisonSubsequentRetry()
    {
        $sessionStreamName = 'projects/' . self::PROJECT_ID . '/locations/US/sessions/s1/streams/st0';
        $readSession = (new ReadSession())
            ->setArrowSchema((new ArrowSchema())->setSerializedSchema('RETRY_SCHEMA'))
            ->setStreams([(new ReadStream())->setName($sessionStreamName)]);

        $calls = 0;
        $this->transport->startUnaryCall(Argument::type(Call::class), Argument::any())
            ->will(function () use (&$calls, $readSession) {
                $calls++;
                if ($calls === 1) {
                    return Create::rejectionFor(
                        new ApiException('denied', Code::PERMISSION_DENIED, 'PERMISSION_DENIED')
                    );
                }
                return Create::promiseFor($readSession);
            })
            ->shouldBeCalledTimes(2);

        $this->transport->startServerStreamingCall(Argument::type(Call::class), Argument::any())
            ->willReturn($this->createFakeServerStream([
                $this->makeReadRowsResponse('B1', 1),
            ]))
            ->shouldBeCalledTimes(1);

        $results = new ArrowQueryResults(
            null,
            null,
            true,
            0,
            null,
            [
                'projectId' => self::PROJECT_ID,
                'location' => 'US',
                'jobId' => self::JOB_ID,
            ],
            null,
            [
                'projectId' => self::PROJECT_ID,
                'datasetId' => self::DATASET_ID,
                'tableId' => self::TABLE_ID,
            ],
            null,
            $this->createReadClientFactory()
        );

        try {
            $results->schemaBytes();
            $this->fail('Expected ApiException on first CreateReadSession call');
        } catch (ApiException $e) {
            $this->assertSame(Code::PERMISSION_DENIED, $e->getCode());
        }

        $this->assertSame('RETRY_SCHEMA', $results->schemaBytes());
        $this->assertSame(['B1'], iterator_to_array($results->recordBatchBytes()));
    }

    public function testEmptyDefaultStreamSkipsCreateReadSessionForDmlStatement()
    {
        $job = $this->prophesize(Job::class);
        $job->info()->willReturn([
            'statistics' => [
                'query' => [
                    'statementType' => 'INSERT',
                ],
            ],
            'configuration' => [
                'query' => [
                    'destinationTable' => [
                        'projectId' => self::PROJECT_ID,
                        'datasetId' => self::DATASET_ID,
                        'tableId' => self::TABLE_ID,
                    ],
                ],
            ],
        ])->shouldBeCalledTimes(1);

        $this->transport->startServerStreamingCall(Argument::type(Call::class), Argument::any())
            ->willReturn($this->createFakeServerStream([]))
            ->shouldBeCalledTimes(1);
        $this->transport->startUnaryCall(Argument::any(), Argument::any())->shouldNotBeCalled();

        $results = new ArrowQueryResults(
            null,
            null,
            true,
            0,
            self::QUERY_ID,
            [
                'projectId' => self::PROJECT_ID,
                'location' => 'US',
                'jobId' => self::JOB_ID,
            ],
            $job->reveal(),
            null,
            null,
            $this->createReadClientFactory()
        );

        $this->assertSame('', $results->schemaBytes());
        $this->assertSame([], iterator_to_array($results));
    }

    public function testEmptyDefaultStreamReloadsJobWhenStatementTypeIsMissing()
    {
        $job = $this->prophesize(Job::class);
        $job->info()->willReturn([
            'configuration' => [
                'query' => [
                    'destinationTable' => [
                        'projectId' => self::PROJECT_ID,
                        'datasetId' => self::DATASET_ID,
                        'tableId' => self::TABLE_ID,
                    ],
                ],
            ],
        ])->shouldBeCalledTimes(1);
        $job->reload()->willReturn([
            'statistics' => [
                'query' => [
                    'statementType' => 'INSERT',
                ],
            ],
            'configuration' => [
                'query' => [
                    'destinationTable' => [
                        'projectId' => self::PROJECT_ID,
                        'datasetId' => self::DATASET_ID,
                        'tableId' => self::TABLE_ID,
                    ],
                ],
            ],
        ])->shouldBeCalledTimes(1);

        $this->transport->startServerStreamingCall(Argument::type(Call::class), Argument::any())
            ->willReturn($this->createFakeServerStream([]))
            ->shouldBeCalledTimes(1);
        $this->transport->startUnaryCall(Argument::any(), Argument::any())->shouldNotBeCalled();

        $results = new ArrowQueryResults(
            null,
            null,
            true,
            0,
            self::QUERY_ID,
            [
                'projectId' => self::PROJECT_ID,
                'location' => 'US',
                'jobId' => self::JOB_ID,
            ],
            $job->reveal(),
            null,
            null,
            $this->createReadClientFactory()
        );

        $this->assertSame('', $results->schemaBytes());
        $this->assertSame([], iterator_to_array($results));
    }

    public function testExplicitDestinationWithEmptyReadSessionStreamsReturnsSchemaAndZeroBatches()
    {
        $schemaBytes = 'EMPTY_DEST_SCHEMA';
        $readSession = (new ReadSession())
            ->setArrowSchema((new ArrowSchema())->setSerializedSchema($schemaBytes))
            ->setStreams([]);

        $this->transport->startUnaryCall(Argument::type(Call::class), Argument::any())
            ->willReturn(Create::promiseFor($readSession))
            ->shouldBeCalledTimes(1);
        $this->transport->startServerStreamingCall(Argument::any(), Argument::any())->shouldNotBeCalled();

        $results = new ArrowQueryResults(
            null,
            null,
            true,
            0,
            null,
            [
                'projectId' => self::PROJECT_ID,
                'location' => self::LOCATION,
                'jobId' => self::JOB_ID,
            ],
            null,
            [
                'projectId' => self::PROJECT_ID,
                'datasetId' => self::DATASET_ID,
                'tableId' => self::TABLE_ID,
            ],
            null,
            $this->createReadClientFactory()
        );

        $this->assertSame($schemaBytes, $results->schemaBytes());
        $this->assertSame([], iterator_to_array($results->recordBatchBytes()));
    }

    public function testSchemaBytesCalledAfterRecordBatchBytesDoesNotReopenStream()
    {
        $schemaBytes = 'AFTER_ITER_SCHEMA';
        $batch1 = 'AFTER_ITER_B1';

        $this->transport->startServerStreamingCall(Argument::type(Call::class), Argument::any())
            ->willReturn($this->createFakeServerStream([
                $this->makeReadRowsResponse($batch1, 5, $schemaBytes),
            ]))
            ->shouldBeCalledTimes(1);

        $results = new ArrowQueryResults(
            null,
            null,
            true,
            0,
            self::QUERY_ID,
            [
                'projectId' => self::PROJECT_ID,
                'location' => 'US',
                'jobId' => self::JOB_ID,
            ],
            null,
            null,
            null,
            $this->createReadClientFactory()
        );

        $this->assertSame([$batch1], iterator_to_array($results->recordBatchBytes()));
        $this->assertSame($schemaBytes, $results->schemaBytes());
    }

    private function createNoSleepResults(
        string|null $arrowSchema,
        string|null $inlineBatch,
        bool $hasRemainingRows,
        int $startingOffset,
        string|null $queryId,
        array|null $jobReference,
        Job|null $job,
        array|null $destinationTable,
        $arrowSerializationOptions,
        \Closure $readClientFactory
    ): ArrowQueryResults {
        return new class (
            $arrowSchema,
            $inlineBatch,
            $hasRemainingRows,
            $startingOffset,
            $queryId,
            $jobReference,
            $job,
            $destinationTable,
            $arrowSerializationOptions,
            $readClientFactory
        ) extends ArrowQueryResults {
            /** @var int[] */
            public array $sleepDelays = [];

            protected function usleep(int $microSeconds): void
            {
                $this->sleepDelays[] = $microSeconds;
            }
        };
    }
}
