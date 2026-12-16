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

namespace Google\Cloud\Spanner;

use BadMethodCallException;
use Closure;
use DateTimeInterface;
use Generator;
use Google\ApiCore\ApiException;
use Google\ApiCore\Options\CallOptions;
use Google\ApiCore\RetrySettings;
use Google\ApiCore\ValidationException;
use Google\Cloud\Core\ApiHelperTrait;
use Google\Cloud\Core\Exception\AbortedException;
use Google\Cloud\Core\Exception\NotFoundException;
use Google\Cloud\Core\Exception\ServiceException;
use Google\Cloud\Core\Iam\IamManager;
use Google\Cloud\Core\Iterator\ItemIterator;
use Google\Cloud\Core\LongRunning\LongRunningClientConnection;
use Google\Cloud\Core\LongRunning\LongRunningOperation;
use Google\Cloud\Core\OptionsValidator;
use Google\Cloud\Core\RequestHandler;
use Google\Cloud\Core\Retry;
use Google\Cloud\Spanner\Admin\Database\V1\Client\DatabaseAdminClient;
use Google\Cloud\Spanner\Admin\Database\V1\CreateDatabaseRequest;
use Google\Cloud\Spanner\Admin\Database\V1\Database\State;
use Google\Cloud\Spanner\Admin\Database\V1\DatabaseDialect;
use Google\Cloud\Spanner\Admin\Database\V1\DropDatabaseRequest;
use Google\Cloud\Spanner\Admin\Database\V1\GetDatabaseDdlRequest;
use Google\Cloud\Spanner\Admin\Database\V1\GetDatabaseRequest;
use Google\Cloud\Spanner\Admin\Database\V1\ListBackupOperationsRequest;
use Google\Cloud\Spanner\Admin\Database\V1\ListDatabaseOperationsRequest;
use Google\Cloud\Spanner\Admin\Database\V1\RestoreDatabaseRequest;
use Google\Cloud\Spanner\Admin\Database\V1\UpdateDatabaseDdlRequest;
use Google\Cloud\Spanner\Admin\Database\V1\UpdateDatabaseRequest;
use Google\Cloud\Spanner\Session\SessionCache;
use Google\Cloud\Spanner\V1\BatchWriteRequest;
use Google\Cloud\Spanner\V1\Client\SpannerClient;
use Google\Cloud\Spanner\V1\ExecuteSqlRequest;
use Google\Cloud\Spanner\V1\Mutation;
use Google\Cloud\Spanner\V1\Mutation\Delete;
use Google\Cloud\Spanner\V1\Mutation\Write;
use Google\Cloud\Spanner\V1\ReadRequest;
use Google\Cloud\Spanner\V1\TransactionOptions\IsolationLevel;
use Google\Cloud\Spanner\V1\TransactionOptions\ReadWrite\ReadLockMode;
use Google\Cloud\Spanner\V1\TypeCode;
use Google\LongRunning\ListOperationsRequest;
use Google\LongRunning\Operation as OperationProto;
use Google\Protobuf\Struct;
use Google\Protobuf\Value;
use Google\Rpc\Code;
use InvalidArgumentException;
use LogicException;
use Psr\Cache\CacheItemPoolInterface;

/**
 * Represents a Cloud Spanner Database.
 *
 * Example:
 * ```
 * use Google\Cloud\Spanner\SpannerClient;
 *
 * $spanner = new SpannerClient(['projectId' => 'my-project']);
 *
 * $database = $spanner->connect('my-instance', 'my-database');
 * ```
 *
 * ```
 * // Databases can also be connected to via an Instance.
 * use Google\Cloud\Spanner\SpannerClient;
 *
 * $spanner = new SpannerClient(['projectId' => 'my-project']);
 *
 * $instance = $spanner->instance('my-instance');
 * $database = $instance->database('my-database');
 * ```
 */
class Database
{
    use ApiHelperTrait;
    use RequestTrait;

    public const CONTEXT_READ = 'r';
    public const CONTEXT_READWRITE = 'rw';

    public const STATE_CREATING = State::CREATING;
    public const STATE_READY = State::READY;
    public const STATE_READY_OPTIMIZING = State::READY_OPTIMIZING;
    public const MAX_RETRIES = 10;

    public const TYPE_BOOL = TypeCode::BOOL;
    public const TYPE_INT64 = TypeCode::INT64;
    public const TYPE_FLOAT32 = TypeCode::FLOAT32;
    public const TYPE_FLOAT64 = TypeCode::FLOAT64;
    public const TYPE_TIMESTAMP = TypeCode::TIMESTAMP;
    public const TYPE_DATE = TypeCode::DATE;
    public const TYPE_STRING = TypeCode::STRING;
    public const TYPE_BYTES = TypeCode::BYTES;
    public const TYPE_ARRAY = TypeCode::PBARRAY;
    public const TYPE_STRUCT = TypeCode::STRUCT;
    public const TYPE_NUMERIC = TypeCode::NUMERIC;
    public const TYPE_PROTO = TypeCode::PROTO;
    public const TYPE_PG_NUMERIC = 'pgNumeric';
    public const TYPE_PG_JSONB = 'pgJsonb';
    public const TYPE_JSON = TypeCode::JSON;
    public const TYPE_PG_OID = 'pgOid';
    public const TYPE_INTERVAL = TypeCode::INTERVAL;
    public const TYPE_UUID = TypeCode::UUID;

    private Operation $operation;
    private IamManager|null $iam = null;
    private bool $isRunningTransaction = false;
    private array $directedReadOptions;
    private bool $routeToLeader;
    private array $defaultQueryOptions;
    private string $databaseRole;
    private bool $returnInt64AsObject;
    private CacheItemPoolInterface $cacheItemPool;
    private array $info;
    private int $isolationLevel;
    private int $readLockMode;
    private TransactionOptionsBuilder $transactionOptionsBuilder;

    /**
     * Create an object representing a Database.
     *
     * @internal Database is constructed by the {@see Instance} class.
     *
     * @param SpannerClient $spannerClient The Spanner client used to interact with the API.
     * @param DatabaseAdminClient $databaseAdminClient The database admin client used to interact with the API.
     * @param Serializer $serializer The serializer instance to encode/decode messages.
     * @param Instance $instance The instance in which the database exists.
     * @param string $projectId The project ID.
     * @param string $name The database name or ID.
     * @param SessionCache $session the current Session
     * @param array $options [Optional] {
     *     Database options.
     *
     *     @type bool $routeToLeader Enable/disable Leader Aware Routing.
     *         **Defaults to** `true` (enabled).
     *     @type array $defaultQueryOptions
     *     @type bool $returnInt64AsObject If true, 64 bit integers will
     *         be returned as a {@see \Google\Cloud\Core\Int64} object for 32 bit
     *         platform compatibility. **Defaults to** false.
     *     @type string $databaseRole The user created database role which
     *         creates the session.
     *     @type array $database The database info.
     *     @type int $isolationLevel The level of Isolation for the transactions executed by this Client's instance.
     *           **Defaults to** IsolationLevel::ISOLATION_LEVEL_UNSPECIFIED
     * }
     */
    public function __construct(
        private SpannerClient $spannerClient,
        private DatabaseAdminClient $databaseAdminClient,
        private Serializer $serializer,
        private Instance $instance,
        private string $projectId,
        private string $name,
        private SessionCache $session,
        array $options = [],
    ) {
        $this->name = $this->fullyQualifiedDatabaseName($name);
        $this->routeToLeader = $options['routeToLeader'] ?? true;
        $this->defaultQueryOptions = $options['defaultQueryOptions'] ?? [];
        $this->databaseRole = $options['databaseRole'] ?? '';
        $this->returnInt64AsObject = $options['returnInt64AsObject'] ?? false;
        $this->info = $options['database'] ?? [];
        $this->isolationLevel = $options['isolationLevel'] ?? IsolationLevel::ISOLATION_LEVEL_UNSPECIFIED;
        $this->readLockMode = $options['readLockMode'] ?? ReadLockMode::READ_LOCK_MODE_UNSPECIFIED;
        $this->operation = new Operation(
            $this->spannerClient,
            $serializer,
            [
                'routeToLeader' => $this->routeToLeader,
                'defaultQueryOptions' => $this->defaultQueryOptions,
                'returnInt64AsObject' => $this->returnInt64AsObject,
            ]
        );

        $this->optionsValidator = new OptionsValidator($serializer);
        $this->transactionOptionsBuilder = new TransactionOptionsBuilder();
        $this->directedReadOptions = $instance->directedReadOptions();
    }

    /**
     * Return the database state.
     *
     * When databases are created or restored, they may take some time before
     * they are ready for use. This method allows for checking whether a
     * database is ready. Note that this value is cached within the class instance,
     * so if you are polling it, first call {@see \Google\Cloud\Spanner\Database::reload()}
     * to refresh the cached value.
     *
     * Example:
     * ```
     * if ($database->state() === Database::STATE_READY) {
     *     echo 'Database is ready!';
     * }
     * ```
     *
     * @param array $options [optional] Configuration options.
     * @return int|null
     */
    public function state(array $options = []): int|null
    {
        $info = $this->info($options);

        return (isset($info['state']))
            ? $info['state']
            : null;
    }

    /**
     * List completed and pending backups belonging to this database.
     *
     * Example:
     * ```
     * $backups = $database->backups();
     * ```
     *
     * @param array $options [optional] {
     *     Configuration options.
     *     @type string $filter The standard list filter.
     *           **NOTE**: This method always sets the database filter as a name of this database.
     *           User may provide additional filter expressions which would be appended in the form of
     *           "(database:<databaseName>) AND (<additional filter expression from user>)"
     *     @type int $pageSize Maximum number of results to return per request.
     *     @type int $resultLimit Limit the number of results returned in total.
     *           **Defaults to** `0` (return all results).
     *     @type string $pageToken A previously-returned page token used to
     *           resume the loading of results from a specific point.
     * }
     *
     * @return ItemIterator<Backup>
     */
    public function backups(array $options = []): ItemIterator
    {
        $filter = 'database:' . $this->name();

        if (isset($options['filter'])) {
            $filter = sprintf('(%1$s) AND (%2$s)', $filter, $this->pluck('filter', $options));
        }

        return $this->instance->backups([
            'filter' => $filter
        ] + $options);
    }

    /**
     * Create a backup for this database.
     *
     * Example:
     * ```
     * $operation = $database->createBackup('my-backup', new \DateTime('+7 hours'));
     * ```
     *
     * @param string $name The backup name.
     * @param DateTimeInterface $expireTime ​The expiration time of the backup,
     *        with microseconds granularity that must be at least 6 hours and
     *        at most 366 days. Once the expireTime has passed, the backup is
     *        eligible to be automatically deleted by Cloud Spanner.
     * @param array $options [optional] Configuration options.
     *
     * @return LongRunningOperation<Backup>
     */
    public function createBackup(
        string $name,
        DateTimeInterface $expireTime,
        array $options = []
    ): LongRunningOperation {
        $backup = $this->instance->backup($name);
        return $backup->create($this->name(), $expireTime, $options);
    }

    /**
     * Return the fully-qualified database name.
     *
     * Example:
     * ```
     * $name = $database->name();
     * ```
     *
     * @return string
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Get the database info
     *
     * Example:
     * ```
     * $info = $database->info();
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/docs/reference/rpc/google.spanner.admin.database.v1#google.spanner.admin.database.v1.Database Database
     * @codingStandardsIgnoreEnd
     *
     * @param array $options [optional] Configuration options.
     * @return array
     */
    public function info(array $options = []): array
    {
        return $this->info ?: $this->reload($options);
    }

