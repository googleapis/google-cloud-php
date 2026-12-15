<?php
/**
 * Copyright 2016 Google Inc. All Rights Reserved.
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

use Google\ApiCore\ValidationException;
use Google\Auth\ApplicationDefaultCredentials;
use Google\Auth\FetchAuthTokenInterface;
use Google\Cloud\BigQuery\Connection\ConnectionInterface;
use Google\Cloud\BigQuery\Connection\Rest;
use Google\Cloud\BigQuery\Exception\JobException;
use Google\Cloud\BigQuery\Storage\V1\ArrowSerializationOptions;
use Google\Cloud\BigQuery\Storage\V1\ArrowSerializationOptions\CompressionCodec;
use Google\Cloud\BigQuery\Storage\V1\ArrowSerializationOptions\PicosTimestampPrecision;
use Google\Cloud\BigQuery\Storage\V1\Client\BigQueryReadClient;
use Google\Cloud\BigQuery\Storage\V1\ReadRowsRequest;
use Google\Cloud\Core\ArrayTrait;
use Google\Cloud\Core\ClientTrait;
use Google\Cloud\Core\Exception\GoogleException;
use Google\Cloud\Core\Int64;
use Google\Cloud\Core\Iterator\ItemIterator;
use Google\Cloud\Core\Iterator\PageIterator;
use Google\Cloud\Core\RetryDeciderTrait;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * Google Cloud BigQuery allows you to create, manage, share and query data.
 * Find more information at the
 * [Google Cloud BigQuery Docs](https://cloud.google.com/bigquery/docs).
 *
 * Example:
 * ```
 * use Google\Cloud\BigQuery\BigQueryClient;
 *
 * $bigQuery = new BigQueryClient();
 * ```
 */
class BigQueryClient
{
    use ArrayTrait;
    use ClientTrait, RetryDeciderTrait {
        ClientTrait::jsonEncode insteadof RetryDeciderTrait;
        ClientTrait::jsonDecode insteadof RetryDeciderTrait;
    }

    const VERSION = '1.39.5';

    const MAX_DELAY_MICROSECONDS = 32000000;
    const SERVICE_NAME = 'bigquery';
    const SCOPE = 'https://www.googleapis.com/auth/bigquery';
    const INSERT_SCOPE = 'https://www.googleapis.com/auth/bigquery.insertdata';

    /**
     * @var ConnectionInterface Represents a connection to BigQuery.
     * @internal
     */
    protected $connection;

    /**
     * @var string The default geographic location.
     */
    private $location;

    /**
     * @var ValueMapper Maps values between PHP and BigQuery.
     */
    private $mapper;

    private string|null $universeDomain = null;
    private LoggerInterface|false|null $logger = null;

    /**
     * @var BigQueryReadClient|null Lazily created shared BigQuery Storage read client.
     * @internal
     */
    protected BigQueryReadClient|null $readClient = null;

    /**
     * Create a BigQuery client.
     *
     * @param array $config [optional] {
     *     Configuration options.
     *
     *     @type string $apiEndpoint The hostname with optional port to use in
     *           place of the default service endpoint. Example:
     *           `foobar.com` or `foobar.com:1234`.
     *     @type string $projectId The project ID from the Google Developer's
     *           Console.
     *     @type CacheItemPoolInterface $authCache A cache for storing access
     *           tokens. **Defaults to** a simple in memory implementation.
     *     @type array $authCacheOptions Cache configuration options.
     *     @type callable $authHttpHandler A handler used to deliver Psr7
     *           requests specifically for authentication.
     *     @type FetchAuthTokenInterface $credentialsFetcher A credentials
     *           fetcher instance.
     *     @type callable $httpHandler A handler used to deliver Psr7 requests.
     *           Only valid for requests sent over REST.
     *     @type array $keyFile [DEPRECATED]
     *           This option is being deprecated because of a potential security risk.
     *           This option does not validate the credential configuration. The security
     *           risk occurs when a credential configuration is accepted from a source
     *           that is not under your control and used without validation on your side.
     *           If you know that you will be loading credential configurations of a
     *           specific type, it is recommended to create the credentials directly and
     *           configure them using the `credentialsFetcher` option instead.
     *           ```
     *           use Google\Auth\Credentials\ServiceAccountCredentials;
     *           $credentialsFetcher = new ServiceAccountCredentials($scopes, $json);
     *           $creds = new BigQueryClient(['credentialsFetcher' => $creds]);
     *           ```
     *           This will ensure that an unexpected credential type with potential for
     *           malicious intent is not loaded unintentionally. You might still have to do
     *           validation for certain credential types.
     *           If you are loading your credential configuration from an untrusted source and have
     *           not mitigated the risks (e.g. by validating the configuration yourself), make
     *           these changes as soon as possible to prevent security risks to your environment.
     *           Regardless of the method used, it is always your responsibility to validate
     *           configurations received from external sources.
     *           @see https://cloud.google.com/docs/authentication/external/externally-sourced-credentials
    *     @type string $keyFilePath [DEPRECATED]
     *           This option is being deprecated because of a potential security risk.
     *           This option does not validate the credential configuration. The security
     *           risk occurs when a credential configuration is accepted from a source
     *           that is not under your control and used without validation on your side.
     *           If you know that you will be loading credential configurations of a
     *           specific type, it is recommended to create the credentials directly and
     *           configure them using the `credentialsFetcher` option instead.
     *           ```
     *           use Google\Auth\Credentials\ServiceAccountCredentials;
     *           $credentialsFetcher = new ServiceAccountCredentials($scopes, $json);
     *           $creds = new BigQueryClient(['credentialsFetcher' => $creds]);
     *           ```
     *           This will ensure that an unexpected credential type with potential for
     *           malicious intent is not loaded unintentionally. You might still have to do
     *           validation for certain credential types.
     *           If you are loading your credential configuration from an untrusted source and have
     *           not mitigated the risks (e.g. by validating the configuration yourself), make
     *           these changes as soon as possible to prevent security risks to your environment.
     *           Regardless of the method used, it is always your responsibility to validate
     *           configurations received from external sources.
     *           @see https://cloud.google.com/docs/authentication/external/externally-sourced-credentials
     *     @type float $requestTimeout Seconds to wait before timing out the
     *           request. **Defaults to** `0` with REST and `60` with gRPC.
     *     @type int $retries Number of retries for a failed request. **Defaults
     *           to** `3`.
     *     @type array $scopes Scopes to be used for the request.
     *     @type string $quotaProject Specifies a user project to bill for
     *           access charges associated with the request.
     *     @type bool $returnInt64AsObject If true, 64 bit integers will be
     *           returned as a {@see Int64} object for 32 bit
     *           platform compatibility. **Defaults to** false.
     *     @type string $location If provided, determines the default geographic
     *           location used when creating datasets and managing jobs. Please
     *           note: This is only required for jobs started outside of the US
     *           and EU regions. Also, if location metadata has already been
     *           fetched over the network it will take precedent over this
     *           setting (by calling
     *           {@see Table::reload()}, for example).
     *     @type false|LoggerInterface $logger
     *           A PSR-3 compliant logger. If set to false, logging is disabled, ignoring the
     *           'GOOGLE_SDK_PHP_LOGGING' environment flag
     * }
     */
    public function __construct(array $config = [])
    {
        $this->location = $this->pluck('location', $config, false);
        $this->setHttpRetryCodes([502]);
        $this->setHttpRetryMessages([
            'rateLimitExceeded',
            'backendError'
        ]);
        $config += [
            'scopes' => [self::SCOPE],
            'projectIdRequired' => true,
            'returnInt64AsObject' => false,
            'restRetryFunction' => $this->getRetryFunction(),
            //@codeCoverageIgnoreStart
            'restCalcDelayFunction' => function ($attempt) {
                return min(
                    mt_rand(0, 1000000) + (pow(2, $attempt) * 1000000),
                    self::MAX_DELAY_MICROSECONDS
                );
            },
            //@codeCoverageIgnoreEnd
            'logger' => null
        ];

        $config['logger'] = $this->getLogger($config);
        $this->logConfiguration($config['logger'], $config);

        $this->universeDomain = $config['universeDomain'] ?? null;
        $this->logger = $config['logger'];
        $this->connection = new Rest($this->configureAuthentication($config));
        $this->mapper = new ValueMapper($config['returnInt64AsObject']);
    }

