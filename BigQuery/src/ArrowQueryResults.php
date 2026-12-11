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

namespace Google\Cloud\BigQuery;

use Google\ApiCore\ApiException;
use Google\ApiCore\ServerStream;
use Google\Cloud\BigQuery\Storage\V1\ArrowSerializationOptions;
use Google\Cloud\BigQuery\Storage\V1\Client\BigQueryReadClient;
use Google\Cloud\BigQuery\Storage\V1\CreateReadSessionRequest;
use Google\Cloud\BigQuery\Storage\V1\DataFormat;
use Google\Cloud\BigQuery\Storage\V1\ReadRowsRequest;
use Google\Cloud\BigQuery\Storage\V1\ReadRowsResponse;
use Google\Cloud\BigQuery\Storage\V1\ReadSession;
use Google\Cloud\BigQuery\Storage\V1\ReadSession\TableReadOptions;
use Google\Cloud\Core\Exception\GoogleException;
use Google\Cloud\Core\ExponentialBackoff;
use Google\Rpc\Code;

/**
 * ArrowQueryResults represents the result of a BigQuery SQL query returned in
 * Apache Arrow IPC format.
 *
 * This class should not be instantiated directly, but as a result of calling
 * {@see BigQueryClient::runQueryArrow()}.
 *
 * Iterating over this object (or calling {@see ArrowQueryResults::recordBatchBytes()})
 * yields unmodified serialized Arrow IPC RecordBatch byte strings. Call
 * {@see ArrowQueryResults::schemaBytes()} to retrieve the serialized Arrow IPC
 * Schema byte string.
 */
class ArrowQueryResults implements \IteratorAggregate
{
    private const MAX_STREAM_RETRIES = 3;

    private string|null $arrowSchema;
    private string|null $inlineBatch;
    private bool $hasRemainingRows;
    private int $startingOffset;
    private string|null $queryId;
    private array|null $jobReference;
    private Job|null $job;
    private array|null $destinationTable;

    /**
     * @var ArrowSerializationOptions|null
     */
    private $arrowSerializationOptions;

    /**
     * @var callable|null Returns the shared BigQueryReadClient instance.
     */
    private $readClientFactory;

    private bool $inlineBatchConsumed = false;
    private bool $streamExhausted = false;
    private string|null $sessionStreamName = null;
    private bool $sessionInitialized = false;

    /**
     * @var string[] Record batches buffered while priming the stream for schemaBytes().
     */
    private array $bufferedBatches = [];

    /**
     * @var \Generator|null Active stream generator when primed before recordBatchBytes().
     */
    private \Generator|null $primedGenerator = null;

    /**
     * @internal
     * @param string|null $arrowSchema Serialized Arrow IPC schema bytes, if already received.
     * @param string|null $inlineBatch Serialized Arrow IPC record batch bytes from `jobs.query`.
     * @param bool $hasRemainingRows Whether additional rows must be streamed via BigQuery Storage.
     * @param int $startingOffset Row offset to resume from on the default job stream.
     * @param string|null $queryId Query ID returned by `jobs.query`, if applicable.
     * @param array|null $jobReference Job reference array, if a job was created.
     * @param Job|null $job The associated Job instance, if a job was created.
     * @param array|null $destinationTable Explicit destination table identity, if set on the query.
     * @param ArrowSerializationOptions|null $arrowSerializationOptions Protobuf serialization options.
     * @param callable|null $readClientFactory Factory returning the shared BigQueryReadClient.
     */
    public function __construct(
        string|null $arrowSchema,
        string|null $inlineBatch,
        bool $hasRemainingRows,
        int $startingOffset,
        string|null $queryId,
        array|null $jobReference,
        Job|null $job,
        array|null $destinationTable,
        $arrowSerializationOptions,
        callable|null $readClientFactory
    ) {
        $this->arrowSchema = $arrowSchema;
        $this->inlineBatch = ($inlineBatch !== null && $inlineBatch !== '') ? $inlineBatch : null;
        $this->hasRemainingRows = $hasRemainingRows;
        $this->startingOffset = $startingOffset;
        $this->queryId = $queryId;
        $this->jobReference = $jobReference;
        $this->job = $job;
        $this->destinationTable = $destinationTable;
        $this->arrowSerializationOptions = $arrowSerializationOptions;
        $this->readClientFactory = $readClientFactory;
    }