    /**
     * Reload the database info from the Cloud Spanner API.
     *
     * Example:
     * ```
     * $info = $database->reload();
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/docs/reference/rpc/google.spanner.admin.database.v1#google.spanner.admin.database.v1.Database Database
     * @codingStandardsIgnoreEnd
     *
     * @param array $options [optional] Configuration options.
     * @return array
     */
    public function reload(array $options = []): array
    {
        /**
         * @var GetDatabaseRequest $getDatabase
         * @var array $callOptions
         */
        [$getDatabase, $callOptions] = $this->validateOptions(
            $options,
            new GetDatabaseRequest(),
            CallOptions::class
        );
        $getDatabase->setName($this->name);

        $response = $this->databaseAdminClient->getDatabase($getDatabase, $callOptions + [
            'resource-prefix' => $this->name,
        ]);
        return $this->info = $this->handleResponse($response);
    }

    /**
     * Check if the database exists.
     *
     * This method sends a service request.
     *
     * **NOTE**: Requires `https://www.googleapis.com/auth/spanner.admin` scope.
     *
     * Example:
     * ```
     * if ($database->exists()) {
     *     echo 'Database exists!';
     * }
     * ```
     *
     * @param array $options [optional] Configuration options.
     * @return bool
     */
    public function exists(array $options = []): bool
    {
        try {
            $this->reload($options);
        } catch (NotFoundException $e) {
            return false;
        }

        return true;
    }

    /**
     * Create a new Cloud Spanner database.
     *
     * Example:
     * ```
     * $operation = $database->create();
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.admin.database.v1#createdatabaserequest CreateDatabaseRequest
     * @codingStandardsIgnoreEnd
     *
     * @param array $options [optional] {
     *     Configuration Options
     *
     *     @type string[] $statements Additional DDL statements.
     *     @type \Google\Protobuf\FileDescriptorSet|string $protoDescriptors The file
     *         descriptor set object to be used in the update, or alternatively, an absolute
     *         path to the generated file descriptor set. The descriptor set is only used
     *         during DDL statements, such as `CREATE PROTO BUNDLE`.
     * }
     * @return LongRunningOperation<Database>
     */
    public function create(array $options = []): LongRunningOperation
    {
        $dialect = $options['databaseDialect'] ?? DatabaseDialect::DATABASE_DIALECT_UNSPECIFIED;
        $options += [
            'parent' => $this->instance->name(),
            'createStatement' => $this->getCreateDbStatement($dialect),
            'extraStatements' => $this->pluck('statements', $options, false) ?: []
        ];

        /**
         * @var CreateDatabaseRequest $createDatabase
         * @var array $callOptions
         */
        [$createDatabase, $callOptions] = $this->validateOptions(
            $options,
            new CreateDatabaseRequest(),
            CallOptions::class,
        );

        $operation = $this->databaseAdminClient->createDatabase($createDatabase, $callOptions + [
            'resource-prefix' => $this->instance->name(),
        ]);
        return $this->operationFromOperationResponse($operation);
    }

    /**
     * Restores to this database from a backup.
     *
     * **NOTE**: A restore operation can only be made to a non-existing database.
     *
     * Example:
     * ```
     * $operation = $database->restore($backup);
     * ```
     *
     * @param Backup|string $backup The backup to restore, given as a Backup instance or a string of the form
     *        `projects/<project>/instances/<instance>/backups/<backup>`.
     * @param array $options [optional] Configuration options.
     *
     * @return LongRunningOperation<Database>
     */
    public function restore(Backup|string $backup, array $options = []): LongRunningOperation
    {
        return $this->instance->createDatabaseFromBackup($this->name, $backup, $options);
    }

    /**
     * Update an existing Cloud Spanner database.
     *
     * Example:
     * ```
     * $operation = $database->updateDatabase(['enableDropProtection' => true]);
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.admin.database.v1#updatedatabaserequest UpdateDatabaseRequest
     * @codingStandardsIgnoreEnd
     *
     * @param array $options [optional] {
     *     Configuration Options
     *
     *     @type bool $enableDropProtection If `true`, delete operations for Database
     *           and Instance will be blocked. **Defaults to** `false`.
     * }
     * @return LongRunningOperation<Database>
     */
    public function updateDatabase(array $options = []): LongRunningOperation
    {
        /**
         * @var UpdateDatabaseRequest $updateDatabase
         * @var array $callOptions
         */
        [$updateDatabase, $callOptions] = $this->validateOptions(
            [
                'database' => $options + ['name' => $this->name],
                'updateMask' => $this->fieldMask($options),
            ],
            new UpdateDatabaseRequest(),
            CallOptions::class
        );

        $operation = $this->databaseAdminClient->updateDatabase($updateDatabase, $callOptions + [
            'resource-prefix' => $this->name,
        ]);
        return $this->operationFromOperationResponse($operation);
    }

    /**
     * Update the Database schema by running a SQL statement.
     *
     * **NOTE**: Requires `https://www.googleapis.com/auth/spanner.admin` scope.
     *
     * Example:
     * ```
     * $database->updateDdl(
     *     'CREATE TABLE Users (
     *         id INT64 NOT NULL,
     *         name STRING(100) NOT NULL
     *         password STRING(100) NOT NULL
     *     )'
     * );
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/docs/data-definition-language Data Definition Language
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.admin.database.v1#google.spanner.admin.database.v1.UpdateDatabaseDdlRequest UpdateDDLRequest
     * @codingStandardsIgnoreEnd
     *
     * @param string $statement A DDL statements to run against a database.
     * @param array $options [optional] Configuration options.
     * @return LongRunningOperation<void>
     */
    public function updateDdl(string $statement, array $options = []): LongRunningOperation
    {
        return $this->updateDdlBatch([$statement], $options);
    }

    /**
     * Update the Database schema by running a set of SQL statements.
     *
     * **NOTE**: Requires `https://www.googleapis.com/auth/spanner.admin` scope.
     *
     * Example:
     * ```
     * $database->updateDdlBatch([
     *     'CREATE TABLE Users (
     *         id INT64 NOT NULL,
     *         name STRING(100) NOT NULL,
     *         password STRING(100) NOT NULL
     *     ) PRIMARY KEY (id)',
     *     'CREATE TABLE Posts (
     *         id INT64 NOT NULL,
     *         title STRING(100) NOT NULL,
     *         content STRING(MAX) NOT NULL
     *     ) PRIMARY KEY(id)'
     * ]);
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/docs/data-definition-language Data Definition Language
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.admin.database.v1#google.spanner.admin.database.v1.UpdateDatabaseDdlRequest UpdateDDLRequest
     * @codingStandardsIgnoreEnd
     *
     * @param string[] $statements A list of DDL statements to run against a database.
     * @param array $options Configuration options. Supports setting the fields
     *        of {@see UpdateDatabaseDdlRequest} and {@see CallOptions}.
     * @return LongRunningOperation<void>
     */
    public function updateDdlBatch(array $statements, array $options = []): LongRunningOperation
    {
        $options += [
            'database' => $this->name,
            'statements' => $statements
        ];

        /**
         * @var UpdateDatabaseDdlRequest $updateDatabaseDdl
         * @var array $callOptions
         */
        [$updateDatabaseDdl, $callOptions] = $this->validateOptions(
            $options,
            new UpdateDatabaseDdlRequest(),
            CallOptions::class,
        );

        $operation = $this->databaseAdminClient->updateDatabaseDdl($updateDatabaseDdl, $callOptions + [
            'resource-prefix' => $this->name
        ]);

        return $this->operationFromOperationResponse($operation);
    }

    /**
     * Drop the database.
     *
     * Please note that after a database is dropped, all sessions attached to it
     * will be invalid and unusable. Calls to this method will clear any session
     * pool attached to this database class instance and delete any sessions
     * attached to the database class instance.
     *
     * **NOTE**: Requires `https://www.googleapis.com/auth/spanner.admin` scope.
     *
     * Example:
     * ```
     * $database->drop();
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.admin.database.v1#google.spanner.admin.database.v1.DropDatabaseRequest DropDatabaseRequest
     * @codingStandardsIgnoreEnd
     *
     * @param array $options Configuration options. Supports setting the fields
     *        of {@see DropDatabaseRequest} and {@see CallOptions}.
     * @return void
     */
    public function drop(array $options = []): void
    {
        /**
         * @var DropDatabaseRequest $dropDatabase
         * @var array $callOptions
         */
        [$dropDatabase, $callOptions] = $this->validateOptions(
            $options,
            new DropDatabaseRequest(),
            CallOptions::class,
        );
        $dropDatabase->setDatabase($this->name);

        $this->databaseAdminClient->dropDatabase($dropDatabase, $callOptions + [
            'resource-prefix' => $this->name
        ]);
    }

    /**
     * Get a list of all database DDL statements.
     *
     * **NOTE**: Requires `https://www.googleapis.com/auth/spanner.admin` scope.
     *
     * Example:
     * ```
     * $statements = $database->ddl();
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.admin.database.v1#getdatabaseddlrequest GetDatabaseDdlRequest
     * @codingStandardsIgnoreEnd
     *
     * @param array $options Configuration options. Supports setting the fields
     *        of {@see GetDatabaseDdlRequest} and {@see CallOptions}.
     * @return array
     */
    public function ddl(array $options = []): array
    {
        /**
         * @var GetDatabaseDdlRequest $getDatabaseDdl
         * @var array $callOptions
         */
        [$getDatabaseDdl, $callOptions] = $this->validateOptions(
            $options,
            new GetDatabaseDdlRequest(),
            CallOptions::class,
        );
        $getDatabaseDdl->setDatabase($this->name);

        $response = $this->databaseAdminClient->getDatabaseDdl($getDatabaseDdl, $callOptions + [
            'resource-prefix' => $this->name
        ]);
        $ddl = $this->handleResponse($response);

        if (isset($ddl['statements'])) {
            return $ddl['statements'];
        }

        return [];
    }

    /**
     * Manage the database IAM policy
     *
     * Example:
     * ```
     * $iam = $database->iam();
     * ```
     *
     * @return IamManager
     */
    public function iam(): IamManager
    {
        if (!$this->iam) {
            $this->iam = new IamManager(
                new RequestHandler($this->serializer, [$this->databaseAdminClient]),
                $this->serializer,
                DatabaseAdminClient::class,
                $this->name
            );
        }

        return $this->iam;
    }