    /**
     * Returns a BigQuery job configuration.
     *
     * The job configuration is passed to either
     * {@see BigQueryClient::runQuery()} or
     * {@see BigQueryClient::startQuery()}. A
     * configuration can be built using fluent setters or by providing a full
     * set of options at once.
     *
     * Unless otherwise specified, all configuration options will default based on the
     * [query job configuration](https://cloud.google.com/bigquery/docs/reference/rest/v2/Job#jobconfigurationquery)
     * except for `configuration.query.useLegacySql`, which defaults to `false`
     * in this client.
     *
     * Example:
     * ```
     * $queryJobConfig = $bigQuery->query(
     *     'SELECT commit FROM `bigquery-public-data.github_repos.commits` LIMIT 100'
     * );
     * ```
     *
     * ```
     * // Set create disposition using fluent setters.
     * $queryJobConfig = $bigQuery->query(
     *     'SELECT commit FROM `bigquery-public-data.github_repos.commits` LIMIT 100'
     * )->createDisposition('CREATE_NEVER');
     * ```
     *
     * ```
     * // This is equivalent to the above example, using array configuration
     * // instead of fluent setters.
     * $queryJobConfig = $bigQuery->query(
     *     'SELECT commit FROM `bigquery-public-data.github_repos.commits` LIMIT 100',
     *     [
     *         'configuration' => [
     *             'query' => [
     *                 'createDisposition' => 'CREATE_NEVER'
     *             ]
     *         ]
     *     ]
     * );
     * ```
     *
     * ```
     * // Set a region to run the job in.
     * $queryJobConfig = $bigQuery->query(
     *     'SELECT name FROM `my_project.users_dataset.users` LIMIT 100'
     * )->location('asia-northeast1');
     * ```
     *
     * @param string $query A BigQuery SQL query.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type array $configuration Job configuration. Please see the
     *           [API documentation](https://cloud.google.com/bigquery/docs/reference/rest/v2/Job#jobconfiguration)
     *           for the available options.
     *     @type array $configuration.query Query job configuration. Please see the
     *           [documentation](https://cloud.google.com/bigquery/docs/reference/rest/v2/Job#jobconfigurationquery)
     *           for the available options.
     * }
     * @return QueryJobConfiguration
     */
    public function query($query, array $options = [])
    {
        return (new QueryJobConfiguration(
            $this->mapper,
            $this->projectId,
            $options,
            $this->location
        ))->query($query);
    }

    /**
     * Returns a BigQuery job configuration.
     *
     * The job configuration is passed to either
     * {@see BigQueryClient::runQuery()} or
     * {@see BigQueryClient::startQuery()}. A
     * configuration can be built using fluent setters or by providing a full
     * set of options at once.
     *
     * Unless otherwise specified, all configuration options will default based on the
     * [query job configuration](https://cloud.google.com/bigquery/docs/reference/rest/v2/Job#jobconfigurationquery)
     * except for `configuration.query.useLegacySql`, which defaults to `false`
     * in this client.
     *
     * As this method is an alias, please see
     * {@see BigQueryClient::query()} for usage examples.
     *
     * @param string $query A BigQuery SQL query.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type array $configuration Job configuration. Please see the
     *           [API documentation](https://cloud.google.com/bigquery/docs/reference/rest/v2/Job#jobconfiguration)
     *           for the available options.
     *     @type array $configuration.query Query job configuration. Please see the
     *           [documentation](https://cloud.google.com/bigquery/docs/reference/rest/v2/Job#jobconfigurationquery)
     *           for the available options.
     * }
     * @return QueryJobConfiguration
     */
    public function queryConfig($query, array $options = [])
    {
        return $this->query($query, $options);
    }