    /**
     * Returns the unmodified serialized Arrow IPC schema bytes.
     *
     * Returns an empty string for statements without a result schema (such as
     * DDL, DML, or dry-run queries).
     *
     * @return string
     * @throws ApiException If a BigQuery Storage RPC fails.
     * @throws GoogleException If a record batch arrives before its schema or job metadata is incomplete.
     */
    public function schemaBytes(): string
    {
        if ($this->arrowSchema !== null) {
            return $this->arrowSchema;
        }

        if (!$this->hasRemainingRows || $this->streamExhausted) {
            $this->arrowSchema = '';
            return $this->arrowSchema;
        }

        if ($this->destinationTable !== null) {
            $this->initializeReadSession();
            return $this->arrowSchema ?? '';
        }

        // For _default job streams, the Arrow schema arrives on the first ReadRowsResponse.
        // Prime the stream once so callers can read schemaBytes() before iterating recordBatchBytes().
        if ($this->primedGenerator === null) {
            $generator = $this->streamFromStorage();
            if ($generator->valid()) {
                $this->primedGenerator = $generator;
                $this->bufferedBatches[] = $generator->current();
            } else {
                $this->streamExhausted = true;
            }
        }

        return $this->arrowSchema ?? '';
    }

    /**
     * Lazily yields unmodified serialized Arrow IPC RecordBatch byte strings.
     *
     * Results can only be iterated once; subsequent iterations yield no batches.
     * Ending iteration early (for example via `break`) cancels only this query's
     * active BigQuery Storage `ReadRows` call while leaving the shared client open.
     *
     * @return \Generator<int, string>
     * @throws ApiException If a non-retryable BigQuery Storage error occurs.
     * @throws GoogleException If a record batch arrives before its schema.
     */
    public function recordBatchBytes(): \Generator
    {
        $generator = null;
        try {
            if (!$this->inlineBatchConsumed && $this->inlineBatch !== null) {
                $this->inlineBatchConsumed = true;
                $batch = $this->inlineBatch;
                $this->inlineBatch = null;
                yield $batch;
            }

            if (!empty($this->bufferedBatches) || $this->primedGenerator !== null) {
                $generator = $this->primedGenerator;
                $this->primedGenerator = null;
                while (!empty($this->bufferedBatches)) {
                    yield array_shift($this->bufferedBatches);
                }
                if ($generator !== null) {
                    $generator->next();
                    while ($generator->valid()) {
                        yield $generator->current();
                        $generator->next();
                    }
                }
                return;
            }

            if (!$this->hasRemainingRows || $this->streamExhausted) {
                return;
            }

            foreach ($this->streamFromStorage() as $batch) {
                yield $batch;
            }
        } finally {
            $this->streamExhausted = true;
            $this->inlineBatchConsumed = true;
            $this->inlineBatch = null;
            $this->bufferedBatches = [];
            $this->primedGenerator = null;
            // Closing the inner generator triggers its finally block to cancel ReadRows on early exit.
            unset($generator);
        }
    }

    /**
     * @return \Traversable<int, string>
     */
    public function getIterator(): \Traversable
    {
        return $this->recordBatchBytes();
    }

    /**
     * Returns the query ID populated when `jobs.query` ran, or null otherwise.
     *
     * @return string|null
     */
    public function queryId(): string|null
    {
        return $this->queryId;
    }

    /**
     * Returns the job reference array whenever BigQuery created a job, or null otherwise.
     *
     * @return array|null
     */
    public function jobReference(): array|null
    {
        return $this->jobReference;
    }

    /**
     * Returns the associated Job instance whenever a job exists, or null otherwise.
     *
     * @return Job|null
     */
    public function job(): Job|null
    {
        return $this->job;
    }

