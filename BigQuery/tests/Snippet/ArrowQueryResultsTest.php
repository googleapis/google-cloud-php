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

namespace Google\Cloud\BigQuery\Tests\Snippet;

use Google\Cloud\BigQuery\ArrowQueryResults;
use Google\Cloud\BigQuery\BigQueryClient;
use Google\Cloud\BigQuery\Connection\ConnectionInterface;
use Google\Cloud\Core\Testing\Snippet\SnippetTestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;

/**
 * @group bigquery
 */
class ArrowQueryResultsTest extends SnippetTestCase
{
    use ProphecyTrait;

    public function testClass()
    {
        $connection = $this->prophesize(ConnectionInterface::class);
        $connection->query(Argument::withEntry('queryResultsFormat', 'ARROW'))
            ->shouldBeCalledTimes(1)
            ->willReturn([
                'jobComplete' => true,
                'queryId' => 'queryId',
                'pageRowCount' => '1',
                'arrowSchema' => ['serializedSchema' => base64_encode('ARROW_SCHEMA')],
                'arrowRecordBatch' => ['serializedRecordBatch' => base64_encode('ARROW_BATCH')],
            ]);

        $client = new class (
            ['projectId' => 'my-awesome-project'],
            $connection->reveal()
        ) extends BigQueryClient {
            public function __construct(array $config, ConnectionInterface $connection)
            {
                parent::__construct($config);
                $this->connection = $connection;
            }

            protected function isGrpcLoaded()
            {
                return true;
            }
        };

        $snippet = $this->snippetFromClass(ArrowQueryResults::class);
        $snippet->replace('$bigQuery = new BigQueryClient();', '');
        $snippet->addLocal('bigQuery', $client);
        $res = $snippet->invoke('results');

        $this->assertInstanceOf(ArrowQueryResults::class, $res->returnVal());
    }
}