    /**
     * Runs a BigQuery SQL query in a synchronous fashion.
     *
     * This method is ideal for queries which return results quickly - otherwise
     * we highly recommend utilizing {@see BigQueryClient::startQuery()}
     * as it provides better mechanisms for fine grained control over result polling.
     *
     * Unless `$options.maxRetries` is specified, this method will block until
     * the query completes, at which time the result set will be returned.
     *
     * Queries constructed using
     * [standard SQL](https://cloud.google.com/bigquery/docs/reference/standard-sql/)
     * can take advantage of parameterization.
     *
     * Refer to the table below for a guide on how parameter types are mapped to
     * their BigQuery equivalents.
     *
     * | **PHP Type**                               | **BigQuery Data Type**               |
     * |--------------------------------------------|--------------------------------------|
     * | `\DateTimeInterface`                       | `DATETIME`                           |
     * | {@see Bytes}                               | `BYTES`                              |
     * | {@see Date}                                | `DATE`                               |
     * | {@see Int64}                               | `INT64`                              |
     * | {@see Time}                                | `TIME`                               |
     * | {@see Timestamp}                           | `TIMESTAMP`                          |
     * | Associative Array                          | `STRUCT`                             |
     * | Non-Associative Array                      | `ARRAY`                              |
     * | `float`                                    | `FLOAT64`                            |
     * | `int`                                      | `INT64`                              |
     * | `string`                                   | `STRING`                             |
     * | `resource`                                 | `BYTES`                              |
     * | `bool`                                     | `BOOL`                               |
     * | `object` (Outside types specified above)   | **ERROR** `InvalidArgumentException` |
     *
     * Example:
     * ```
     * $queryJobConfig = $bigQuery->query(
     *     'SELECT commit FROM `bigquery-public-data.github_repos.commits` LIMIT 100'
     * );
     * $queryResults = $bigQuery->runQuery($queryJobConfig);
     *
     * foreach ($queryResults as $row) {
     *     echo $row['commit'];
     * }
     * ```
     *
     * ```
     * // Construct a query utilizing named parameters.
     * $query = 'SELECT commit FROM `bigquery-public-data.github_repos.commits`' .
     *          'WHERE author.date < @date AND message = @message LIMIT 100';
     * $queryJobConfig = $bigQuery->query($query)
     *     ->parameters([
     *         'date' => $bigQuery->timestamp(new \DateTime('1980-01-01 12:15:00Z')),
     *         'message' => 'A commit message.'
     *     ]);
     * $queryResults = $bigQuery->runQuery($queryJobConfig);
     *
     * foreach ($queryResults as $row) {
     *     echo $row['commit'];
     * }
     * ```
     *
     * ```
     * // Construct a query utilizing positional parameters.
     * $query = 'SELECT commit FROM `bigquery-public-data.github_repos.commits` WHERE message = ? LIMIT 100';
     * $queryJobConfig = $bigQuery->query($query)
     *     ->parameters(['A commit message.']);
     * $queryResults = $bigQuery->runQuery($queryJobConfig);
     *
     * foreach ($queryResults as $row) {
     *     echo $row['commit'];
     * }
     * ```
     *
     * @see https://cloud.google.com/bigquery/docs/reference/rest/v2/jobs/insert Jobs insert API Documentation.
     *
     * @param QueryJobConfiguration $query A BigQuery SQL query configuration.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type int $maxResults The maximum number of rows to return per page
     *           of results. Setting this flag to a small value such as 1000 and
     *           then paging through results might improve reliability when the
     *           query result set is large.
     *     @type int $startIndex Zero-based index of the starting row.
     *     @type int $timeoutMs How long, in milliseconds, each API call will
     *           wait for query results to become available before timing out.
     *           Depending on whether the $maxRetries has been exceeded, the
     *           results will be polled again after the timeout has been reached.
     *           **Defaults to** `10000` milliseconds (10 seconds).
     *     @type int $maxRetries The number of times to poll the Job status,
     *           until the job is complete. By default, will poll indefinitely.
     *     @type bool $returnRawResults Returns the raw data types returned from
     *           BigQuery without converting their values into native PHP types or
     *           the custom type classes supported by this library. Default is false.
     *     @type boolean $formatOptions.useInt64Timestamp Optional. Output
     *           timestamp as usec int64. Default is false.
     * }
     * @return QueryResults
     * @throws JobException If the maximum number of retries while waiting for
     *         query completion has been exceeded.
     */
    public function runQuery(JobConfigurationInterface $query, array $options = [])
    {
        $queryResultsOptions = $this->pluckArray([
            'maxResults',
            'startIndex',
            'timeoutMs',
            'maxRetries',
            'returnRawResults',
            'formatOptions',
            'formatOptions.useInt64Timestamp'
        ], $options);
        $queryResultsOptions['initialTimeoutMs'] = 10000;

        if ($query instanceof QueryJobConfiguration && $query->isStateless()) {
            $queryRequest = $query->toQueryRequest();

            // The flattened notation does not work for POST request without special handling.
            // Propagate it for backwards compatibility.
            if (isset($queryResultsOptions['formatOptions.useInt64Timestamp'])) {
                $useInt64 = $this->pluck('formatOptions.useInt64Timestamp', $queryResultsOptions, false);
                $queryResultsOptions['formatOptions']['useInt64Timestamp'] = $useInt64;
            }

            $statelessArgs = $queryRequest + $queryResultsOptions + [
                'projectId' => $this->projectId
            ] + $options;

            if (!isset($statelessArgs['timeoutMs'])) {
                $statelessArgs['timeoutMs'] = $statelessArgs['initialTimeoutMs'];
            }

            $response = $this->connection->query($statelessArgs);

            $jobId = $response['jobReference']['jobId'] ?? '';
            $jobInfo = ['jobReference' => $response['jobReference'] ?? []];
            if (isset($response['statistics'])) {
                $jobInfo['statistics'] = $response['statistics'];
            }

            if ($response['jobComplete'] ?? false) {
                // This is to keep it consistent with the response from a non stateless query
                $jobInfo['status']['state'] = Job::DONE;
                return new QueryResults(
                    $this->connection,
                    $jobId,
                    $this->projectId,
                    $response,
                    $this->mapper,
                    $this->createJob($jobInfo, $jobId),
                    $queryResultsOptions
                );
            }

            $jobInfo['status']['state'] = null;
            $job = $this->createJob($jobInfo, $jobId);
        } else {
            $job = $this->startQuery($query, $options);
        }

        $queryResults = $job->queryResults($queryResultsOptions + $options);
        $queryResults->waitUntilComplete();
        return $queryResults;
    }