    /**
     * Streams serialized Arrow RecordBatch bytes from BigQuery Storage.
     *
     * @return \Generator<int, string>
     */
    private function streamFromStorage(): \Generator
    {
        if ($this->destinationTable !== null) {
            $this->initializeReadSession();
            if ($this->sessionStreamName === null) {
                return;
            }
            yield from $this->readRowsWithResume($this->sessionStreamName, 0, false);
            return;
        }

        $streamName = $this->buildDefaultJobStreamName();
        $yieldedAny = false;
        foreach ($this->readRowsWithResume($streamName, $this->startingOffset, true) as $batch) {
            $yieldedAny = true;
            yield $batch;
        }

        // On a 0-row _default stream, ReadRows closes with 0 messages and no arrowSchema.
        // Fetch the server-generated ArrowSchema via CreateReadSession on the job's destination table.
        if (!$yieldedAny && $this->arrowSchema === null) {
            $this->resolveEmptyDefaultStreamSchema();
        }
    }

    /**
     * Opens a ReadSession (`maxStreamCount = 1`) on an explicit destination table.
     */
    private function initializeReadSession(): void
    {
        if ($this->sessionInitialized) {
            return;
        }

        $session = $this->createReadSessionForTable($this->destinationTable);
        $this->sessionInitialized = true;
        $arrowSchema = $session->getArrowSchema();
        if ($arrowSchema !== null) {
            $this->arrowSchema = $arrowSchema->getSerializedSchema();
        } elseif ($this->arrowSchema === null) {
            $this->arrowSchema = '';
        }

        $streams = $session->getStreams();
        if (count($streams) > 0) {
            $this->sessionStreamName = $streams[0]->getName();
        }
    }

    /**
     * Fetches the Arrow schema for a 0-row `_default` stream using `CreateReadSession`
     * on the job's destination table (avoiding client-side TableSchema conversion).
     */
    private function resolveEmptyDefaultStreamSchema(): void
    {
        $destTable = $this->resolveJobDestinationTable();
        if ($destTable === null) {
            $this->arrowSchema = '';
            return;
        }

        $session = $this->createReadSessionForTable($destTable);
        $arrowSchema = $session->getArrowSchema();
        $this->arrowSchema = $arrowSchema !== null
            ? $arrowSchema->getSerializedSchema()
            : '';
    }

    /**
     * @param array $tableRef Table reference array with projectId, datasetId, tableId.
     * @return ReadSession
     */
    private function createReadSessionForTable(array $tableRef): ReadSession
    {
        $projectId = $tableRef['projectId'] ?? ($this->jobReference['projectId'] ?? '');
        $datasetId = $tableRef['datasetId'] ?? '';
        $tableId = $tableRef['tableId'] ?? '';

        $tableName = sprintf(
            'projects/%s/datasets/%s/tables/%s',
            $projectId,
            $datasetId,
            $tableId
        );

        $readOptions = new TableReadOptions();
        if ($this->arrowSerializationOptions !== null) {
            $readOptions->setArrowSerializationOptions($this->arrowSerializationOptions);
        }

        $readSession = (new ReadSession())
            ->setTable($tableName)
            ->setDataFormat(DataFormat::ARROW)
            ->setReadOptions($readOptions);

        $parent = sprintf('projects/%s', $this->jobReference['projectId'] ?? $projectId);
        $request = (new CreateReadSessionRequest())
            ->setParent($parent)
            ->setReadSession($readSession)
            ->setMaxStreamCount(1);

        /** @var BigQueryReadClient $readClient */
        $readClient = ($this->readClientFactory)();
        return $readClient->createReadSession($request);
    }