    /**
     * Create a snapshot to read from a database at a point in time.
     *
     * If no configuration options are provided, transaction will be opened with
     * strong consistency.
     *
     * Snapshots are executed behind the scenes using a Read-Only Transaction.
     *
     * Example:
     * ```
     * $snapshot = $database->snapshot();
     * ```
     *
     * ```
     * // Take a shapshot with a returned timestamp.
     * $snapshot = $database->snapshot([
     *     'returnReadTimestamp' => true
     * ]);
     *
     * $timestamp = $snapshot->readTimestamp();
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.BeginTransactionRequest BeginTransactionRequest
     * @see https://cloud.google.com/spanner/docs/transactions Transactions
     *
     * @param array $options [optional] {
     *     Configuration Options
     *
     *     See [ReadOnly](https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.TransactionOptions.ReadOnly)
     *     for detailed description of available options.
     *
     *     Please note that only one of `$strong`, `$readTimestamp` or
     *     `$exactStaleness` may be set in a request.
     *
     *     @type bool $returnReadTimestamp If true, the Cloud Spanner-selected
     *           read timestamp is included in the Transaction message that
     *           describes the transaction.
     *     @type bool $strong Read at a timestamp where all previously committed
     *           transactions are visible.
     *     @type Timestamp $readTimestamp Executes all reads at the given
     *           timestamp.
     *     @type Duration $exactStaleness Represents a number of seconds. Executes
     *           all reads at a timestamp that is $exactStaleness old.
     *     @type Timestamp $minReadTimestamp Executes all reads at a
     *           timestamp >= min_read_timestamp. Only available when
     *           `$options.singleUse` is true.
     *     @type Duration $maxStaleness Read data at a timestamp >= NOW - max_staleness
     *           seconds. Guarantees that all writes that have committed more
     *           than the specified number of seconds ago are visible. Only
     *           available when `$options.singleUse` is true.
     *     @type bool $singleUse If true, a Transaction ID will not be allocated
     *           up front. Instead, the transaction will be considered
     *           "single-use", and may be used for only a single operation.
     *           **Defaults to** `false`.
     *           Session labels may be applied using the `labels` key.
     *     @type int $timeoutMillis Timeout to use for the BeginTransaction call.
     *           Not applicable when `$singleUse` is `true`, as no request is made.
     * }
     * @return TransactionalReadInterface
     * @throws BadMethodCallException If attempting to call this method within
     *         an existing transaction.
     * @codingStandardsIgnoreEnd
     */
    public function snapshot(array $options = []): TransactionalReadInterface
    {
        if ($this->isRunningTransaction) {
            throw new BadMethodCallException('Nested transactions are not supported by this client.');
        }

        // Forward call options (e.g. `timeoutMillis`) explicitly: the remaining
        // options are read-only transaction settings consumed by the builder below.
        $snapshotOptions = $this->optionsValidator->stripUnknownOptions(
            $options,
            CallOptions::class
        );
        $snapshotOptions['singleUse'] = $options['singleUse'] ?? false;
        $snapshotOptions['transactionOptions'] = $this->transactionOptionsBuilder
            ->configureReadOnlyTransactionOptions($options);

        return $this->operation->snapshot($this->session, $snapshotOptions);
    }

    /**
     * Create and return a new read/write Transaction.
     *
     * When manually using a Transaction, it is advised that retry logic be
     * implemented to reapply all operations when an instance of
     * {@see \Google\Cloud\Core\Exception\AbortedException} is thrown.
     *
     * If you wish Google Cloud PHP to handle retry logic for you (recommended
     * for most cases), use {@see \Google\Cloud\Spanner\Database::runTransaction()}.
     *
     * Please note for locking semantics and defaults for the transactions
     * use {@see \Google\Cloud\Spanner\V1\TransactionOptions\ReadWrite\ReadLockMode}
     *
     * Example:
     * ```
     * $transaction = $database->transaction();
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.BeginTransactionRequest BeginTransactionRequest
     * @see https://cloud.google.com/spanner/docs/transactions Transactions
     * @codingStandardsIgnoreEnd
     *
     * @param array $options [optional] {
     *     Configuration Options.
     *
     *     @type bool $singleUse If true, a Transaction ID will not be allocated
     *           up front. Instead, the transaction will be considered
     *           "single-use", and may be used for only a single operation.
     *           **Defaults to** `false`.
     *           Session labels may be applied using the `labels` key.
     *     @type string $tag A transaction tag. Requests made using this transaction will
     *           use this as the transaction tag.
     *     @type int $timeoutMillis Timeout to use for the BeginTransaction call.
     * }
     * @return Transaction
     * @throws BadMethodCallException If attempting to call this method within
     *         an existing transaction.
     */
    public function transaction(array $options = []): Transaction
    {
        if ($this->isRunningTransaction) {
            throw new BadMethodCallException('Nested transactions are not supported by this client.');
        }

        // Configure readWrite options here. Any nested options for readWrite should be added to this call
        $txnOptions = $options['transactionOptions'] ?? [];
        $options['transactionOptions'] = $this->transactionOptionsBuilder
            ->configureReadWriteTransactionOptions($txnOptions + [
                'isolationLevel' => $this->isolationLevel,
                'readLockMode' => $this->readLockMode
            ]);

        return $this->operation->transaction($this->session, $options);
    }

    /**
     * Execute Read/Write operations inside a Transaction.
     *
     * Using this method and providing a callable operation provides certain
     * benefits including automatic retry when a transaction fails. In case of a
     * failure, all transaction operations, including reads, are re-applied in a
     * new transaction.
     *
     * If a transaction exceeds the maximum number of retries,
     * {@see \Google\Cloud\Core\Exception\AbortedException} will be thrown. Any other
     * exception types will immediately bubble up and will interrupt the retry
     * operation.
     *
     * Please note for locking semantics and defaults for the transactions
     * use {@see \Google\Cloud\Spanner\V1\TransactionOptions\ReadWrite\ReadLockMode}
     *
     * Please also note that nested transactions are NOT supported by this client.
     * Attempting to call `runTransaction` inside a transaction callable will
     * raise a `BadMethodCallException`.
     *
     * If a callable finishes executing without invoking
     * {@see \Google\Cloud\Spanner\Transaction::commit()} or
     * {@see \Google\Cloud\Spanner\Transaction::rollback()}, the transaction will
     * automatically be rolled back and `\RuntimeException` thrown.
     *
     * Example:
     * ```
     * use Google\Cloud\Spanner\Timestamp;
     *
     * $transaction = $database->runTransaction(function (Transaction $t) use ($username, $password) {
     *     $rows = $t->execute('SELECT * FROM Users WHERE Name = @name and PasswordHash = @password', [
     *         'parameters' => [
     *             'name' => $username,
     *             'password' => password_hash($password, PASSWORD_DEFAULT)
     *         ]
     *     ])->rows();
     *     $user = $rows->current();
     *
     *     if ($user) {
     *         // Do something here to grant the user access.
     *         // Maybe set a cookie?
     *
     *         $user['lastLoginTime'] = new Timestamp(new \DateTime);
     *         $user['loginCount'] = $user['loginCount'] + 1;
     *         $t->update('Users', $user);
     *
     *         $t->commit();
     *     } else {
     *         $t->rollback();
     *     }
     * });
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.BeginTransactionRequest BeginTransactionRequest
     * @see https://cloud.google.com/spanner/docs/transactions Transactions
     * @codingStandardsIgnoreEnd
     *
     * @param callable $operation The operations to run in the transaction.
     *        **Signature:** `function (Transaction $transaction)`.
     * @param array $options [optional] {
     *     Configuration Options
     *
     *     @type RetrySettings|array $retrySettings {
     *           Retry configuration options. Currently, only the `maxRetries` option is supported.
     *
     *           @type int $maxRetries The maximum number of retry attempts before the operation fails.
     *                 Defaults to 10.
     *     }
     *     @type bool $singleUse If true, a Transaction ID will not be allocated
     *           up front. Instead, the transaction will be considered
     *           "single-use", and may be used for only a single operation. Note
     *           that in a single-use transaction, only a single operation may
     *           be executed, and rollback is not available. **Defaults to**
     *           `false`.
     *           Session labels may be applied using the `labels` key.
     *     @type string $tag A transaction tag. Requests made using this transaction will
     *           use this as the transaction tag.
     *     @type array transactionOptions Options for the transaction.
     *           {@see \Google\Cloud\Spanner\V1\TransactionOptions}
     *           for available options
     * }
     * @return mixed The return value of `$operation`.
     * @throws \RuntimeException If a transaction is not committed or rolled back.
     * @throws BadMethodCallException If attempting to call this method within
     *         an existing transaction.
     */
    public function runTransaction(callable $operation, array $options = []): mixed
    {
        if ($this->isRunningTransaction) {
            throw new BadMethodCallException('Nested transactions are not supported by this client.');
        }
        $retrySettings = $options['retrySettings'] ?? ['maxRetries' => self::MAX_RETRIES];
        $maxRetries = $retrySettings instanceof RetrySettings
            ? $retrySettings->getMaxRetries()
            : $retrySettings['maxRetries'];

        // Configure necessary readWrite nested and base options
        $txnOptions = $options['transactionOptions'] ?? [];
        $options['transactionOptions'] = $this->transactionOptionsBuilder
            ->configureReadWriteTransactionOptions($txnOptions + [
                'isolationLevel' => $this->isolationLevel,
                'readLockMode' => $this->readLockMode
            ]);

        $attempt = 0;
        $startTransactionFn = function ($options) use (&$attempt) {
            // Initial attempt requires to set `begin` options (ILB).
            if ($attempt === 0) {
                if (!isset($options['transactionOptions']['isolationLevel'])) {
                    $options['transactionOptions']['isolationLevel'] = IsolationLevel::ISOLATION_LEVEL_UNSPECIFIED;
                }

                // Partitioned DML does not support ILB.
                if (!isset($options['transactionOptions']['partitionedDml'])) {
                    $options['begin'] = $options['transactionOptions'];
                }
            } else {
                $options['isRetry'] = true;
            }

            $transaction = $this->operation->transaction($this->session, $options);

            $attempt++;
            return $transaction;
        };

        $delayFn = function (\Exception $e) {
            if ($e instanceof AbortedException) {
                return $e->getRetryDelay();
            }
            if ($e instanceof ServiceException &&
                $e->getCode() === Code::INTERNAL &&
                strpos($e->getMessage(), 'RST_STREAM') !== false
            ) {
                return $e->getRetryDelay();
            }
            throw $e;
        };

        $transactionFn = function ($operation, $options) use ($startTransactionFn) {
            $transaction = $startTransactionFn($options);

            // Prevent nested transactions.
            $this->isRunningTransaction = true;
            try {
                $res = call_user_func($operation, $transaction);
            } catch (\Throwable $e) {
                $active = $transaction->state() === Transaction::STATE_ACTIVE;
                $singleUse = $transaction->type() === Transaction::TYPE_SINGLE_USE;
                if ($active && !$singleUse) {
                    try {
                        $transaction->rollback();
                    } catch (\Throwable $rollbackException) {
                        // ignore rollback failure and bubble up the original exception
                    }
                }
                throw $e;
            } finally {
                $this->isRunningTransaction = false;
            }

            $active = $transaction->state() === Transaction::STATE_ACTIVE;
            $singleUse = $transaction->type() === Transaction::TYPE_SINGLE_USE;
            if ($active && !$singleUse) {
                $transaction->rollback();
                throw new \RuntimeException('Transactions must be rolled back or committed.');
            }

            return $res;
        };

        $retry = new Retry($maxRetries, $delayFn);
        return $retry->execute($transactionFn, [$operation, $options]);
    }

    /**
     * Insert a row.
     *
     * Mutations are committed in a single-use transaction.
     *
     * Since this method does not feature replay protection, it may attempt to
     * apply mutations more than once; if the mutations are not idempotent, this
     * may lead to a failure being reported when the mutation was previously
     * applied.
     *
     * Example:
     * ```
     * $database->insert('Posts', [
     *     'ID' => 1337,
     *     'postTitle' => 'Hello World!',
     *     'postContent' => 'Welcome to our site.'
     * ]);
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.CommitRequest CommitRequest
     * @codingStandardsIgnoreEnd
     *
     * @param string $table The table to mutate.
     * @param array $data The row data to insert.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type array $requestOptions Request options.
     *         For more information on available options, please see
     *         [RequestOptions](https://cloud.google.com/spanner/docs/reference/rest/v1/RequestOptions).
     *         Please note, if using the `priority` setting you may utilize the constants available
     *         on {@see \Google\Cloud\Spanner\V1\RequestOptions\Priority} to set a value.
     *         Please note, the `transactionTag` setting will be ignored as it is not supported for single-use
     *         transactions.
     *     @type array $headers Headers to be set with the request.
     *     @type array|RetrySettings $retrySettings Retry settings to be used with the request.
     *     @type int $timeoutMillis Timeout to be used with the request.
     *     @type array $transportOptions Transport options to be used with the request.
     * }
     * @return Timestamp The commit Timestamp.
     */
    public function insert(string $table, array $data, array $options = []): Timestamp
    {
        return $this->insertBatch($table, [$data], $options);
    }