    /**
     * Runs a BigQuery SQL query and returns results as unmodified Apache Arrow
     * IPC bytes.
     *
     * Requires the optional `google/cloud-bigquery-storage` (`^2.6`) package
     * and the `ext-grpc` PHP extension. Both are verified before sending the
     * query so multi-page queries never fail mid-read.
     *
     * Example:
     * ```
     * $query = $bigQuery->query(
     *     'SELECT id, name FROM `my_dataset.my_table` ORDER BY id LIMIT 1000'
     * );
     * $result = $bigQuery->runQueryArrow($query);
     *
     * $schema = $result->schemaBytes();
     * foreach ($result->recordBatchBytes() as $batch) {
     *     // $batch is a serialized Arrow IPC RecordBatch byte string.
     * }
     * ```
     *
     * @param QueryJobConfiguration $query A BigQuery SQL query configuration.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type array $arrowSerializationOptions Arrow serialization options
     *           applied consistently across `jobs.query`, `ReadRows`, and
     *           `CreateReadSession`.
     *     @type string $arrowSerializationOptions.bufferCompression Compression
     *           codec to use (`COMPRESSION_UNSPECIFIED`, `LZ4_FRAME`, `ZSTD`).
     *           **Defaults to** `COMPRESSION_UNSPECIFIED`.
     *     @type string $arrowSerializationOptions.picosTimestampPrecision
     *           Timestamp precision (`PICOS_TIMESTAMP_PRECISION_UNSPECIFIED`,
     *           `TIMESTAMP_PRECISION_MICROS`, `TIMESTAMP_PRECISION_NANOS`,
     *           `TIMESTAMP_PRECISION_PICOS`). **Defaults to**
     *           `TIMESTAMP_PRECISION_MICROS`.
     *     @type string $jobCreationMode Overrides the job creation mode on
     *           stateless `jobs.query` requests (`JOB_CREATION_OPTIONAL` or
     *           `JOB_CREATION_REQUIRED`). **Defaults to** `JOB_CREATION_OPTIONAL`.
     *     @type int $maxResults The maximum number of rows to return in the
     *           inline first page from `jobs.query`.
     *     @type int $timeoutMs How long, in milliseconds, each API call will
     *           wait for query results to become available before timing out.
     *           **Defaults to** `10000` milliseconds (10 seconds).
     *     @type int $maxRetries The number of times to poll the Job status
     *           until the job is complete. By default, will poll indefinitely.
     * }
     * @return ArrowQueryResults
     * @throws GoogleException If `google/cloud-bigquery-storage` (`^2.6`) or
     *         `ext-grpc` is missing, or if an inline Arrow payload is invalid.
     * @throws \InvalidArgumentException If an unsupported option value is passed.
     * @throws JobException If the maximum number of retries while waiting for
     *         query completion has been exceeded.
     * @experimental The experimental flag means that while we believe this method
     *      or class is ready for use, it may change before release in backwards-
     *      incompatible ways. Please use with caution, and test thoroughly when
     *      upgrading.
     */
    public function runQueryArrow(QueryJobConfiguration $query, array $options = []): ArrowQueryResults
    {
        $this->checkArrowDependencies();

        $arrowSerializationInput = $this->pluck('arrowSerializationOptions', $options, false) ?? [];
        if (!is_array($arrowSerializationInput)) {
            throw new \InvalidArgumentException('arrowSerializationOptions must be an array.');
        }

        $protoSerializationOptions = $this->buildArrowSerializationOptions($arrowSerializationInput);
        $jobCreationMode = $this->pluck('jobCreationMode', $options, false);
        // Strip queryResultsFormat if caller passed it; runQueryArrow always uses ARROW on jobs.query
        // and omits it on jobs.insert.
        $this->pluck('queryResultsFormat', $options, false);

        $waitOptions = $this->pluckArray([
            'timeoutMs',
            'maxRetries',
        ], $options);
        $waitOptions['initialTimeoutMs'] = 10000;

        return $query->isStateless()
            ? $this->runStatelessQueryArrow(
                $query,
                $protoSerializationOptions,
                $waitOptions,
                $jobCreationMode,
                $options
            )
            : $this->runJobQueryArrow($query, $protoSerializationOptions, $waitOptions, $options);
    }

    /**
     * Executes a stateless Arrow query via `jobs.query`.
     */
    private function runStatelessQueryArrow(
        QueryJobConfiguration $query,
        ArrowSerializationOptions $serializationOptions,
        array $waitOptions,
        string|null $jobCreationMode,
        array $options
    ): ArrowQueryResults {
        $restSerializationOptions = $this->jsonDecode(
            $serializationOptions->serializeToJsonString(),
            true
        ) ?: null;

        $queryRequest = $query->toQueryRequest();
        if ($jobCreationMode !== null) {
            $queryRequest['jobCreationMode'] = $jobCreationMode;
        }

        $maxResults = $this->pluck('maxResults', $options, false);
        $statelessArgs = $queryRequest + [
            'projectId' => $this->projectId,
            'queryResultsFormat' => 'ARROW',
            'arrowSerializationOptions' => $restSerializationOptions,
        ] + $options;

        $statelessArgs['timeoutMs'] = $waitOptions['timeoutMs'] ?? $waitOptions['initialTimeoutMs'];

        if ($maxResults !== null) {
            $statelessArgs['maxResults'] = $maxResults;
        }

        $response = $this->connection->query($statelessArgs);

        $queryId = $response['queryId'] ?? null;
        $jobReference = !empty($response['jobReference']) ? $response['jobReference'] : null;
        $jobId = $jobReference['jobId'] ?? '';
        $job = null;

        if ($jobReference !== null && $jobId !== '') {
            $jobInfo = ['jobReference' => $jobReference];
            if (isset($response['statistics'])) {
                $jobInfo['statistics'] = $response['statistics'];
            }
            $jobInfo['status']['state'] = ($response['jobComplete'] ?? false) ? Job::DONE : null;
            $job = $this->createJob($jobInfo, $jobId);
        }

        if (!($response['jobComplete'] ?? false)) {
            if ($job === null) {
                throw new GoogleException(
                    'Incomplete query response is missing jobReference.'
                );
            }

            return $this->waitForArrowJobResults(
                $job,
                $waitOptions,
                $options,
                $serializationOptions,
                queryId: $queryId,
                jobReference: $jobReference
            );
        }

        $arrowSchema = null;
        if (isset($response['arrowSchema']['serializedSchema'])
            && $response['arrowSchema']['serializedSchema'] !== ''
        ) {
            $arrowSchema = $this->decodeArrowBase64(
                $response['arrowSchema']['serializedSchema'],
                'arrowSchema.serializedSchema'
            );
        }

        $inlineBatch = null;
        if (isset($response['arrowRecordBatch']['serializedRecordBatch'])
            && $response['arrowRecordBatch']['serializedRecordBatch'] !== ''
        ) {
            if ($arrowSchema === null) {
                throw new GoogleException('Received an Arrow record batch before its schema.');
            }
            $inlineBatch = $this->decodeArrowBase64(
                $response['arrowRecordBatch']['serializedRecordBatch'],
                'arrowRecordBatch.serializedRecordBatch'
            );
        }

        $inlineRows = isset($response['pageRowCount']) ? (int) $response['pageRowCount'] : 0;
        // Ignore totalRows (it is "0" for large cached results); decide streaming from pageToken.
        $hasRemainingRows = !empty($response['pageToken']);

        return new ArrowQueryResults(
            readClientFactory: $this->getSharedReadClient(...),
            arrowSchema: $arrowSchema,
            inlineBatch: $inlineBatch,
            hasRemainingRows: $hasRemainingRows,
            startingOffset: $inlineRows,
            queryId: $queryId,
            jobReference: $jobReference,
            job: $job,
            arrowSerializationOptions: $serializationOptions
        );
    }