    /**
     * Streams `ReadRows` responses with offset-based resume on retryable errors
     * and cancels the active call if iteration ends early.
     *
     * @param string $streamName Full BigQuery Storage stream resource name.
     * @param int $offset Initial row offset.
     * @param bool $sendSerializationOptions True for `_default` job streams; false for session streams.
     * @return \Generator<int, string>
     */
    private function readRowsWithResume(
        string $streamName,
        int $offset,
        bool $sendSerializationOptions
    ): \Generator {
        /** @var BigQueryReadClient $readClient */
        $readClient = ($this->readClientFactory)();
        $consecutiveRetries = 0;

        while (true) {
            $request = (new ReadRowsRequest())
                ->setReadStream($streamName)
                ->setOffset($offset);

            if ($sendSerializationOptions && $this->arrowSerializationOptions !== null) {
                $request->setArrowSerializationOptions($this->arrowSerializationOptions);
            }

            /** @var ServerStream $stream */
            $stream = $readClient->readRows($request);
            $streamFinished = false;

            try {
                /** @var ReadRowsResponse $response */
                foreach ($stream->readAll() as $response) {
                    $schema = $response->getArrowSchema();
                    if ($schema !== null && $schema->getSerializedSchema() !== '') {
                        $this->arrowSchema = $schema->getSerializedSchema();
                    }

                    $batch = $response->getArrowRecordBatch();
                    $serializedBatch = $batch !== null ? $batch->getSerializedRecordBatch() : '';
                    if ($serializedBatch === '') {
                        continue;
                    }

                    if ($this->arrowSchema === null || $this->arrowSchema === '') {
                        throw new GoogleException('Received an Arrow record batch before its schema.');
                    }

                    $offset += (int) $response->getRowCount();
                    $consecutiveRetries = 0;
                    yield $serializedBatch;
                }
                $streamFinished = true;
                return;
            } catch (ApiException $e) {
                $streamFinished = true;
                if (!$this->isRetryableStreamError($e) || $consecutiveRetries >= self::MAX_STREAM_RETRIES) {
                    throw $e;
                }
                $this->usleep(ExponentialBackoff::calculateDelay($consecutiveRetries));
                $consecutiveRetries++;
            } finally {
                if (!$streamFinished) {
                    $call = $stream->getServerStreamingCall();
                    if ($call !== null && method_exists($call, 'cancel')) {
                        $call->cancel();
                    }
                }
            }
        }
    }

    /**
     * Checks whether a `ReadRows` error is retryable per the cross-language contract:
     * `UNAVAILABLE`, or `INTERNAL` with `RST_STREAM`.
     */
    private function isRetryableStreamError(ApiException $e): bool
    {
        if ($e->getCode() === Code::UNAVAILABLE) {
            return true;
        }

        if ($e->getCode() === Code::INTERNAL && str_contains($e->getMessage(), 'RST_STREAM')) {
            return true;
        }

        return false;
    }

    /**
     * Builds the default job stream resource name from `jobReference`.
     *
     * @throws GoogleException If `jobReference` lacks projectId, location, or jobId.
     */
    private function buildDefaultJobStreamName(): string
    {
        $projectId = $this->jobReference['projectId'] ?? '';
        $location = $this->jobReference['location'] ?? '';
        $jobId = $this->jobReference['jobId'] ?? '';

        if ($projectId === '' || $location === '' || $jobId === '') {
            throw new GoogleException(
                'Cannot open default BigQuery job stream: jobReference must include projectId, location, and jobId.'
            );
        }

        return sprintf(
            'projects/%s/locations/%s/jobs/%s/streams/_default',
            $projectId,
            $location,
            $jobId
        );
    }

    /**
     * Resolves `configuration.query.destinationTable` from the Job (fetching via `jobs.get` if needed).
     */
    private function resolveJobDestinationTable(): array|null
    {
        if ($this->job === null) {
            return null;
        }

        $info = $this->job->info();
        if (!isset($info['configuration']['query']['destinationTable'])) {
            $info = $this->job->reload();
        }

        if (($info['statistics']['query']['statementType'] ?? 'SELECT') !== 'SELECT') {
            return null;
        }

        return $info['configuration']['query']['destinationTable'] ?? null;
    }

    /**
     * Sleeps for the given number of microseconds between stream retry attempts.
     *
     * @codeCoverageIgnore
     * @param int $microSeconds
     * @return void
     */
    protected function usleep(int $microSeconds): void
    {
        usleep($microSeconds);
    }
}