    /**
     * Insert multiple rows.
     *
     * Mutations are committed in a single-use transaction.
     *
     * Since this method does not feature replay protection, it may attempt to
     * apply mutations more than once; if the mutations are not idempotent, this
     * may lead to a failure being reported when the mutation was previously
     * applied.
     *
     * Example:
     * ```
     * $database->insertBatch('Posts', [
     *     [
     *         'ID' => 1337,
     *         'postTitle' => 'Hello World!',
     *         'postContent' => 'Welcome to our site.'
     *     ], [
     *         'ID' => 1338,
     *         'postTitle' => 'Our History',
     *         'postContent' => 'Lots of people ask about where we got started.'
     *     ]
     * ]);
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.CommitRequest CommitRequest
     * @codingStandardsIgnoreEnd
     *
     * @param string $table The table to mutate.
     * @param array $dataSet The row data to insert.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type array $requestOptions Request options.
     *         For more information on available options, please see
     *         [RequestOptions](https://cloud.google.com/spanner/docs/reference/rest/v1/RequestOptions).
     *         Please note, if using the `priority` setting you may utilize the constants available
     *         on {@see \Google\Cloud\Spanner\V1\RequestOptions\Priority} to set a value.
     *         Please note, the `transactionTag` setting will be ignored as it is not supported for single-use
     *         transactions.
     *     @type array $headers Headers to be set with the request.
     *     @type array|RetrySettings $retrySettings Retry settings to be used with the request.
     *     @type int $timeoutMillis Timeout to be used with the request.
     *     @type array $transportOptions Transport options to be used with the request.
     * }
     * @return Timestamp The commit Timestamp.
     */
    public function insertBatch(string $table, array $dataSet, array $options = []): Timestamp
    {
        $mutations = [];
        foreach ($dataSet as $data) {
            $mutations[] = $this->operation->mutation(Operation::OP_INSERT, $table, $data);
        }

        return $this->commitInSingleUseTransaction($mutations, $options);
    }

    /**
     * Update a row.
     *
     * Only data which you wish to update need be included. The list of columns
     * must contain enough columns to allow Cloud Spanner to derive values for
     * all primary key columns in the row to be modified.
     *
     * Mutations are committed in a single-use transaction.
     *
     * Example:
     * ```
     * $database->update('Posts', [
     *     'ID' => 1337,
     *     'postContent' => 'Thanks for visiting our site!'
     * ]);
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.CommitRequest CommitRequest
     * @codingStandardsIgnoreEnd
     *
     * @param string $table The table to mutate.
     * @param array $data The row data to update.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type array $requestOptions Request options.
     *         For more information on available options, please see
     *         [RequestOptions](https://cloud.google.com/spanner/docs/reference/rest/v1/RequestOptions).
     *         Please note, if using the `priority` setting you may utilize the constants available
     *         on {@see \Google\Cloud\Spanner\V1\RequestOptions\Priority} to set a value.
     *         Please note, the `transactionTag` setting will be ignored as it is not supported for single-use
     *         transactions.
     *     @type array $headers Headers to be set with the request.
     *     @type array|RetrySettings $retrySettings Retry settings to be used with the request.
     *     @type int $timeoutMillis Timeout to be used with the request.
     *     @type array $transportOptions Transport options to be used with the request.
     * }
     * @return Timestamp The commit Timestamp.
     */
    public function update(string $table, array $data, array $options = []): Timestamp
    {
        return $this->updateBatch($table, [$data], $options);
    }

    /**
     * Update multiple rows.
     *
     * Only data which you wish to update need be included. The list of columns
     * must contain enough columns to allow Cloud Spanner to derive values for
     * all primary key columns in the row(s) to be modified.
     *
     * Mutations are committed in a single-use transaction.
     *
     * Example:
     * ```
     * $database->updateBatch('Posts', [
     *     [
     *         'ID' => 1337,
     *         'postContent' => 'Thanks for visiting our site!'
     *     ], [
     *         'ID' => 1338,
     *         'postContent' => 'A little bit about us!'
     *     ]
     * ]);
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.CommitRequest CommitRequest
     * @codingStandardsIgnoreEnd
     *
     * @param string $table The table to mutate.
     * @param array $dataSet The row data to update.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type array $requestOptions Request options.
     *         For more information on available options, please see
     *         [RequestOptions](https://cloud.google.com/spanner/docs/reference/rest/v1/RequestOptions).
     *         Please note, if using the `priority` setting you may utilize the constants available
     *         on {@see \Google\Cloud\Spanner\V1\RequestOptions\Priority} to set a value.
     *         Please note, the `transactionTag` setting will be ignored as it is not supported for single-use
     *         transactions.
     *     @type array $headers Headers to be set with the request.
     *     @type array|RetrySettings $retrySettings Retry settings to be used with the request.
     *     @type int $timeoutMillis Timeout to be used with the request.
     *     @type array $transportOptions Transport options to be used with the request.
     * }
     * @return Timestamp The commit Timestamp.
     */
    public function updateBatch(string $table, array $dataSet, array $options = []): Timestamp
    {
        $mutations = [];
        foreach ($dataSet as $data) {
            $mutations[] = $this->operation->mutation(Operation::OP_UPDATE, $table, $data);
        }

        return $this->commitInSingleUseTransaction($mutations, $options);
    }

    /**
     * Insert or update a row.
     *
     * If a row already exists (determined by comparing the Primary Key to
     * existing table data), the row will be updated. If not, it will be
     * created.
     *
     * Mutations are committed in a single-use transaction.
     *
     * Example:
     * ```
     * $database->insertOrUpdate('Posts', [
     *     'ID' => 1337,
     *     'postTitle' => 'Hello World!',
     *     'postContent' => 'Thanks for visiting our site!'
     * ]);
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.CommitRequest CommitRequest
     * @codingStandardsIgnoreEnd
     *
     * @param string $table The table to mutate.
     * @param array $data The row data to insert or update.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type array $requestOptions Request options.
     *         For more information on available options, please see
     *         [RequestOptions](https://cloud.google.com/spanner/docs/reference/rest/v1/RequestOptions).
     *         Please note, if using the `priority` setting you may utilize the constants available
     *         on {@see \Google\Cloud\Spanner\V1\RequestOptions\Priority} to set a value.
     *         Please note, the `transactionTag` setting will be ignored as it is not supported for single-use
     *         transactions.
     *     @type array $headers Headers to be set with the request.
     *     @type array|RetrySettings $retrySettings Retry settings to be used with the request.
     *     @type int $timeoutMillis Timeout to be used with the request.
     *     @type array $transportOptions Transport options to be used with the request.
     * }
     * @return Timestamp The commit Timestamp.
     */
    public function insertOrUpdate(string $table, array $data, array $options = []): Timestamp
    {
        return $this->insertOrUpdateBatch($table, [$data], $options);
    }

    /**
     * Insert or update multiple rows.
     *
     * If a row already exists (determined by comparing the Primary Key to
     * existing table data), the row will be updated. If not, it will be
     * created.
     *
     * Mutations are committed in a single-use transaction.
     *
     * Example:
     * ```
     * $database->insertOrUpdateBatch('Posts', [
     *     [
     *         'ID' => 1337,
     *         'postTitle' => 'Hello World!',
     *         'postContent' => 'Thanks for visiting our site!'
     *     ], [
     *         'ID' => 1338,
     *         'postTitle' => 'Our History',
     *         'postContent' => 'A little bit about us!'
     *     ]
     * ]);
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.CommitRequest CommitRequest
     * @codingStandardsIgnoreEnd
     *
     * @param string $table The table to mutate.
     * @param array $dataSet The row data to insert or update.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type array $requestOptions Request options.
     *         For more information on available options, please see
     *         [RequestOptions](https://cloud.google.com/spanner/docs/reference/rest/v1/RequestOptions).
     *         Please note, if using the `priority` setting you may utilize the constants available
     *         on {@see \Google\Cloud\Spanner\V1\RequestOptions\Priority} to set a value.
     *         Please note, the `transactionTag` setting will be ignored as it is not supported for single-use
     *         transactions.
     *     @type array $headers Headers to be set with the request.
     *     @type array|RetrySettings $retrySettings Retry settings to be used with the request.
     *     @type int $timeoutMillis Timeout to be used with the request.
     *     @type array $transportOptions Transport options to be used with the request.
     * }
     * @return Timestamp The commit Timestamp.
     */
    public function insertOrUpdateBatch(string $table, array $dataSet, array $options = []): Timestamp
    {
        $mutations = [];
        foreach ($dataSet as $data) {
            $mutations[] = $this->operation->mutation(Operation::OP_INSERT_OR_UPDATE, $table, $data);
        }

        return $this->commitInSingleUseTransaction($mutations, $options);
    }

    /**
     * Replace a row.
     *
     * Provide data for the entire row. Cloud Spanner will attempt to find a
     * record matching the Primary Key, and will replace the entire row. If a
     * matching row is not found, it will be inserted.
     *
     * Mutations are committed in a single-use transaction.
     *
     * Example:
     * ```
     * $database->replace('Posts', [
     *     'ID' => 1337,
     *     'postTitle' => 'Hello World!',
     *     'postContent' => 'Thanks for visiting our site!'
     * ]);
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.CommitRequest CommitRequest
     * @codingStandardsIgnoreEnd
     *
     * @param string $table The table to mutate.
     * @param array $data The row data to replace.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type array $requestOptions Request options.
     *         For more information on available options, please see
     *         [RequestOptions](https://cloud.google.com/spanner/docs/reference/rest/v1/RequestOptions).
     *         Please note, if using the `priority` setting you may utilize the constants available
     *         on {@see \Google\Cloud\Spanner\V1\RequestOptions\Priority} to set a value.
     *         Please note, the `transactionTag` setting will be ignored as it is not supported for single-use
     *         transactions.
     *     @type array $headers Headers to be set with the request.
     *     @type array|RetrySettings $retrySettings Retry settings to be used with the request.
     *     @type int $timeoutMillis Timeout to be used with the request.
     *     @type array $transportOptions Transport options to be used with the request.
     * }
     * @return Timestamp The commit Timestamp.
     */
    public function replace(string $table, array $data, array $options = []): Timestamp
    {
        return $this->replaceBatch($table, [$data], $options);
    }