    /**
     * Executes a non-stateless Arrow query via `jobs.insert`.
     */
    private function runJobQueryArrow(
        QueryJobConfiguration $query,
        ArrowSerializationOptions $serializationOptions,
        array $waitOptions,
        array $options
    ): ArrowQueryResults {
        $this->pluck('maxResults', $options, false);
        $job = $this->startQuery($query, $options);
        $jobInfo = $job->info();
        $jobReference = $jobInfo['jobReference'] ?? $job->identity();
        $queryConfig = $query->toArray();

        if ($queryConfig['configuration']['dryRun'] ?? false) {
            return new ArrowQueryResults(
                readClientFactory: $this->getSharedReadClient(...),
                arrowSchema: '',
                jobReference: $jobReference,
                job: $job,
                arrowSerializationOptions: $serializationOptions
            );
        }

        $destinationTable = $queryConfig['configuration']['query']['destinationTable'] ?? null;

        return $this->waitForArrowJobResults(
            $job,
            $waitOptions,
            $options,
            $serializationOptions,
            jobReference: $jobReference,
            destinationTable: $destinationTable
        );
    }

    /**
     * Waits for an Arrow query job to complete and constructs its `ArrowQueryResults`.
     */
    private function waitForArrowJobResults(
        Job $job,
        array $waitOptions,
        array $options,
        ArrowSerializationOptions $serializationOptions,
        string|null $queryId = null,
        array|null $jobReference = null,
        array|null $destinationTable = null
    ): ArrowQueryResults {
        $queryResults = $job->queryResults(['maxResults' => 0] + $waitOptions + $options);
        $queryResults->waitUntilComplete();
        $resultsInfo = $queryResults->info();
        $jobReference = $resultsInfo['jobReference'] ?? $jobReference;

        if ($destinationTable === null && empty($resultsInfo['schema']['fields'])) {
            return new ArrowQueryResults(
                readClientFactory: $this->getSharedReadClient(...),
                arrowSchema: '',
                queryId: $queryId,
                jobReference: $jobReference,
                job: $job,
                arrowSerializationOptions: $serializationOptions
            );
        }

        return new ArrowQueryResults(
            readClientFactory: $this->getSharedReadClient(...),
            hasRemainingRows: true,
            queryId: $queryId,
            jobReference: $jobReference,
            job: $job,
            destinationTable: $destinationTable,
            arrowSerializationOptions: $serializationOptions
        );
    }

    /**
     * Verifies optional Arrow dependencies (`google/cloud-bigquery-storage` >= 2.6
     * and `ext-grpc`) before sending any query request.
     *
     * @throws GoogleException If any required optional dependency is missing or outdated.
     */
    private function checkArrowDependencies(): void
    {
        if (!class_exists(BigQueryReadClient::class)) {
            throw new GoogleException(
                'The google/cloud-bigquery-storage package (^2.6) is required for ' .
                'Arrow query results. Install it with: composer require google/cloud-bigquery-storage'
            );
        }

        if (!method_exists(ReadRowsRequest::class, 'setArrowSerializationOptions')) {
            throw new GoogleException(
                'The installed version of google/cloud-bigquery-storage is too old for ' .
                'Arrow query results. Upgrade to google/cloud-bigquery-storage ^2.6.'
            );
        }

        if (!$this->isGrpcLoaded()) {
            throw new GoogleException(
                'The gRPC PHP extension (ext-grpc) is required for Arrow query results. ' .
                $this->getGrpcInstallationMessage()
            );
        }
    }

    /**
     * Returns a lazily created, shared `BigQueryReadClient` configured with this
     * client's credentials, universe domain, unlimited receive size, and keepalive.
     *
     * @return BigQueryReadClient
     */
    private function getSharedReadClient(): BigQueryReadClient
    {
        if ($this->readClient !== null) {
            return $this->readClient;
        }

        $storageConfig = [
            'transport' => 'grpc',
            'transportConfig' => [
                'grpc' => [
                    'stubOpts' => [
                        'grpc.max_receive_message_length' => -1,
                        'grpc.keepalive_time_ms' => 60000,
                        'grpc.keepalive_timeout_ms' => 60000,
                    ],
                ],
            ],
        ];

        if ($this->connection instanceof Rest && $this->connection->requestWrapper() !== null) {
            $storageConfig['credentials'] = $this->connection->requestWrapper()->getCredentialsFetcher();
        }

        if ($this->universeDomain !== null) {
            $storageConfig['universeDomain'] = $this->universeDomain;
        }

        if ($this->logger !== null) {
            $storageConfig['logger'] = $this->logger;
        }

        $this->readClient = new BigQueryReadClient($storageConfig);

        return $this->readClient;
    }

    /**
     * Hydrates and validates `arrowSerializationOptions` into the Storage protobuf message.
     *
     * @param array $options
     * @return ArrowSerializationOptions
     * @throws \InvalidArgumentException
     */
    private function buildArrowSerializationOptions(array $options): ArrowSerializationOptions
    {
        $proto = new ArrowSerializationOptions();

        if (empty($options)) {
            return $proto->setPicosTimestampPrecision(PicosTimestampPrecision::TIMESTAMP_PRECISION_MICROS);
        }

        try {
            $proto->mergeFromJsonString($this->jsonEncode($options));
            CompressionCodec::name($proto->getBufferCompression());
            PicosTimestampPrecision::name($proto->getPicosTimestampPrecision());
        } catch (\Exception|\TypeError $e) {
            throw new \InvalidArgumentException(
                'Invalid arrowSerializationOptions: ' . $e->getMessage(),
                0,
                $e
            );
        }

        if (!isset($options['picosTimestampPrecision']) && !isset($options['picos_timestamp_precision'])) {
            $proto->setPicosTimestampPrecision(PicosTimestampPrecision::TIMESTAMP_PRECISION_MICROS);
        }

        return $proto;
    }

    /**
     * Strictly base64-decodes an inline Arrow IPC field from `jobs.query`.
     *
     * @param string $encoded
     * @param string $fieldName
     * @return string
     * @throws GoogleException
     */
    private function decodeArrowBase64(string $encoded, string $fieldName): string
    {
        $decoded = base64_decode($encoded, true);
        if ($decoded === false) {
            throw new GoogleException(sprintf('Invalid base64 encoding in %s.', $fieldName));
        }

        return $decoded;
    }

