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

namespace Google\Cloud\BigQuery\Tests\System;

use Google\Cloud\BigQuery\ArrowQueryResults;
use Google\Cloud\Core\Testing\GrpcTestTrait;

/**
 * @group bigquery
 * @group bigquery-arrow
 */
class ArrowQueryResultsTest extends BigQueryTestCase
{
    use GrpcTestTrait;

    public function setUp(): void
    {
        parent::setUp();
        $this->checkAndSkipGrpcTests();
    }

    public function testSinglePageInlineArrowQuery()
    {
        $query = self::$client->query(
            "SELECT id, CONCAT('row_', CAST(id AS STRING)) AS label FROM UNNEST(GENERATE_ARRAY(1, 10)) AS id"
        );
        $result = self::$client->runQueryArrow($query);

        $this->assertInstanceOf(ArrowQueryResults::class, $result);
        $this->assertNotEmpty($result->schemaBytes());
        $this->assertNotNull($result->queryId());

        $batches = iterator_to_array($result->recordBatchBytes());
        $this->assertGreaterThanOrEqual(1, count($batches));
        foreach ($batches as $batch) {
            $this->assertIsString($batch);
            $this->assertNotEmpty($batch);
        }
    }

    public function testMultiPageArrowQueryStreamsFromDefaultJobStream()
    {
        $query = self::$client->query(
            "SELECT id, REPEAT('x', 500) AS payload FROM UNNEST(GENERATE_ARRAY(1, 500)) AS id"
        );
        // Cap inline page to 10 rows so the remaining rows stream via BigQuery Storage _default.
        $result = self::$client->runQueryArrow($query, [
            'maxResults' => 10,
        ]);

        $this->assertNotEmpty($result->schemaBytes());
        $this->assertNotNull($result->jobReference());

        $batches = iterator_to_array($result->recordBatchBytes());
        $this->assertGreaterThanOrEqual(2, count($batches));
        foreach ($batches as $batch) {
            $this->assertIsString($batch);
            $this->assertNotEmpty($batch);
        }
    }

    public function testArrowQueryWithExplicitDestinationTableUsesReadSession()
    {
        $destTable = self::$dataset->table(uniqid(self::TESTING_PREFIX));
        $query = self::$client->query(
            "SELECT id, CAST(id * 2 AS INT64) AS doubled FROM UNNEST(GENERATE_ARRAY(1, 25)) AS id"
        )->destinationTable($destTable);

        $result = self::$client->runQueryArrow($query);

        $this->assertNotEmpty($result->schemaBytes());
        $this->assertNotNull($result->jobReference());

        $batches = iterator_to_array($result->recordBatchBytes());
        $this->assertGreaterThanOrEqual(1, count($batches));
        foreach ($batches as $batch) {
            $this->assertIsString($batch);
            $this->assertNotEmpty($batch);
        }
    }

    public function testArrowQueryWithCompressionOptions()
    {
        $query = self::$client->query(
            "SELECT id, REPEAT('a', 100) AS txt FROM UNNEST(GENERATE_ARRAY(1, 50)) AS id"
        );
        $result = self::$client->runQueryArrow($query, [
            'arrowSerializationOptions' => [
                'bufferCompression' => 'LZ4_FRAME',
            ],
        ]);

        $this->assertNotEmpty($result->schemaBytes());
        $batches = iterator_to_array($result->recordBatchBytes());
        $this->assertGreaterThanOrEqual(1, count($batches));
    }

    public function testEmptyArrowQueryReturnsSchemaAndZeroBatches()
    {
        $query = self::$client->query("SELECT 1 AS a, 'x' AS b LIMIT 0");
        $result = self::$client->runQueryArrow($query);

        $this->assertNotEmpty($result->schemaBytes());
        $this->assertSame([], iterator_to_array($result->recordBatchBytes()));
    }

    public function testJobsInsertWithAnonymousDestinationStreamsDefault()
    {
        // Providing a custom jobId forces jobs.insert while keeping INTERACTIVE priority.
        $query = self::$client->query(
            "SELECT id, CONCAT('batch_', CAST(id AS STRING)) AS label FROM UNNEST(GENERATE_ARRAY(1, 20)) AS id",
            [
                'jobReference' => [
                    'jobId' => uniqid(self::TESTING_PREFIX),
                ],
            ]
        );

        $result = self::$client->runQueryArrow($query);

        $this->assertNull($result->queryId());
        $this->assertNotNull($result->jobReference());
        $this->assertNotEmpty($result->schemaBytes());

        $batches = iterator_to_array($result->recordBatchBytes());
        $this->assertGreaterThanOrEqual(1, count($batches));
    }

    public function testNonUsLocationArrowQuery()
    {
        $query = self::$client->query(
            "SELECT id FROM UNNEST(GENERATE_ARRAY(1, 25)) AS id"
        )->location('EU');

        $result = self::$client->runQueryArrow($query, [
            'maxResults' => 5,
        ]);

        $this->assertNotEmpty($result->schemaBytes());
        $this->assertSame('EU', $result->jobReference()['location'] ?? null);

        $batches = iterator_to_array($result->recordBatchBytes());
        $this->assertGreaterThanOrEqual(2, count($batches));
    }

    public function testDdlAndDmlArrowQueriesReturnEmptySchemaAndBatches()
    {
        $tableName = sprintf(
            '`%s.%s`',
            self::$dataset->id(),
            uniqid(self::TESTING_PREFIX)
        );

        $createResult = self::$client->runQueryArrow(
            self::$client->query("CREATE TABLE {$tableName} (id INT64)")
        );
        $this->assertSame('', $createResult->schemaBytes());
        $this->assertSame([], iterator_to_array($createResult->recordBatchBytes()));

        $insertResult = self::$client->runQueryArrow(
            self::$client->query("INSERT INTO {$tableName} (id) VALUES (1), (2)")
        );
        $this->assertSame('', $insertResult->schemaBytes());
        $this->assertSame([], iterator_to_array($insertResult->recordBatchBytes()));

        $dropResult = self::$client->runQueryArrow(
            self::$client->query("DROP TABLE {$tableName}")
        );
        $this->assertSame('', $dropResult->schemaBytes());
        $this->assertSame([], iterator_to_array($dropResult->recordBatchBytes()));
    }
}