    /**
     * Replace multiple rows.
     *
     * Provide data for the entire row. Cloud Spanner will attempt to find a
     * record matching the Primary Key, and will replace the entire row. If a
     * matching row is not found, it will be inserted.
     *
     * Mutations are committed in a single-use transaction.
     *
     * Example:
     * ```
     * $database->replaceBatch('Posts', [
     *     [
     *         'ID' => 1337,
     *         'postTitle' => 'Hello World!',
     *         'postContent' => 'Thanks for visiting our site!'
     *     ], [
     *         'ID' => 1338,
     *         'postTitle' => 'Our History',
     *         'postContent' => 'A little bit about us!'
     *     ]
     * ]);
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.CommitRequest CommitRequest
     * @codingStandardsIgnoreEnd
     *
     * @param string $table The table to mutate.
     * @param array $dataSet The row data to replace.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type array $requestOptions Request options.
     *         For more information on available options, please see
     *         [RequestOptions](https://cloud.google.com/spanner/docs/reference/rest/v1/RequestOptions).
     *         Please note, if using the `priority` setting you may utilize the constants available
     *         on {@see \Google\Cloud\Spanner\V1\RequestOptions\Priority} to set a value.
     *         Please note, the `transactionTag` setting will be ignored as it is not supported for single-use
     *         transactions.
     *     @type array $headers Headers to be set with the request.
     *     @type array|RetrySettings $retrySettings Retry settings to be used with the request.
     *     @type int $timeoutMillis Timeout to be used with the request.
     *     @type array $transportOptions Transport options to be used with the request.
     * }
     * @return Timestamp The commit Timestamp.
     */
    public function replaceBatch(string $table, array $dataSet, array $options = []): Timestamp
    {
        $mutations = [];
        foreach ($dataSet as $data) {
            $mutations[] = $this->operation->mutation(Operation::OP_REPLACE, $table, $data);
        }

        return $this->commitInSingleUseTransaction($mutations, $options);
    }

    /**
     * Delete one or more rows.
     *
     * Mutations are committed in a single-use transaction.
     *
     * Since this method does not feature replay protection, it may attempt to
     * apply mutations more than once; if the mutations are not idempotent, this
     * may lead to a failure being reported when the mutation was previously
     * applied.
     *
     * Example:
     * ```
     * $keySet = new KeySet([
     *     'keys' => [
     *         1337, 1338
     *     ]
     * ]);
     *
     * $database->delete('Posts', $keySet);
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.CommitRequest CommitRequest
     * @codingStandardsIgnoreEnd
     *
     * @param string $table The table to mutate.
     * @param KeySet $keySet The KeySet to identify rows to delete.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type array $requestOptions Request options.
     *         For more information on available options, please see
     *         [RequestOptions](https://cloud.google.com/spanner/docs/reference/rest/v1/RequestOptions).
     *         Please note, if using the `priority` setting you may utilize the constants available
     *         on {@see \Google\Cloud\Spanner\V1\RequestOptions\Priority} to set a value.
     *         Please note, the `transactionTag` setting will be ignored as it is not supported for single-use
     *         transactions.
     *     @type array $headers Headers to be set with the request.
     *     @type array|RetrySettings $retrySettings Retry settings to be used with the request.
     *     @type int $timeoutMillis Timeout to be used with the request.
     *     @type array $transportOptions Transport options to be used with the request.
     * }
     * @return Timestamp The commit Timestamp.
     */
    public function delete(string $table, KeySet $keySet, array $options = []): Timestamp
    {
        $mutations = [$this->operation->deleteMutation($table, $keySet)];

        return $this->commitInSingleUseTransaction($mutations, $options);
    }

    /**
     * Send a message to a Spanner Queue.
     *
     * Mutations are committed in a single-use transaction.
     *
     * Since this method does not feature replay protection, it may attempt to
     * apply mutations more than once; if the mutations are not idempotent, this
     * may lead to a failure being reported when the mutation was previously
     * applied.
     *
     * Example:
     * ```
     * $database->send('TestQueue', [2], 'Hello, Queues!');
     * ```
     *
     * ```
     * // Schedule a message for future delivery.
     * use Google\Cloud\Spanner\Timestamp;
     *
     * $database->send('TestQueue', [2], 'Hello Again!', [
     *     'deliverTime' => new Timestamp(new DateTimeImmutable('+10 minutes'))
     * ]);
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.CommitRequest CommitRequest
     * @codingStandardsIgnoreEnd
     *
     * @param string $queue The queue to which the message will be sent.
     * @param array $key The primary key values of the message to be sent,
     *        ordered to match the queue's `PRIMARY KEY` clause.
     * @param mixed $payload The payload of the message (e.g. string,
     *        {@see \Google\Cloud\Spanner\Bytes},
     *        {@see \Google\Cloud\Spanner\Proto}, or JSON string).
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type Timestamp|DateTimeInterface|null $deliverTime The time at which
     *           Spanner will begin attempting to deliver the message. If not
     *           set, Spanner will deliver the message immediately.
     *     @type array $requestOptions Request options.
     *         For more information on available options, please see
     *         [RequestOptions](https://cloud.google.com/spanner/docs/reference/rest/v1/RequestOptions).
     *         Please note, if using the `priority` setting you may utilize the constants available
     *         on {@see \Google\Cloud\Spanner\V1\RequestOptions\Priority} to set a value.
     *         Please note, the `transactionTag` setting will be ignored as it is not supported for single-use
     *         transactions.
     *     @type array $headers Headers to be set with the request.
     *     @type array|RetrySettings $retrySettings Retry settings to be used with the request.
     *     @type int $timeoutMillis Timeout to use for this call.
     *     @type array $transportOptions Transport options to be used with the request.
     * }
     * @return Timestamp The commit Timestamp.
     * @throws InvalidArgumentException If `$queue` or `$key` is empty, or
     *         `deliverTime` is invalid.
     * @throws LogicException If an unexpected option is provided.
     */
    public function send(string $queue, array $key, mixed $payload, array $options = []): Timestamp
    {
        [$sendOptions, $commitOptions, $callOptions] = $this->optionsValidator->validateOptions(
            $options,
            ['deliverTime'],
            ['requestOptions', 'maxCommitDelay', 'routingHint'],
            CallOptions::class
        );

        $mutations = [$this->operation->sendMutation($queue, $key, $payload, $sendOptions)];

        return $this->commitInSingleUseTransaction($mutations, $commitOptions + $callOptions);
    }

    /**
     * Acknowledge a message in a Spanner Queue.
     *
     * Mutations are committed in a single-use transaction.
     *
     * Since this method does not feature replay protection, it may attempt to
     * apply mutations more than once; if the mutations are not idempotent, this
     * may lead to a failure being reported when the mutation was previously
     * applied.
     *
     * Example:
     * ```
     * $database->ack('TestQueue', [2]);
     * ```
     *
     * ```
     * // Acknowledge a message even if it does not exist or was already acked.
     * $database->ack('TestQueue', [2], [
     *     'ignoreNotFound' => true
     * ]);
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.CommitRequest CommitRequest
     * @codingStandardsIgnoreEnd
     *
     * @param string $queue The queue where the message to be acked is stored.
     * @param array $key The primary key values of the message to be acked,
     *        ordered to match the queue's `PRIMARY KEY` clause.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type bool $ignoreNotFound If true, the ack will succeed even if the
     *           message does not exist. **Defaults to** `false`.
     *     @type array $requestOptions Request options.
     *         For more information on available options, please see
     *         [RequestOptions](https://cloud.google.com/spanner/docs/reference/rest/v1/RequestOptions).
     *         Please note, if using the `priority` setting you may utilize the constants available
     *         on {@see \Google\Cloud\Spanner\V1\RequestOptions\Priority} to set a value.
     *         Please note, the `transactionTag` setting will be ignored as it is not supported for single-use
     *         transactions.
     *     @type array $headers Headers to be set with the request.
     *     @type array|RetrySettings $retrySettings Retry settings to be used with the request.
     *     @type int $timeoutMillis Timeout to use for this call.
     *     @type array $transportOptions Transport options to be used with the request.
     * }
     * @return Timestamp The commit Timestamp.
     * @throws InvalidArgumentException If `$queue` or `$key` is empty, or
     *         `ignoreNotFound` is not a boolean.
     * @throws LogicException If an unexpected option is provided.
     */
    public function ack(string $queue, array $key, array $options = []): Timestamp
    {
        [$ackOptions, $commitOptions, $callOptions] = $this->optionsValidator->validateOptions(
            $options,
            ['ignoreNotFound'],
            ['requestOptions', 'maxCommitDelay', 'routingHint'],
            CallOptions::class
        );

        $mutations = [$this->operation->ackMutation($queue, $key, $ackOptions)];

        return $this->commitInSingleUseTransaction($mutations, $commitOptions + $callOptions);
    }