    /**
     * Runs a BigQuery SQL query in an asynchronous fashion.
     *
     * Queries constructed using
     * [standard SQL](https://cloud.google.com/bigquery/docs/reference/standard-sql/)
     * can take advantage of parameterization. For more details and examples
     * please see {@see BigQueryClient::runQuery()}.
     *
     * Example:
     * ```
     * $queryJobConfig = $bigQuery->query(
     *     'SELECT commit FROM `bigquery-public-data.github_repos.commits` LIMIT 100'
     * );
     * $job = $bigQuery->startQuery($queryJobConfig);
     * $queryResults = $job->queryResults();
     *
     * foreach ($queryResults as $row) {
     *     echo $row['commit'];
     * }
     * ```
     *
     * @see https://cloud.google.com/bigquery/docs/reference/v2/jobs/insert Jobs insert API documentation.
     *
     * @param QueryJobConfiguration $query A BigQuery SQL query configuration.
     * @param array $options [optional] Configuration options.
     * @return Job
     */
    public function startQuery(JobConfigurationInterface $query, array $options = [])
    {
        return $this->startJob($query, $options);
    }

    /**
     * Lazily instantiates a job.
     *
     * There are no network requests made at this
     * point. To see the operations that can be performed on a job please
     * see {@see Job}.
     *
     * Example:
     * ```
     * $job = $bigQuery->job('myJobId');
     * ```
     *
     * @param string $id The id of the already run or running job to request.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type string $location The geographic location of the job. Required
     *           for jobs started outside of the US and EU regions.
     *           **Defaults to** a location specified in the client
     *           configuration.
     * }
     * @return Job
     */
    public function job($id, array $options = [])
    {
        return new Job(
            $this->connection,
            $id,
            $this->projectId,
            $this->mapper,
            [],
            isset($options['location'])
                ? $options['location']
                : $this->location
        );
    }

    /**
     * Fetches jobs in the project.
     *
     * Example:
     * ```
     * // Get all jobs with the state of 'done'
     * $jobs = $bigQuery->jobs([
     *     'stateFilter' => 'done'
     * ]);
     *
     * foreach ($jobs as $job) {
     *     echo $job->id() . PHP_EOL;
     * }
     * ```
     * @see https://cloud.google.com/bigquery/docs/reference/rest/v2/jobs/list Jobs list API documentation.
     *
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type bool $allUsers Whether to display jobs owned by all users in
     *           the project. **Defaults to** `false`.
     *     @type int $maxResults Maximum number of results to return per page.
     *     @type int $resultLimit Limit the number of results returned in total.
     *           **Defaults to** `0` (return all results).
     *     @type string $pageToken A previously-returned page token used to
     *           resume the loading of results from a specific point.
     *     @type string $stateFilter Filter for job state. Maybe be either
     *           `done`, `pending`, or `running`.
     *     @type int $maxCreationTime Milliseconds since the POSIX epoch. If set, only jobs created
     *           before or at this timestamp are returned.
     *     @type int $minCreationTime Milliseconds since the POSIX epoch. If set, only jobs created
     *           after or at this timestamp are returned.
     *     @type string $parentJobId If set, show only child jobs of the
     *           specified parent. Otherwise, show all top-level jobs.
     * }
     * @return ItemIterator<Job>
     */
    public function jobs(array $options = [])
    {
        $resultLimit = $this->pluck('resultLimit', $options, false);

        return new ItemIterator(
            new PageIterator(
                function (array $job) {
                    return new Job(
                        $this->connection,
                        $job['jobReference']['jobId'],
                        $this->projectId,
                        $this->mapper,
                        $job
                    );
                },
                [$this->connection, 'listJobs'],
                $options + ['projectId' => $this->projectId],
                [
                    'itemsKey' => 'jobs',
                    'resultLimit' => $resultLimit
                ]
            )
        );
    }

    /**
     * Lazily instantiates a dataset.
     *
     * There are no network requests made at this
     * point. To see the operations that can be performed on a dataset please
     * see {@see Dataset}.
     *
     * If the dataset is owned by a different project than the project used to authenticate the client,
     * provide the project ID as the second argument.
     *
     * Example:
     * ```
     * $dataset = $bigQuery->dataset('myDatasetId');
     * ```
     *
     * ```
     * // Reference a dataset from other project.
     * $dataset = $bigQuery->dataset('samples', 'bigquery-public-data');
     * ```
     *
     * @param string $id The id of the dataset to request.
     * @param string|null $projectId The id of the project. **Defaults to** current project id.
     * @return Dataset
     */
    public function dataset($id, $projectId = null)
    {
        return new Dataset(
            $this->connection,
            $id,
            $projectId ?: $this->projectId,
            $this->mapper,
            [],
            $this->location
        );
    }

    /**
     * Fetches datasets in the project.
     *
     * Example:
     * ```
     * $datasets = $bigQuery->datasets();
     *
     * foreach ($datasets as $dataset) {
     *     echo $dataset->id() . PHP_EOL;
     * }
     * ```
     *
     * @see https://cloud.google.com/bigquery/docs/reference/rest/v2/datasets/list Datasets list API documentation.
     *
     * @codingStandardsIgnoreStart
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type bool $all Whether to list all datasets, including hidden ones.
     *           **Defaults to** `false`.
     *     @type int $maxResults Maximum number of results to return per page.
     *     @type int $resultLimit Limit the number of results returned in total.
     *           **Defaults to** `0` (return all results).
     *     @type string $pageToken A previously-returned page token used to
     *           resume the loading of results from a specific point.
     *     @type string $filter An expression for filtering the results of the
     *           request by label. The syntax is "labels.<name>[:<value>]".
     *           Multiple filters can be ANDed together by connecting with a
     *           space. Example: "labels.department:receiving labels.active".
     *           See [Filtering datasets using labels](https://cloud.google.com/bigquery/docs/filtering-labels#filtering_datasets_using_labels)
     *           for details.
     * }
     * @codingStandardsIgnoreEnd
     * @return ItemIterator<Dataset>
     */
    public function datasets(array $options = [])
    {
        $resultLimit = $this->pluck('resultLimit', $options, false);

        return new ItemIterator(
            new PageIterator(
                function (array $dataset) {
                    return new Dataset(
                        $this->connection,
                        $dataset['datasetReference']['datasetId'],
                        $this->projectId,
                        $this->mapper,
                        $dataset
                    );
                },
                [$this->connection, 'listDatasets'],
                $options + ['projectId' => $this->projectId],
                [
                    'itemsKey' => 'datasets',
                    'resultLimit' => $resultLimit
                ]
            )
        );
    }

    /**
     * Creates a dataset.
     *
     * Please note that by default the library will not attempt to retry this
     * call on your behalf. Additionally, if a default location is provided in
     * the client configuration it will be used when creating the dataset.
     *
     * Example:
     * ```
     * $dataset = $bigQuery->createDataset('aDataset');
     * ```
     *
     * @see https://cloud.google.com/bigquery/docs/reference/rest/v2/datasets/insert Datasets insert API documentation.
     *
     * @param string $id The id of the dataset to create.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *    @type int $accessPolicyVersion Optional. Access policy schema version. Valid values are 0, 1, and 3. Requests
     *          specifying an invalid value will be rejected. Requests for conditional access policy binding in datasets
     *          must specify version 3. Dataset with no conditional role bindings in access policy may specify any valid
     *          value or leave the field unset. This field will be mapped to [IAM Policy version]
     *          (https://cloud.google.com/iam/docs/policies#versions) and will be used to fetch policy from IAM. If
     *          unset or if 0 or 1 value is used for dataset with conditional bindings, access entry with condition will
     *          have role string appended by 'withcond' string followed by a hash value. For example : { "access": [ {
     *          "role": "roles/bigquery.dataViewer_with_conditionalbinding_7a34awqsda", "userByEmail":
     *          "user@example.com", } ] } Please refer https://cloud.google.com/iam/docs/troubleshooting-withcond for
     *          more details.
     *     @type array $metadata The available options for metadata are outlined
     *           at the [Dataset Resource API docs](https://cloud.google.com/bigquery/docs/reference/rest/v2/datasets)
     * }
     * @return Dataset
     */
    public function createDataset($id, array $options = [])
    {
        if (isset($options['metadata'])) {
            $options += $options['metadata'];
            unset($options['metadata']);
        }

        if ($this->location && !isset($options['location'])) {
            $options['location'] = $this->location;
        }

        $response = $this->connection->insertDataset(
            [
                'projectId' => $this->projectId,
                'datasetReference' => [
                    'datasetId' => $id
                ]
            ]
            + $options
            + ['retries' => 0]
        );

        return new Dataset(
            $this->connection,
            $id,
            $this->projectId,
            $this->mapper,
            $response
        );
    }

    /**
     * Starts a job in a synchronous fashion, waiting for the job to complete
     * before returning.
     *
     * Example:
     * ```
     * $job = $bigQuery->runJob($jobConfig);
     * echo $job->isComplete(); // true
     * ```
     *
     * @see https://cloud.google.com/bigquery/docs/reference/rest/v2/jobs/insert Jobs insert API Documentation.
     *
     * @param JobConfigurationInterface $config The job configuration.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type int $maxRetries The number of times to retry, checking if the
     *           job has completed. **Defaults to** `100`.
     * }
     * @return Job
     */
    public function runJob(JobConfigurationInterface $config, array $options = [])
    {
        $maxRetries = $this->pluck('maxRetries', $options, false);
        $job = $this->startJob($config, $options);
        $job->waitUntilComplete(['maxRetries' => $maxRetries]);

        return $job;
    }

    /**
     * Starts a job in an asynchronous fashion. In this case, it will be
     * required to manually trigger a call to wait for job completion.
     *
     * Example:
     * ```
     * $job = $bigQuery->startJob($jobConfig);
     * ```
     *
     * @see https://cloud.google.com/bigquery/docs/reference/rest/v2/jobs/insert Jobs insert API Documentation.
     *
     * @param JobConfigurationInterface $config The job configuration.
     * @param array $options [optional] Configuration options.
     * @return Job
     */
    public function startJob(JobConfigurationInterface $config, array $options = [])
    {
        $response = null;
        $config = $config->toArray() + $options;

        if (isset($config['data'])) {
            $response = $this->connection->insertJobUpload($config)->upload();
        } else {
            $response = $this->connection->insertJob($config);
        }

        return $this->createJob($response, $config['jobReference']['jobId']);
    }

    private function createJob(array $info, string $jobId)
    {
        return new Job(
            $this->connection,
            $jobId,
            $this->projectId,
            $this->mapper,
            $info
        );
    }

    /**
     * Create a Bytes object.
     *
     * Example:
     * ```
     * $bytes = $bigQuery->bytes('hello world');
     * ```
     *
     * @param string|resource|StreamInterface $value The bytes value.
     * @return Bytes
     */
    public function bytes($value)
    {
        return new Bytes($value);
    }

    /**
     * Create a Date object.
     *
     * Example:
     * ```
     * $date = $bigQuery->date(new \DateTime('1995-02-04'));
     * ```
     *
     * @param \DateTimeInterface $value The date value.
     * @return Date
     */
    public function date(\DateTimeInterface $value)
    {
        return new Date($value);
    }

    /**
     * Create an Int64 object. This can be used to work with 64 bit integers as
     * a string value while on a 32 bit platform.
     *
     * Example:
     * ```
     * $int64 = $bigQuery->int64('9223372036854775807');
     * ```
     *
     * @param string $value The 64 bit integer value in string format.
     * @return Int64
     */
    public function int64($value)
    {
        return new Int64($value);
    }

    /**
     * Create a Time object.
     *
     * Example:
     * ```
     * $time = $bigQuery->time(new \DateTime('12:15:00.482172'));
     * ```
     *
     * @param \DateTimeInterface $value The time value.
     * @return Time
     */
    public function time(\DateTimeInterface $value)
    {
        return new Time($value);
    }

    /**
     * Create a Timestamp object.
     *
     * Example:
     * ```
     * $timestamp = $bigQuery->timestamp(new \DateTime('2003-02-05 11:15:02.421827Z'));
     * ```
     *
     * @param \DateTimeInterface $value The timestamp value.
     * @return Timestamp
     */
    public function timestamp(\DateTimeInterface $value)
    {
        return new Timestamp($value);
    }

    /**
     * Create a Numeric object.
     *
     * Numeric represents a value with a data type of
     * [Numeric](https://cloud.google.com/bigquery/docs/reference/standard-sql/data-types#numeric_type).
     *
     * It supports a fixed 38 decimal digits of precision and 9 decimal digits of scale, and values
     * are in the range of -99999999999999999999999999999.999999999 to
     * 99999999999999999999999999999.999999999.
     *
     * Example:
     * ```
     * $numeric = $bigQuery->numeric('99999999999999999999999999999999999999.999999999');
     * ```
     *
     * @param string|int|float $value The Numeric value.
     * @return Numeric
     * @throws \InvalidArgumentException
     */
    public function numeric($value)
    {
        return new Numeric($value);
    }

    /**
     * Create a BigNumeric object.
     *
     * Numeric represents a value with a data type of
     * [BIGNUMERIC](https://cloud.google.com/bigquery/docs/reference/standard-sql/data-types#numeric_type).
     *
     * It supports 76.76 (the 77th digit is partial) decimal digits of precision
     * and 38 decimal digits of scale. Values are in the range of
     * -5.7896044618658097711785492504343953926634992332820282019728792003956564819968E+38
     * to 5.7896044618658097711785492504343953926634992332820282019728792003956564819967E+38.
     *
     * Example:
     * ```
     * $bigNumeric = $bigQuery->bigNumeric('999999999999999999999999999999999999999999999.99999999999999');
     * ```
     *
     * @param string|int|float $value The Numeric value.
     * @return BigNumeric
     * @throws \InvalidArgumentException
     */
    public function bigNumeric($value)
    {
        return new BigNumeric($value);
    }