    /**
     * Run a query.
     *
     * Google Cloud PHP will infer parameter types for all primitive types and
     * all values implementing {@see \Google\Cloud\Spanner\ValueInterface}, with
     * the exception of `null`. Non-associative arrays will be interpreted as
     * a Spanner ARRAY type, and must contain only a single type of value.
     * Associative arrays or values of type {@see \Google\Cloud\Spanner\StructValue}
     * will be interpreted as Spanner STRUCT type. Structs MUST always explicitly
     * define their field types.
     *
     * In any case where the value of a parameter may be `null`, you MUST
     * explicitly define the parameter's type.
     *
     * With the exception of arrays and structs, types are defined using a type
     * constant defined on {@see \Google\Cloud\Spanner\Database}. Examples include
     * but are not limited to `Database::TYPE_STRING` and `Database::TYPE_INT64`.
     *
     * Arrays, when explicitly typing, should use an instance of
     * {@see \Google\Cloud\Spanner\ArrayType} to declare their type and the types
     * of any values contained within the array elements.
     *
     * Structs must always declare their type using an instance of
     * {@see \Google\Cloud\Spanner\StructType}. Struct values may be expressed as
     * an associative array, however if the struct contains any unnamed fields,
     * or any fields with duplicate names, the struct must be expressed using an
     * instance of {@see \Google\Cloud\Spanner\StructValue}. Struct value types
     * may be inferred with the same caveats as top-level parameters (in other
     * words, so long as they are not nullable and do not contain nested structs).
     *
     * Example:
     * ```
     * $result = $database->execute('SELECT * FROM Posts WHERE ID = @postId', [
     *     'parameters' => [
     *         'postId' => 1337
     *     ]
     * ]);
     *
     * $firstRow = $result->rows()->current();
     * ```
     *
     * ```
     * // Parameters which may be null must include an expected parameter type.
     * use Google\Cloud\Spanner\Database;
     * use Google\Cloud\Spanner\Timestamp;
     *
     * $values = [
     *     new Timestamp(new \DateTimeImmutable),
     *     null
     * ];
     *
     * $result = $database->execute('SELECT @timestamp as timestamp', [
     *     'parameters' => [
     *         'timestamp' => array_rand($values)
     *     ],
     *     'types' => [
     *         'timestamp' => Database::TYPE_TIMESTAMP
     *     ]
     * ]);
     *
     * $timestamp = $result->rows()->current()['timestamp'];
     * ```
     *
     * ```
     * // Array parameters which may be null or empty must include the array value type.
     * use Google\Cloud\Spanner\ArrayType;
     * use Google\Cloud\Spanner\Database;
     *
     * $result = $database->execute('SELECT @emptyArrayOfIntegers as numbers', [
     *     'parameters' => [
     *         'emptyArrayOfIntegers' => []
     *     ],
     *     'types' => [
     *         'emptyArrayOfIntegers' => new ArrayType(Database::TYPE_INT64)
     *     ]
     * ]);
     *
     * $row = $result->rows()->current();
     * $emptyArray = $row['numbers'];
     * ```
     *
     * ```
     * // Struct parameters provide a type definition. Fields within a Struct may
     * // be inferred following the same rules as top-level parameters. Any
     * // nested structs must be an instance of `Google\Cloud\Spanner\StructType`,
     * // and any values which could be of type `null` must explicitly specify
     * // their type.
     * use Google\Cloud\Spanner\Database;
     * use Google\Cloud\Spanner\StructType;
     *
     * $result = $database->execute('SELECT @userStruct.firstName, @userStruct.lastName', [
     *     'parameters' => [
     *         'userStruct' => [
     *             'firstName' => 'John',
     *             'lastName' => 'Testuser'
     *         ]
     *     ],
     *     'types' => [
     *         'userStruct' => (new StructType())
     *             ->add('firstName', Database::TYPE_STRING)
     *             ->add('lastName', Database::TYPE_STRING)
     *     ]
     * ]);
     *
     * $row = $result->rows()->current();
     * $fullName = $row['firstName'] . ' ' . $row['lastName']; // `John Testuser`
     * ```
     *
     * ```
     * // If a struct contains unnamed fields, or multiple fields with the same
     * // name, it must be defined using {@see \Google\Cloud\Spanner\StructValue}.
     * use Google\Cloud\Spanner\Database;
     * use Google\Cloud\Spanner\Result;
     * use Google\Cloud\Spanner\StructValue;
     * use Google\Cloud\Spanner\StructType;
     *
     * $res = $database->execute('SELECT * FROM UNNEST(ARRAY(SELECT @structParam))', [
     *     'parameters' => [
     *         'structParam' => (new StructValue)
     *             ->add('foo', 'bar')
     *             ->add('foo', 2)
     *             ->addUnnamed('this field is unnamed')
     *     ],
     *     'types' => [
     *         'structParam' => (new StructType)
     *             ->add('foo', Database::TYPE_STRING)
     *             ->add('foo', Database::TYPE_INT64)
     *             ->addUnnamed(Database::TYPE_STRING)
     *     ]
     * ])->rows(Result::RETURN_NAME_VALUE_PAIR)->current();
     *
     * echo $res[0]['name'] . ': ' . $res[0]['value'] . PHP_EOL; // "foo: bar"
     * echo $res[1]['name'] . ': ' . $res[1]['value'] . PHP_EOL; // "foo: 2"
     * echo $res[2]['name'] . ': ' . $res[2]['value'] . PHP_EOL; // "2: this field is unnamed"
     * ```
     *
     * ```
     * // Execute a read and return a new Snapshot for further reads.
     * use Google\Cloud\Spanner\Database;
     *
     * $result = $database->execute('SELECT * FROM Posts WHERE ID = @postId', [
     *     'parameters' => [
     *         'postId' => 1337
     *     ],
     *     'begin' => true,
     *     'transactionType' => Database::CONTEXT_READ
     * ]);
     *
     * $result->rows()->current();
     *
     * $snapshot = $result->snapshot();
     * ```
     *
     * ```
     * // Execute a read and return a new Transaction for further reads and writes.
     * use Google\Cloud\Spanner\Database;
     *
     * $result = $database->execute('SELECT * FROM Posts WHERE ID = @postId', [
     *     'parameters' => [
     *         'postId' => 1337
     *     ],
     *     'begin' => true,
     *     'transactionType' => Database::CONTEXT_READWRITE
     * ]);
     *
     * $result->rows()->current();
     *
     * $transaction = $result->transaction();
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.ExecuteSqlRequest ExecuteSqlRequest
     * @codingStandardsIgnoreEnd
     *
     * @codingStandardsIgnoreStart
     * @param string $sql The query string to execute.
     * @param array $options [optional] {
     *     Configuration Options.
     *     See {@see V1\TransactionOptions\PBReadOnly} for detailed description of
     *     available transaction options. Please note that only one of
     *     `$strong`, `$minReadTimestamp`, `$maxStaleness`, `$readTimestamp` or
     *     `$exactStaleness` may be set in a request.
     *
     *     @type array $parameters A key/value array of Query Parameters, where
     *           the key is represented in the query string prefixed by a `@`
     *           symbol.
     *     @type array $types A key/value array of Query Parameter types.
     *           Generally, Google Cloud PHP can infer types. Explicit type
     *           declarations are required in the case of struct parameters,
     *           or when a null value exists as a parameter.
     *           Accepted values for primitive types are defined as constants on
     *           {@see \Google\Cloud\Spanner\Database}, and are as follows:
     *           `Database::TYPE_BOOL`, `Database::TYPE_INT64`,
     *           `Database::TYPE_FLOAT64`, `Database::TYPE_TIMESTAMP`,
     *           `Database::TYPE_DATE`, `Database::TYPE_STRING`,
     *           `Database::TYPE_BYTES`. If the value is an array, use
     *           {@see \Google\Cloud\Spanner\ArrayType} to declare the array
     *           parameter types. Likewise, for structs, use
     *           {@see \Google\Cloud\Spanner\StructType}.
     *     @type bool $returnReadTimestamp If true, the Cloud Spanner-selected
     *           read timestamp is included in the Transaction message that
     *           describes the transaction.
     *     @type bool $strong Read at a timestamp where all previously committed
     *           transactions are visible.
     *     @type Timestamp $minReadTimestamp Execute reads at a timestamp >= the
     *           given timestamp. Only available in single-use transactions.
     *     @type Duration $maxStaleness Read data at a timestamp >= NOW - the
     *           given timestamp. Only available in single-use transactions.
     *     @type Timestamp $readTimestamp Executes all reads at the given
     *           timestamp.
     *     @type Duration $exactStaleness Represents a number of seconds. Executes
     *           all reads at a timestamp that is $exactStaleness old.
     *     @type bool|array $begin If true, will begin a new transaction. If a
     *           read/write transaction is desired, set the value of
     *           $transactionType. If a transaction or snapshot is created, it
     *           will be returned as `$result->transaction()` or
     *           `$result->snapshot()`. If $begin is an array,
     *           see {@see TransactionOptions}. **Defaults to** `false`.
     *     @type string $transactionType One of `Database::CONTEXT_READ`
     *           or `Database::CONTEXT_READWRITE`. If read/write is
     *           chosen, any snapshot options will be disregarded. If `$begin`
     *           is false, transaction type MUST be `Database::CONTEXT_READ`.
     *           **Defaults to** `Database::CONTEXT_READ`.
     *           Session labels may be applied using the `labels` key.
     *     @type array $queryOptions Query optimizer configuration.
     *     @type string $queryOptions.optimizerVersion An option to control the
     *           selection of optimizer version. This parameter allows
     *           individual queries to pick different query optimizer versions.
     *           Specifying "latest" as a value instructs Cloud Spanner to use
     *           the latest supported query optimizer version. If not specified,
     *           Cloud Spanner uses optimizer version set at the client level
     *           options or set by the `SPANNER_OPTIMIZER_VERSION` environment
     *           variable. Any other positive integer (from the list of supported
     *           optimizer versions) overrides the default optimizer version for
     *           query execution. Executing a SQL statement with an invalid
     *           optimizer version will fail with a syntax error
     *           (`INVALID_ARGUMENT`) status.
     *     @type array $requestOptions Request options.
     *           For more information on available options, please see
     *           [RequestOptions](https://cloud.google.com/spanner/docs/reference/rest/v1/RequestOptions).
     *           Please note, if using the `priority` setting you may utilize the constants available
     *           on {@see \Google\Cloud\Spanner\V1\RequestOptions\Priority} to set a value.
     *           Please note, the `transactionTag` setting will be ignored as it is not supported for read-only
     *           transactions.
     *     @type array $headers Headers to be set with the request.
     *     @type array|RetrySettings $retrySettings Retry settings to be used with the request.
     *     @type int $timeoutMillis Timeout in milliseconds to be used for the API request.
     *     @type array $transportOptions Transport options to be used with the request.
     *           For more information on available call options, please see
     *           [CallOptions](https://docs.cloud.google.com/php/docs/reference/gax/latest/Options.CallOptions).
     *     @type array $directedReadOptions Directed read options.
     *           {@see \Google\Cloud\Spanner\V1\DirectedReadOptions}
     *           If using the `replicaSelection::type` setting, utilize the constants available in
     *           {@see \Google\Cloud\Spanner\V1\DirectedReadOptions\ReplicaSelection\Type} to set a value.
     * }
     * @codingStandardsIgnoreEnd
     * @return Result
     */
    public function execute($sql, array $options = []): Result
    {
        if (isset($options['transaction']['readWrite'])) {
            $options['transaction']['begin']['isolationLevel'] ??= $this->isolationLevel;
        }

        [$txnOptions, $txnContext] = $this->transactionOptionsBuilder->transactionSelector($options);
        $directedReadOptions = $this->transactionOptionsBuilder->configureDirectedReadOptions(
            ['transaction' => $txnOptions] + $options,
            $this->directedReadOptions,
        );

        $session = $options['session'] ?? $this->session;
        $executeOptions = $this->optionsValidator->stripUnknownOptions(
            $options,
            ['parameters', 'types'],
            CallOptions::class,
            ExecuteSqlRequest::class
        );
        $executeOptions['transaction'] = $txnOptions;
        $executeOptions['transactionContext'] = $txnContext;
        $executeOptions['directedReadOptions'] = $directedReadOptions;
        $executeOptions['route-to-leader'] = $txnContext === Database::CONTEXT_READWRITE;

        return $this->operation->execute($session, $sql, $executeOptions);
    }

    /**
     * Create a new {@see \Google\Cloud\Spanner\MutationGroup} object.
     *
     * @return MutationGroup
     */
    public function mutationGroup(): MutationGroup
    {
        return new MutationGroup($this->returnInt64AsObject);
    }

    /**
     * Batches the supplied mutation groups in a collection of efficient
     * transactions. All mutations in a group are committed atomically. However,
     * mutations across groups can be committed non-atomically in an unspecified
     * order and thus, they must be independent of each other. Partial failure is
     * possible, i.e., some groups may have been committed successfully, while
     * some may have failed. The results of individual batches are streamed into
     * the response as the batches are applied.
     *
     * BatchWrite requests are not replay protected, meaning that each mutation
     * group may be applied more than once. Replays of non-idempotent mutations
     * may have undesirable effects. For example, replays of an insert mutation
     * may produce an already exists error or if you use generated or commit
     * timestamp-based keys, it may result in additional rows being added to the
     * mutation's table. We recommend structuring your mutation groups to be
     * idempotent to avoid this issue.
     *
     * Sample code:
     * ```
     * ```
     *
     * @param array<MutationGroup> $mutationGroups Required. The groups of mutations to be applied.
     * @param array           $options   {
     *     Optional.
     *
     *     @type array $requestOptions
     *           Common options for this request.
     *     @type bool $excludeTxnFromChangeStreams
     *           Optional. When `exclude_txn_from_change_streams` is set to `true`:
     *           * Mutations from all transactions in this batch write operation will not
     *           be recorded in change streams with DDL option `allow_txn_exclusion=true`
     *           that are tracking columns modified by these transactions.
     *           * Mutations from all transactions in this batch write operation will be
     *           recorded in change streams with DDL option `allow_txn_exclusion=false or
     *           not set` that are tracking columns modified by these transactions.
     *
     *           When `exclude_txn_from_change_streams` is set to `false` or not set,
     *           mutations from all transactions in this batch write operation will be
     *           recorded in all change streams that are tracking columns modified by these
     *           transactions.
     * }
     *
     * @return Generator {@see \Google\Cloud\Spanner\V1\BatchWriteResponse}
     *
     * @throws ApiException if the remote call fails
     */
    public function batchWrite(array $mutationGroups, array $options = []): Generator
    {
        if ($this->isRunningTransaction) {
            throw new BadMethodCallException('Nested transactions are not supported by this client.');
        }
        // Prevent nested transactions.
        $this->isRunningTransaction = true;

        try {
            $options += [
                'session' => $this->session->name(),
                'mutationGroups' => $mutationGroups
            ];

            /**
             * @var BatchWriteRequest $batchWrite
             * @var array $callOptions
             */
            [$batchWrite, $callOptions] = $this->validateOptions(
                $options,
                new BatchWriteRequest(),
                CallOptions::class
            );

            $response = $this->spannerClient->batchWrite($batchWrite, $callOptions + [
                'resource-prefix' => $this->name,
                'route-to-leader' => $this->routeToLeader,
            ]);
            return $this->handleResponse($response);
        } finally {
            $this->isRunningTransaction = false;
        }
    }