    /**
     * Create a Geography object.
     *
     * Example:
     * ```
     * $geography = $bigQuery->geography('POINT(10 20)');
     * ```
     *
     * @param string $value The geography data in WKT format.
     * @return Geography
     */
    public function geography($value)
    {
        return new Geography($value);
    }

    /**
     * Create a BigQuery Json object.
     *
     * Json represents a value with a data type of
     * [JSON](https://cloud.google.com/bigquery/docs/reference/standard-sql/data-types#json_type)
     *
     * Example:
     * ```
     * use Google\Cloud\BigQuery\BigQueryClient;
     *
     * $bigQuery = new BigQueryClient();
     * $json = $bigQuery->json('{"key":"value"}');
     * ```
     *
     * @param string|null $value The JSON string value.
     * @return Json
     * @throws InvalidArgumentException If the given $value is not string|null.
     */
    public function json($value)
    {
        return new Json($value);
    }

    /**
     * Get a service account for the KMS integration.
     *
     * Example:
     * ```
     * $serviceAccount = $bigQuery->getServiceAccount();
     * ```
     *
     * @param array $options [optional] Configuration options.
     *
     * @return string
     */
    public function getServiceAccount(array $options = [])
    {
        $resp = $this->connection->getServiceAccount($options + ['projectId' => $this->projectId]);
        return $resp['email'];
    }

    /**
     * Returns a BigQuery copy job configuration.
     *
     * The copy job configuration is passed to either
     * {@see BigQueryClient::runJob()} or
     * {@see BigQueryClient::startJob()}. A
     * configuration can be built using fluent setters or by providing a full
     * set of options at once.
     *
     * Example:
     * ```
     * $copyJobConfig = $bigQuery->copy()
     *     ->sourceTable($otherTable)
     *     ->destinationTable($myTable);
     * ```
     *
     * @see https://cloud.google.com/bigquery/docs/reference/rest/v2/jobs/insert Jobs insert API Documentation.
     *
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type array $configuration Job configuration. Please see the
     *           [API documentation](https://cloud.google.com/bigquery/docs/reference/rest/v2/Job#jobconfiguration)
     *           for the available options.
     *     @type array $configuration.copy Copy job configuration. Please see the
     *           [documentation](https://cloud.google.com/bigquery/docs/reference/rest/v2/Job#jobconfigurationtablecopy)
     *           for the available options.
     * }
     * @return CopyJobConfiguration
     */
    public function copy(array $options = [])
    {
        return new CopyJobConfiguration(
            $this->projectId,
            $options,
            $this->location
        );
    }

    /**
     * Returns a BigQuery extract job configuration.
     *
     * The extract job configuration is passed to either
     * {@see BigQueryClient::runJob()} or
     * {@see BigQueryClient::startJob()}. A
     * configuration can be built using fluent setters or by providing a full
     * set of options at once.
     *
     * Example:
     * ```
     * $extractJobConfig = $bigQuery->extract()
     *     ->sourceTable($table)
     *     ->destinationUris(['gs://my-bucket/table.csv']);
     * ```
     *
     * @see https://cloud.google.com/bigquery/docs/reference/rest/v2/jobs/insert Jobs insert API Documentation.
     *
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type array $configuration Job configuration. Please see the
     *           [API documentation](https://cloud.google.com/bigquery/docs/reference/rest/v2/Job#jobconfiguration)
     *           for the available options.
     *     @type array $configuration.extract Extract job configuration. Please see the
     *           [documentation](https://cloud.google.com/bigquery/docs/reference/rest/v2/Job#jobconfigurationextract)
     *           for the available options.
     * }
     * @return ExtractJobConfiguration
     */
    public function extract(array $options = [])
    {
        return new ExtractJobConfiguration(
            $this->projectId,
            $options,
            $this->location
        );
    }

    /**
     * Returns a BigQuery load job configuration.
     *
     * The load job configuration is passed to either
     * {@see BigQueryClient::runJob()} or
     * {@see BigQueryClient::startJob()}. A
     * configuration can be built using fluent setters or by providing a full
     * set of options at once.
     *
     * Example:
     * ```
     * $loadJobConfig = $bigQuery->load()
     *     ->destinationTable($table)
     *     ->sourceUris(['gs://my-bucket/table.csv']);
     * ```
     *
     * @see https://cloud.google.com/bigquery/docs/reference/rest/v2/jobs/insert Jobs insert API Documentation.
     *
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type array $configuration Job configuration. Please see the
     *           [API documentation](https://cloud.google.com/bigquery/docs/reference/rest/v2/Job#jobconfiguration)
     *           for the available options.
     *     @type array $configuration.load Load job configuration. Please see the
     *           [documentation](https://cloud.google.com/bigquery/docs/reference/rest/v2/Job#jobconfigurationload)
     *           for the available options.
     * }
     * @return LoadJobConfiguration
     */
    public function load(array $options = [])
    {
        return new LoadJobConfiguration(
            $this->projectId,
            $options,
            $this->location
        );
    }

    /**
     * Gets the appropriate logger depending on the configuration passed by the user.
     *
     * @param array $config The client configuration
     * @return LoggerInterface|false|null
     * @throws ValidationException
     */
    private function getLogger(array $config): LoggerInterface|false|null
    {
        $configuration = $config['logger'];

        if (is_null($configuration)) {
            return ApplicationDefaultCredentials::getDefaultLogger();
        }

        if ($configuration !== false && !$configuration instanceof LoggerInterface) {
            throw new ValidationException(
                'The "logger" option in the options array should be PSR-3 LoggerInterface compatible.'
            );
        }

        return $configuration;
    }

    /**
     * Log the current configuration for the client
     *
     * @param LoggerInterface|false|null $logger The logger to be used.
     * @param array $config The client configuration
     * @return void
     */
    private function logConfiguration(LoggerInterface|false|null $logger, array $config): void
    {
        if (!$logger) {
            return;
        }

        $configurationLog = [
            'timestamp' => date(DATE_RFC3339),
            'severity' => strtoupper(LogLevel::DEBUG),
            'processId' => getmypid(),
            'jsonPayload' => [
                'serviceName' => self::SERVICE_NAME,
                'clientConfiguration' => $config,
            ]
        ];

        $logger->debug(json_encode($configurationLog));
    }
}