    /**
     * Execute a partitioned DML update.
     *
     * Returns the lower bound of rows modified by the DML statement.
     *
     * **PLEASE NOTE** Most use cases for DML are better served by using
     * {@see \Google\Cloud\Spanner\Transaction::executeUpdate()}. Please read and
     * understand the documentation for partitioned DML before implementing it
     * in your application.
     *
     * Data Manipulation Language (DML) allows you to execute statements which
     * modify the state of the database (i.e. inserting, updating or deleting
     * rows).
     *
     * To execute a SELECT statement, use
     * {@see \Google\Cloud\Spanner\Database::execute()}.
     *
     * The method will block until the update is complete. Running a DML
     * statement with this method does not offer exactly once semantics, and
     * therefore the DML statement should be idempotent. The DML statement must
     * be fully-partitionable. Specifically, the statement must be expressible
     * as the union of many statements which each access only a single row of
     * the table. Partitioned DML partitions the key space and runs the DML
     * statement over each partition in parallel using separate, internal
     * transactions that commit independently.
     *
     * Partitioned DML is good fit for large, database-wide, operations that are
     * idempotent. Partitioned DML enables large-scale changes without running
     * into transaction size limits or accidentally locking the entire table in
     * one large transaction. Smaller scoped statements, such as an OLTP
     * workload, should prefer using
     * {@see \Google\Cloud\Spanner\Transaction::executeUpdate()}.
     *
     * * The DML statement must be fully-partitionable. Specifically, the
     *   statement must be expressible as the union of many statements which
     *   each access only a single row of the table.
     * * The statement is not applied atomically to all rows of the table.
     *   Rather, the statement is applied atomically to partitions of the table,
     *   in independent internal transactions. Secondary index rows are updated
     *   atomically with the base table rows.
     * * Partitioned DML does not guarantee exactly-once execution semantics
     *   against a partition. The statement will be applied at least once to
     *   each partition. It is strongly recommended that the DML statement
     *   should be idempotent to avoid unexpected results. For instance, it is
     *   potentially dangerous to run a statement such as
     *   `UPDATE table SET column = column + 1` as it could be run multiple
     *   times against some rows.
     * * The partitions are committed automatically - there is no support for
     *   Commit or Rollback. If the call returns an error, or if the client
     *   issuing the DML statement dies, it is possible that some rows had the
     *   statement executed on them successfully. It is also possible that the
     *   statement was never executed against other rows.
     * * If any error is encountered during the execution of the partitioned
     *   DML operation (for instance, a UNIQUE INDEX violation, division by
     *   zero, or a value that cannot be stored due to schema constraints), then
     *   the operation is stopped at that point and an error is returned. It is
     *   possible that at this point, some partitions have been committed (or
     *   even committed multiple times), and other partitions have not been run
     *   at all.
     *
     * Given the above, Partitioned DML is good fit for large, database-wide,
     * operations that are idempotent, such as deleting old rows from a very
     * large table.
     *
     * Please refer to the TransactionOptions documentation referenced below in
     * order to fully understand the semantics and intended use case for
     * partitioned DML updates.
     *
     * Example:
     * ```
     * use Google\Cloud\Spanner\Date;
     *
     * $deactivatedUserCount = $database->executePartitionedUpdate(
     *     'UPDATE Users u SET u.activeSubscription = false, u.subscriptionEndDate = @date ' .
     *     'WHERE TIMESTAMP_DIFF(CURRENT_TIMESTAMP(), u.lastBillDate, DAY) > 365',
     *     [
     *         'parameters' => [
     *             'date' => new Date(new \DateTime)
     *         ]
     *     ]
     * );
     * ```
     *
     * @codingStandardsIgnoreStart
     * @see https://cloud.google.com/spanner/docs/reference/rpc/google.spanner.v1#google.spanner.v1.TransactionOptions TransactionOptions
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.ExecuteSqlRequest ExecuteSqlRequest
     * @codingStandardsIgnoreEnd
     *
     * @param string $statement The DML statement to execute.
     * @param array $options [optional] {
     *     Configuration Options.
     *
     *     @type array $parameters A key/value array of Query Parameters, where
     *           the key is represented in the statement prefixed by a `@`
     *           symbol.
     *     @type array $types A key/value array of Query Parameter types.
     *           Generally, Google Cloud PHP can infer types. Explicit type
     *           declarations are required in the case of struct parameters,
     *           or when a null value exists as a parameter.
     *           Accepted values for primitive types are defined as constants on
     *           {@see \Google\Cloud\Spanner\Database}, and are as follows:
     *           `Database::TYPE_BOOL`, `Database::TYPE_INT64`,
     *           `Database::TYPE_FLOAT64`, `Database::TYPE_TIMESTAMP`,
     *           `Database::TYPE_DATE`, `Database::TYPE_STRING`,
     *           `Database::TYPE_BYTES`. If the value is an array, use
     *           {@see \Google\Cloud\Spanner\ArrayType} to declare the array
     *           parameter types. Likewise, for structs, use
     *           {@see \Google\Cloud\Spanner\StructType}.
     *     @type array $requestOptions Request options.
     *           For more information on available options, please see
     *           [RequestOptions](https://cloud.google.com/spanner/docs/reference/rest/v1/RequestOptions).
     *           Please note, if using the `priority` setting you may utilize the constants available
     *           on {@see \Google\Cloud\Spanner\V1\RequestOptions\Priority} to set a value.
     *           Please note, the `transactionTag` setting will be ignored as it is not supported for partitioned DML.
     *     @type array $transactionOptions Transaction options.
     *           {@see V1\TransactionOptions}
     * }
     * @return int The number of rows modified.
     * @throws ValidationException
     */
    public function executePartitionedUpdate($statement, array $options = []): int
    {
        if (isset($options['transactionOptions']['isolationLevel'])) {
            throw new ValidationException('Partitioned DML cannot be configured with an isolation level');
        }

        $beginTransactionOptions = [
            'transactionOptions' => [
                'partitionedDml' => [],
            ]
        ];

        unset($options['requestOptions']['transactionTag']);
        if (isset($options['transactionOptions']['excludeTxnFromChangeStreams'])) {
            $beginTransactionOptions['transactionOptions']['excludeTxnFromChangeStreams'] =
                $options['transactionOptions']['excludeTxnFromChangeStreams'];
            unset($options['transactionOptions']);
        }

        $transaction = $this->operation->transaction($this->session, $beginTransactionOptions);

        $options['statsItem'] = 'rowCountLowerBound';
        $options['route-to-leader'] = true;

        return $this->operation->executeUpdate($this->session, $transaction, $statement, $options);
    }

    /**
     * Lookup rows in a table.
     *
     * Example:
     * ```
     * use Google\Cloud\Spanner\KeySet;
     *
     * $keySet = new KeySet([
     *     'keys' => [1337]
     * ]);
     *
     * $columns = ['ID', 'title', 'content'];
     *
     * $result = $database->read('Posts', $keySet, $columns);
     *
     * $firstRow = $result->rows()->current();
     * ```
     *
     * ```
     * // Execute a read and return a new Snapshot for further reads.
     * use Google\Cloud\Spanner\Database;
     * use Google\Cloud\Spanner\KeySet;
     *
     * $keySet = new KeySet([
     *     'keys' => [1337]
     * ]);
     *
     * $columns = ['ID', 'title', 'content'];
     *
     * $result = $database->read('Posts', $keySet, $columns, [
     *     'begin' => true,
     *     'transactionType' => Database::CONTEXT_READ
     * ]);
     *
     * $result->rows()->current();
     *
     * $snapshot = $result->snapshot();
     * ```
     *
     * ```
     * // Execute a read and return a new Transaction for further reads and writes.
     * use Google\Cloud\Spanner\Database;
     * use Google\Cloud\Spanner\KeySet;
     *
     * $keySet = new KeySet([
     *     'keys' => [1337]
     * ]);
     *
     * $columns = ['ID', 'title', 'content'];
     *
     * $result = $database->read('Posts', $keySet, $columns, [
     *     'begin' => true,
     *     'transactionType' => Database::CONTEXT_READWRITE
     * ]);
     *
     * $result->rows()->current();
     *
     * $transaction = $result->transaction();
     * ```
     *
     * @see https://cloud.google.com/spanner/reference/rpc/google.spanner.v1#google.spanner.v1.ReadRequest ReadRequest
     *
     * @codingStandardsIgnoreStart
     * @param string $table The table name.
     * @param KeySet $keySet The KeySet to select rows.
     * @param array $columns A list of column names to return.
     * @param array $options [optional] {
     *     Configuration Options.
     *
     *     See [TransactionOptions](https://cloud.google.com/spanner/docs/reference/rpc/google.spanner.v1#google.spanner.v1.TransactionOptions)
     *     for detailed description of available transaction options.
     *
     *     Please note that only one of `$strong`, `$minReadTimestamp`,
     *     `$maxStaleness`, `$readTimestamp` or `$exactStaleness` may be set in
     *     a request.
     *
     *     @type string $index The name of an index on the table.
     *     @type int $limit The number of results to return.
     *     @type bool $returnReadTimestamp If true, the Cloud Spanner-selected
     *           read timestamp is included in the Transaction message that
     *           describes the transaction.
     *     @type bool $strong Read at a timestamp where all previously committed
     *           transactions are visible.
     *     @type Timestamp $minReadTimestamp Execute reads at a timestamp >= the
     *           given timestamp. Only available in single-use transactions.
     *     @type Duration $maxStaleness Read data at a timestamp >= NOW - the
     *           given timestamp. Only available in single-use transactions.
     *     @type Timestamp $readTimestamp Executes all reads at the given
     *           timestamp.
     *     @type Duration $exactStaleness Represents a number of seconds. Executes
     *           all reads at a timestamp that is $exactStaleness old.
     *     @type bool $begin If true, will begin a new transaction. If a
     *           read/write transaction is desired, set the value of
     *           $transactionType. If a transaction or snapshot is created, it
     *           will be returned as `$result->transaction()` or
     *           `$result->snapshot()`. **Defaults to** `false`.
     *     @type string $transactionType One of `Database::CONTEXT_READ`
     *           or `Database::CONTEXT_READWRITE`. If read/write is
     *           chosen, any snapshot options will be disregarded. If `$begin`
     *           is false, transaction type MUST be `Database::CONTEXT_READ`.
     *           **Defaults to** `Database::CONTEXT_READ`.
     *           Session labels may be applied using the `labels` key.
     *     @type array $requestOptions Request options.
     *           For more information on available options, please see
     *           [RequestOptions](https://cloud.google.com/spanner/docs/reference/rest/v1/RequestOptions).
     *           Please note, if using the `priority` setting you may utilize the constants available
     *           on {@see \Google\Cloud\Spanner\V1\RequestOptions\Priority} to set a value.
     *           Please note, the `transactionTag` setting will be ignored as it is not supported for read-only transactions.
     *     @type array $headers Headers to be set with the request.
     *     @type array|RetrySettings $retrySettings Retry settings to be used with the request.
     *     @type int $timeoutMillis Timeout in milliseconds to be used for the API request.
     *     @type array $transportOptions Transport options to be used with the request.
     *           For more information on available call options, please see
     *           [CallOptions](https://docs.cloud.google.com/php/docs/reference/gax/latest/Options.CallOptions).
     *     @type array $directedReadOptions Directed read options.
     *           {@see \Google\Cloud\Spanner\V1\DirectedReadOptions}
     *           If using the `replicaSelection::type` setting, utilize the constants available in
     *           {@see \Google\Cloud\Spanner\V1\DirectedReadOptions\ReplicaSelection\Type} to set a value.
     *     @type int $orderBy Set the OrderBy option for the ReadRequest.
     *           {@see \Google\Cloud\Spanner\V1\ReadRequest} and {@see \Google\Cloud\Spanner\V1\ReadRequest\OrderBy}
     *           for more information and available options.
     *     @type int $lockHint Set the LockHint option for the ReadRequest. Only available when transactionType is read/write.
     *           {@see \Google\Cloud\Spanner\V1\ReadRequest} and {@see \Google\Cloud\Spanner\V1\ReadRequest\LockHint}
     *           for more information and available options.
     * }
     * @codingStandardsIgnoreEnd
     * @return Result
     */
    public function read($table, KeySet $keySet, array $columns, array $options = []): Result
    {
        [$txnOptions, $txnContext] = $this->transactionOptionsBuilder->transactionSelector($options);

        $readOptions = $this->optionsValidator->stripUnknownOptions(
            $options,
            CallOptions::class,
            ReadRequest::class
        );
        $readOptions['transactionContext'] = $txnContext;
        $readOptions['directedReadOptions'] = $this->transactionOptionsBuilder->configureDirectedReadOptions(
            ['transaction' => $txnOptions] + $readOptions,
            $this->directedReadOptions
        );
        $readOptions['transaction'] = $txnOptions;

        $readOptions['route-to-leader'] = $txnContext === Database::CONTEXT_READ;
        return $this->operation->read($this->session, $table, $keySet, $columns, $readOptions);
    }

    /**
     * Retrieves the database's identity.
     *
     * @access private
     * @return array
     */
    public function identity(): array
    {
        $databaseParts = explode('/', $this->name);
        $instanceParts = explode('/', $this->instance->name());

        return [
            'projectId' => $this->projectId,
            'database' => end($databaseParts),
            'instance' => end($instanceParts),
        ];
    }

    /**
     * Lists backup operations.
     *
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type int $pageSize
     *          The maximum number of resources contained in the underlying API
     *          response. The API may return fewer values in a page, even if
     *          there are additional values to be retrieved.
     *     @type int $resultLimit Limit the number of results returned in total.
     *           **Defaults to** `0` (return all results).
     *     @type string $pageToken
     *          A page token is used to specify a page of values to be returned.
     *          If no page token is specified (the default), the first page
     *          of values will be returned. Any page token used here must have
     *          been generated by a previous call to the API.
     * }
     *
     * @return ItemIterator<LongRunningOperation>
     */
    public function backupOperations(array $options = []): ItemIterator
    {
        /**
         * @var ListBackupOperationsRequest $listBackupOperations
         * @var array $callOptions
         */
        [$listBackupOperations, $callOptions] = $this->validateOptions(
            $options,
            new ListBackupOperationsRequest(),
            CallOptions::class
        );
        $listBackupOperations->setParent($this->instance->name());

        return $this->buildLongRunningIterator(
            [$this->databaseAdminClient, 'listBackupOperations'],
            $listBackupOperations,
            $callOptions +  ['resource-prefix' => $this->name],
            $this->getResultMapper()
        );
    }

    /**
     * Create a database from a backup.
     *
     * @param string $name The database name.
     * @param Backup|string $backup The backup to restore, given
     *        as a Backup instance or a string of the form
     *        `projects/<project>/instances/<instance>/backups/<backup>`.
     * @param array $options [optional] Configuration options.
     *
     * @return LongRunningOperation
     */
    public function createDatabaseFromBackup($name, $backup, array $options = []): LongRunningOperation
    {
        $options += [
            'parent' => $this->instance->name(),
            'databaseId' => $this->databaseId($name),
            'backup' => $backup instanceof Backup ? $backup->name() : $backup
        ];
        /**
         * @var RestoreDatabaseRequest $restoreDatabase
         * @var array $callOptions
         */
        [$restoreDatabase, $callOptions] = $this->validateOptions(
            $options,
            new RestoreDatabaseRequest(),
            CallOptions::class
        );

        $operation = $this->databaseAdminClient->restoreDatabase($restoreDatabase, $callOptions + [
            'resource-prefix' => $this->name
        ]);

        return $this->operationFromOperationResponse($operation);
    }

    /**
     * Lists database operations.
     *
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type int $pageSize
     *          The maximum number of resources contained in the underlying API
     *          response. The API may return fewer values in a page, even if
     *          there are additional values to be retrieved.
     *     @type int $resultLimit Limit the number of results returned in total.
     *           **Defaults to** `0` (return all results).
     *     @type string $pageToken
     *          A page token is used to specify a page of values to be returned.
     *          If no page token is specified (the default), the first page
     *          of values will be returned. Any page token used here must have
     *          been generated by a previous call to the API.
     * }
     *
     * @return ItemIterator<LongRunningOperation>
     */
    public function databaseOperations(array $options = []): ItemIterator
    {
        /**
         * @var ListDatabaseOperationsRequest $listDatabaseOperations
         * @var array $callOptions
         */
        [$listDatabaseOperations, $callOptions] = $this->validateOptions(
            $options,
            new ListDatabaseOperationsRequest(),
            CallOptions::class
        );
        $listDatabaseOperations->setParent($this->instance->name());

        return $this->buildLongRunningIterator(
            [$this->databaseAdminClient, 'listDatabaseOperations'],
            $listDatabaseOperations,
            $callOptions + ['resource-prefix' => $this->name],
            $this->getResultMapper()
        );
    }

    /**
     * Resume a Long Running Operation
     *
     * Example:
     * ```
     * $operation = $database->resumeOperation($operationName);
     * ```
     *
     * @param string $operationName The Long Running Operation name.
     * @return LongRunningOperation
     */
    public function resumeOperation(string $operationName, array $options = []): LongRunningOperation
    {
        return new LongRunningOperation(
            new LongRunningClientConnection($this->databaseAdminClient, $this->serializer),
            $operationName,
            [
                [
                    'typeUrl' => 'type.googleapis.com/google.spanner.admin.database.v1.CreateDatabaseMetadata',
                    'callable' => $this->databaseResultFunction(),
                ],
                [
                    'typeUrl' => 'type.googleapis.com/google.spanner.admin.database.v1.RestoreDatabaseMetadata',
                    'callable' => $this->databaseResultFunction(),
                ]
            ],
            $options
        );
    }

    /**
     * List long running operations.
     *
     * Example:
     * ```
     * $operations = $database->longRunningOperations();
     * ```
     *
     * @param array $options [optional] {
     *     Configuration Options.
     *
     *     @type string $name The name of the operation collection.
     *     @type string $filter The standard list filter.
     *     @type int $pageSize Maximum number of results to return per
     *           request.
     *     @type int $resultLimit Limit the number of results returned in total.
     *           **Defaults to** `0` (return all results).
     *     @type string $pageToken A previously-returned page token used to
     *           resume the loading of results from a specific point.
     * }
     * @return ItemIterator<LongRunningOperation>
     */
    public function longRunningOperations(array $options = []): ItemIterator
    {
        /**
         * @var ListOperationsRequest $listOperationsRequest
         * @var array $callOptions
         */
        [$listOperationsRequest, $callOptions] = $this->validateOptions(
            $options,
            new ListOperationsRequest(),
            CallOptions::class
        );
        $listOperationsRequest->setName($this->name . '/operations');

        return $this->buildLongRunningIterator(
            [$this->databaseAdminClient->getOperationsClient(), 'listOperations'],
            $listOperationsRequest,
            $callOptions,
            $this->getResultMapper()
        );
    }

    /**
     * Get the current multiplex session or create a new one.
     *
     * @internal
     * @return SessionCache
     */
    public function session(): SessionCache
    {
        // Sessions are used by BatchClient to create a BatchSnapshot, so
        // this method must be public.
        return $this->session;
    }

    /**
     * Common method to run mutations within a single-use transaction.
     *
     * @param array $mutations A list of mutations to execute.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type array $requestOptions Request options.
     *         For more information on available options, please see
     *         [RequestOptions](https://cloud.google.com/spanner/docs/reference/rest/v1/RequestOptions).
     *         Please note, if using the `priority` setting you may utilize the constants available
     *         on {@see \Google\Cloud\Spanner\V1\RequestOptions\Priority} to set a value.
     *         Please note, the `transactionTag` setting will be ignored as it is not supported for
     *         single-use transactions.
     * }
     * @return Timestamp The commit timestamp.
     */
    private function commitInSingleUseTransaction(array $mutations, array $options = []): Timestamp
    {
        unset($options['requestOptions']['transactionTag']);
        $options['mutations'] = $mutations;

        return $this->runTransaction(function (Transaction $t) use ($options) {
            return $t->commit($options);
        }, [
            'singleUse' => true
        ]);
    }

    /**
     * Convert the simple database name to a fully qualified name.
     *
     * @return string
     */
    private function fullyQualifiedDatabaseName($name): string
    {
        $instance = DatabaseAdminClient::parseName($this->instance->name())['instance'];

        try {
            return SpannerClient::databaseName(
                $this->projectId,
                $instance,
                $name
            );
            //@codeCoverageIgnoreStart
        } catch (ValidationException $e) {
            return $name;
        }
        //@codeCoverageIgnoreEnd
    }

    /**
     * Returns the 'CREATE DATABASE' statement as per the given database dialect
     *
     * @param int $dialect The dialect of the database to be created
     * @return string The specific 'CREATE DATABASE' statement
     */
    private function getCreateDbStatement(int $dialect): string
    {
        $databaseId = DatabaseAdminClient::parseName($this->name())['database'];

        if ($dialect === DatabaseDialect::POSTGRESQL) {
            return sprintf('CREATE DATABASE "%s"', $databaseId);
        }

        return sprintf('CREATE DATABASE `%s`', $databaseId);
    }

    /**
     * Extracts a database id from fully qualified name.
     *
     * @param string $name The database name or id.
     * @return string
     */
    private function databaseId(string $name): string
    {
        try {
            return DatabaseAdminClient::parseName($name)['database'];
        } catch (ValidationException $e) {
            return $name;
        }
    }

    private function databaseResultFunction(): Closure
    {
        return function (array $database): self {
            $name = DatabaseAdminClient::parseName($database['name']);
            return $this->instance->database($name['database'], [
                'session' => $this->session,
                'database' => $database,
                'databaseRole' => $this->databaseRole,
            ]);
        };
    }

    private function getResultMapper()
    {
        return function (OperationProto $operation) {
            return $this->resumeOperation(
                $operation->getName(),
                $this->handleOperationProto($operation)
            );
        };
    }

    /**
     * Represent the class in a more readable and digestable fashion.
     *
     * @access private
     * @codeCoverageIgnore
     */
    public function __debugInfo()
    {
        return [
            'spannerClient' => get_class($this->spannerClient),
            'databaseAdminClient' => get_class($this->databaseAdminClient),
            'projectId' => $this->projectId,
            'name' => $this->name,
            'instance' => $this->instance,
            'session' => $this->session,
        ];
    }
}
