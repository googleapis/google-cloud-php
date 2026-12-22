<?php
/*
 * Copyright 2026 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     https://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

/*
 * GENERATED CODE WARNING
 * This file was automatically generated - do not edit!
 */

namespace Google\Cloud\Dataproc\Tests\Unit\V1\Client;

use Google\ApiCore\ApiException;
use Google\ApiCore\CredentialsWrapper;
use Google\ApiCore\Testing\GeneratedTest;
use Google\ApiCore\Testing\MockTransport;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationEnvironmentInfoRequest;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationEnvironmentInfoResponse;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationJobRequest;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationJobResponse;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationNativeBuildInfoRequest;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationNativeBuildInfoResponse;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationNativeSqlQueryRequest;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationNativeSqlQueryResponse;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationRequest;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationResponse;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationSqlQueryRequest;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationSqlQueryResponse;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationSqlSparkPlanGraphRequest;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationSqlSparkPlanGraphResponse;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationStageAttemptRequest;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationStageAttemptResponse;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationStageRddOperationGraphRequest;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationStageRddOperationGraphResponse;
use Google\Cloud\Dataproc\V1\Batch;
use Google\Cloud\Dataproc\V1\Client\BatchControllerClient;
use Google\Cloud\Dataproc\V1\CreateBatchRequest;
use Google\Cloud\Dataproc\V1\DeleteBatchRequest;
use Google\Cloud\Dataproc\V1\ExecutorStageSummary;
use Google\Cloud\Dataproc\V1\ExecutorSummary;
use Google\Cloud\Dataproc\V1\GetBatchRequest;
use Google\Cloud\Dataproc\V1\JobData;
use Google\Cloud\Dataproc\V1\ListBatchesRequest;
use Google\Cloud\Dataproc\V1\ListBatchesResponse;
use Google\Cloud\Dataproc\V1\NativeSqlExecutionUiData;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationExecutorStageSummaryRequest;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationExecutorStageSummaryResponse;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationExecutorsRequest;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationExecutorsResponse;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationJobsRequest;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationJobsResponse;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationNativeSqlQueriesRequest;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationNativeSqlQueriesResponse;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationSqlQueriesRequest;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationSqlQueriesResponse;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationStageAttemptTasksRequest;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationStageAttemptTasksResponse;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationStageAttemptsRequest;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationStageAttemptsResponse;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationStagesRequest;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationStagesResponse;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationsRequest;
use Google\Cloud\Dataproc\V1\SearchSparkApplicationsResponse;
use Google\Cloud\Dataproc\V1\SparkApplication;
use Google\Cloud\Dataproc\V1\SqlExecutionUiData;
use Google\Cloud\Dataproc\V1\StageData;
use Google\Cloud\Dataproc\V1\SummarizeSparkApplicationExecutorsRequest;
use Google\Cloud\Dataproc\V1\SummarizeSparkApplicationExecutorsResponse;
use Google\Cloud\Dataproc\V1\SummarizeSparkApplicationJobsRequest;
use Google\Cloud\Dataproc\V1\SummarizeSparkApplicationJobsResponse;
use Google\Cloud\Dataproc\V1\SummarizeSparkApplicationStageAttemptTasksRequest;
use Google\Cloud\Dataproc\V1\SummarizeSparkApplicationStageAttemptTasksResponse;
use Google\Cloud\Dataproc\V1\SummarizeSparkApplicationStagesRequest;
use Google\Cloud\Dataproc\V1\SummarizeSparkApplicationStagesResponse;
use Google\Cloud\Dataproc\V1\TaskData;
use Google\Cloud\Iam\V1\GetIamPolicyRequest;
use Google\Cloud\Iam\V1\Policy;
use Google\Cloud\Iam\V1\SetIamPolicyRequest;
use Google\Cloud\Iam\V1\TestIamPermissionsRequest;
use Google\Cloud\Iam\V1\TestIamPermissionsResponse;
use Google\LongRunning\Client\OperationsClient;
use Google\LongRunning\GetOperationRequest;
use Google\LongRunning\Operation;
use Google\Protobuf\Any;
use Google\Protobuf\GPBEmpty;
use Google\Rpc\Code;
use stdClass;

/**
 * @group dataproc
 *
 * @group gapic
 */
class BatchControllerClientTest extends GeneratedTest
{
    /** @return TransportInterface */
    private function createTransport($deserialize = null)
    {
        return new MockTransport($deserialize);
    }

    /** @return CredentialsWrapper */
    private function createCredentials()
    {
        return $this->getMockBuilder(CredentialsWrapper::class)
            ->disableOriginalConstructor()
            ->getMock();
    }

    /** @return BatchControllerClient */
    private function createClient(array $options = [])
    {
        $options += [
            'credentials' => $this->createCredentials(),
        ];
        return new BatchControllerClient($options);
    }

    /** @test */
    public function accessSparkApplicationTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSparkApplicationResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new AccessSparkApplicationRequest())->setName($formattedName)->setParent($formattedParent);
        $response = $gapicClient->accessSparkApplication($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.BatchController/AccessSparkApplication', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new AccessSparkApplicationRequest())->setName($formattedName)->setParent($formattedParent);
        try {
            $gapicClient->accessSparkApplication($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationEnvironmentInfoTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSparkApplicationEnvironmentInfoResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new AccessSparkApplicationEnvironmentInfoRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        $response = $gapicClient->accessSparkApplicationEnvironmentInfo($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.BatchController/AccessSparkApplicationEnvironmentInfo',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationEnvironmentInfoExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new AccessSparkApplicationEnvironmentInfoRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        try {
            $gapicClient->accessSparkApplicationEnvironmentInfo($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationJobTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSparkApplicationJobResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $jobId = 1154752291;
        $request = (new AccessSparkApplicationJobRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setJobId($jobId);
        $response = $gapicClient->accessSparkApplicationJob($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.BatchController/AccessSparkApplicationJob', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getJobId();
        $this->assertProtobufEquals($jobId, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationJobExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $jobId = 1154752291;
        $request = (new AccessSparkApplicationJobRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setJobId($jobId);
        try {
            $gapicClient->accessSparkApplicationJob($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationNativeBuildInfoTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSparkApplicationNativeBuildInfoResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new AccessSparkApplicationNativeBuildInfoRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        $response = $gapicClient->accessSparkApplicationNativeBuildInfo($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.BatchController/AccessSparkApplicationNativeBuildInfo',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationNativeBuildInfoExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new AccessSparkApplicationNativeBuildInfoRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        try {
            $gapicClient->accessSparkApplicationNativeBuildInfo($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationNativeSqlQueryTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSparkApplicationNativeSqlQueryResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $executionId = 1217171550;
        $request = (new AccessSparkApplicationNativeSqlQueryRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setExecutionId($executionId);
        $response = $gapicClient->accessSparkApplicationNativeSqlQuery($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.BatchController/AccessSparkApplicationNativeSqlQuery',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getExecutionId();
        $this->assertProtobufEquals($executionId, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationNativeSqlQueryExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $executionId = 1217171550;
        $request = (new AccessSparkApplicationNativeSqlQueryRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setExecutionId($executionId);
        try {
            $gapicClient->accessSparkApplicationNativeSqlQuery($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationSqlQueryTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSparkApplicationSqlQueryResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $executionId = 1217171550;
        $request = (new AccessSparkApplicationSqlQueryRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setExecutionId($executionId);
        $response = $gapicClient->accessSparkApplicationSqlQuery($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.BatchController/AccessSparkApplicationSqlQuery', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getExecutionId();
        $this->assertProtobufEquals($executionId, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationSqlQueryExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $executionId = 1217171550;
        $request = (new AccessSparkApplicationSqlQueryRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setExecutionId($executionId);
        try {
            $gapicClient->accessSparkApplicationSqlQuery($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationSqlSparkPlanGraphTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSparkApplicationSqlSparkPlanGraphResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $executionId = 1217171550;
        $request = (new AccessSparkApplicationSqlSparkPlanGraphRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setExecutionId($executionId);
        $response = $gapicClient->accessSparkApplicationSqlSparkPlanGraph($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.BatchController/AccessSparkApplicationSqlSparkPlanGraph',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getExecutionId();
        $this->assertProtobufEquals($executionId, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationSqlSparkPlanGraphExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $executionId = 1217171550;
        $request = (new AccessSparkApplicationSqlSparkPlanGraphRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setExecutionId($executionId);
        try {
            $gapicClient->accessSparkApplicationSqlSparkPlanGraph($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationStageAttemptTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSparkApplicationStageAttemptResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $stageId = 1306191356;
        $stageAttemptId = 1371338670;
        $request = (new AccessSparkApplicationStageAttemptRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId)
            ->setStageAttemptId($stageAttemptId);
        $response = $gapicClient->accessSparkApplicationStageAttempt($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.BatchController/AccessSparkApplicationStageAttempt',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getStageId();
        $this->assertProtobufEquals($stageId, $actualValue);
        $actualValue = $actualRequestObject->getStageAttemptId();
        $this->assertProtobufEquals($stageAttemptId, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationStageAttemptExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $stageId = 1306191356;
        $stageAttemptId = 1371338670;
        $request = (new AccessSparkApplicationStageAttemptRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId)
            ->setStageAttemptId($stageAttemptId);
        try {
            $gapicClient->accessSparkApplicationStageAttempt($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationStageRddOperationGraphTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSparkApplicationStageRddOperationGraphResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $stageId = 1306191356;
        $request = (new AccessSparkApplicationStageRddOperationGraphRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId);
        $response = $gapicClient->accessSparkApplicationStageRddOperationGraph($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.BatchController/AccessSparkApplicationStageRddOperationGraph',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getStageId();
        $this->assertProtobufEquals($stageId, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationStageRddOperationGraphExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $stageId = 1306191356;
        $request = (new AccessSparkApplicationStageRddOperationGraphRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId);
        try {
            $gapicClient->accessSparkApplicationStageRddOperationGraph($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function createBatchTest()
    {
        $operationsTransport = $this->createTransport();
        $operationsClient = new OperationsClient([
            'apiEndpoint' => '',
            'transport' => $operationsTransport,
            'credentials' => $this->createCredentials(),
        ]);
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
            'operationsClient' => $operationsClient,
        ]);
        $this->assertTrue($transport->isExhausted());
        $this->assertTrue($operationsTransport->isExhausted());
        // Mock response
        $incompleteOperation = new Operation();
        $incompleteOperation->setName('operations/createBatchTest');
        $incompleteOperation->setDone(false);
        $transport->addResponse($incompleteOperation);
        $name = 'name3373707';
        $uuid = 'uuid3601339';
        $stateMessage = 'stateMessage29641305';
        $creator = 'creator1028554796';
        $operation = 'operation1662702951';
        $expectedResponse = new Batch();
        $expectedResponse->setName($name);
        $expectedResponse->setUuid($uuid);
        $expectedResponse->setStateMessage($stateMessage);
        $expectedResponse->setCreator($creator);
        $expectedResponse->setOperation($operation);
        $anyResponse = new Any();
        $anyResponse->setValue($expectedResponse->serializeToString());
        $completeOperation = new Operation();
        $completeOperation->setName('operations/createBatchTest');
        $completeOperation->setDone(true);
        $completeOperation->setResponse($anyResponse);
        $operationsTransport->addResponse($completeOperation);
        // Mock request
        $formattedParent = $gapicClient->locationName('[PROJECT]', '[LOCATION]');
        $batch = new Batch();
        $request = (new CreateBatchRequest())->setParent($formattedParent)->setBatch($batch);
        $response = $gapicClient->createBatch($request);
        $this->assertFalse($response->isDone());
        $this->assertNull($response->getResult());
        $apiRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($apiRequests));
        $operationsRequestsEmpty = $operationsTransport->popReceivedCalls();
        $this->assertSame(0, count($operationsRequestsEmpty));
        $actualApiFuncCall = $apiRequests[0]->getFuncCall();
        $actualApiRequestObject = $apiRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.BatchController/CreateBatch', $actualApiFuncCall);
        $actualValue = $actualApiRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualApiRequestObject->getBatch();
        $this->assertProtobufEquals($batch, $actualValue);
        $expectedOperationsRequestObject = new GetOperationRequest();
        $expectedOperationsRequestObject->setName('operations/createBatchTest');
        $response->pollUntilComplete([
            'initialPollDelayMillis' => 1,
        ]);
        $this->assertTrue($response->isDone());
        $this->assertEquals($expectedResponse, $response->getResult());
        $apiRequestsEmpty = $transport->popReceivedCalls();
        $this->assertSame(0, count($apiRequestsEmpty));
        $operationsRequests = $operationsTransport->popReceivedCalls();
        $this->assertSame(1, count($operationsRequests));
        $actualOperationsFuncCall = $operationsRequests[0]->getFuncCall();
        $actualOperationsRequestObject = $operationsRequests[0]->getRequestObject();
        $this->assertSame('/google.longrunning.Operations/GetOperation', $actualOperationsFuncCall);
        $this->assertEquals($expectedOperationsRequestObject, $actualOperationsRequestObject);
        $this->assertTrue($transport->isExhausted());
        $this->assertTrue($operationsTransport->isExhausted());
    }

    /** @test */
    public function createBatchExceptionTest()
    {
        $operationsTransport = $this->createTransport();
        $operationsClient = new OperationsClient([
            'apiEndpoint' => '',
            'transport' => $operationsTransport,
            'credentials' => $this->createCredentials(),
        ]);
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
            'operationsClient' => $operationsClient,
        ]);
        $this->assertTrue($transport->isExhausted());
        $this->assertTrue($operationsTransport->isExhausted());
        // Mock response
        $incompleteOperation = new Operation();
        $incompleteOperation->setName('operations/createBatchTest');
        $incompleteOperation->setDone(false);
        $transport->addResponse($incompleteOperation);
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $operationsTransport->addResponse(null, $status);
        // Mock request
        $formattedParent = $gapicClient->locationName('[PROJECT]', '[LOCATION]');
        $batch = new Batch();
        $request = (new CreateBatchRequest())->setParent($formattedParent)->setBatch($batch);
        $response = $gapicClient->createBatch($request);
        $this->assertFalse($response->isDone());
        $this->assertNull($response->getResult());
        $expectedOperationsRequestObject = new GetOperationRequest();
        $expectedOperationsRequestObject->setName('operations/createBatchTest');
        try {
            $response->pollUntilComplete([
                'initialPollDelayMillis' => 1,
            ]);
            // If the pollUntilComplete() method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stubs are exhausted
        $transport->popReceivedCalls();
        $operationsTransport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
        $this->assertTrue($operationsTransport->isExhausted());
    }

    /** @test */
    public function deleteBatchTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new GPBEmpty();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new DeleteBatchRequest())->setName($formattedName);
        $gapicClient->deleteBatch($request);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.BatchController/DeleteBatch', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function deleteBatchExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new DeleteBatchRequest())->setName($formattedName);
        try {
            $gapicClient->deleteBatch($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function getBatchTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $name2 = 'name2-1052831874';
        $uuid = 'uuid3601339';
        $stateMessage = 'stateMessage29641305';
        $creator = 'creator1028554796';
        $operation = 'operation1662702951';
        $expectedResponse = new Batch();
        $expectedResponse->setName($name2);
        $expectedResponse->setUuid($uuid);
        $expectedResponse->setStateMessage($stateMessage);
        $expectedResponse->setCreator($creator);
        $expectedResponse->setOperation($operation);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new GetBatchRequest())->setName($formattedName);
        $response = $gapicClient->getBatch($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.BatchController/GetBatch', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function getBatchExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new GetBatchRequest())->setName($formattedName);
        try {
            $gapicClient->getBatch($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function listBatchesTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $nextPageToken = '';
        $batchesElement = new Batch();
        $batches = [$batchesElement];
        $expectedResponse = new ListBatchesResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setBatches($batches);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->locationName('[PROJECT]', '[LOCATION]');
        $request = (new ListBatchesRequest())->setParent($formattedParent);
        $response = $gapicClient->listBatches($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getBatches()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.BatchController/ListBatches', $actualFuncCall);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function listBatchesExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedParent = $gapicClient->locationName('[PROJECT]', '[LOCATION]');
        $request = (new ListBatchesRequest())->setParent($formattedParent);
        try {
            $gapicClient->listBatches($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationExecutorStageSummaryTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $nextPageToken = '';
        $sparkApplicationStageExecutorsElement = new ExecutorStageSummary();
        $sparkApplicationStageExecutors = [$sparkApplicationStageExecutorsElement];
        $expectedResponse = new SearchSparkApplicationExecutorStageSummaryResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplicationStageExecutors($sparkApplicationStageExecutors);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $stageId = 1306191356;
        $stageAttemptId = 1371338670;
        $request = (new SearchSparkApplicationExecutorStageSummaryRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId)
            ->setStageAttemptId($stageAttemptId);
        $response = $gapicClient->searchSparkApplicationExecutorStageSummary($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplicationStageExecutors()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.BatchController/SearchSparkApplicationExecutorStageSummary',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getStageId();
        $this->assertProtobufEquals($stageId, $actualValue);
        $actualValue = $actualRequestObject->getStageAttemptId();
        $this->assertProtobufEquals($stageAttemptId, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationExecutorStageSummaryExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $stageId = 1306191356;
        $stageAttemptId = 1371338670;
        $request = (new SearchSparkApplicationExecutorStageSummaryRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId)
            ->setStageAttemptId($stageAttemptId);
        try {
            $gapicClient->searchSparkApplicationExecutorStageSummary($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationExecutorsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $nextPageToken = '';
        $sparkApplicationExecutorsElement = new ExecutorSummary();
        $sparkApplicationExecutors = [$sparkApplicationExecutorsElement];
        $expectedResponse = new SearchSparkApplicationExecutorsResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplicationExecutors($sparkApplicationExecutors);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SearchSparkApplicationExecutorsRequest())->setName($formattedName)->setParent($formattedParent);
        $response = $gapicClient->searchSparkApplicationExecutors($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplicationExecutors()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.BatchController/SearchSparkApplicationExecutors', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationExecutorsExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SearchSparkApplicationExecutorsRequest())->setName($formattedName)->setParent($formattedParent);
        try {
            $gapicClient->searchSparkApplicationExecutors($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationJobsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $nextPageToken = '';
        $sparkApplicationJobsElement = new JobData();
        $sparkApplicationJobs = [$sparkApplicationJobsElement];
        $expectedResponse = new SearchSparkApplicationJobsResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplicationJobs($sparkApplicationJobs);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SearchSparkApplicationJobsRequest())->setName($formattedName)->setParent($formattedParent);
        $response = $gapicClient->searchSparkApplicationJobs($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplicationJobs()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.BatchController/SearchSparkApplicationJobs', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationJobsExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SearchSparkApplicationJobsRequest())->setName($formattedName)->setParent($formattedParent);
        try {
            $gapicClient->searchSparkApplicationJobs($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationNativeSqlQueriesTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $nextPageToken = '';
        $sparkApplicationNativeSqlQueriesElement = new NativeSqlExecutionUiData();
        $sparkApplicationNativeSqlQueries = [$sparkApplicationNativeSqlQueriesElement];
        $expectedResponse = new SearchSparkApplicationNativeSqlQueriesResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplicationNativeSqlQueries($sparkApplicationNativeSqlQueries);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SearchSparkApplicationNativeSqlQueriesRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        $response = $gapicClient->searchSparkApplicationNativeSqlQueries($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplicationNativeSqlQueries()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.BatchController/SearchSparkApplicationNativeSqlQueries',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationNativeSqlQueriesExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SearchSparkApplicationNativeSqlQueriesRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        try {
            $gapicClient->searchSparkApplicationNativeSqlQueries($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationSqlQueriesTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $nextPageToken = '';
        $sparkApplicationSqlQueriesElement = new SqlExecutionUiData();
        $sparkApplicationSqlQueries = [$sparkApplicationSqlQueriesElement];
        $expectedResponse = new SearchSparkApplicationSqlQueriesResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplicationSqlQueries($sparkApplicationSqlQueries);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SearchSparkApplicationSqlQueriesRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        $response = $gapicClient->searchSparkApplicationSqlQueries($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplicationSqlQueries()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.BatchController/SearchSparkApplicationSqlQueries',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationSqlQueriesExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SearchSparkApplicationSqlQueriesRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        try {
            $gapicClient->searchSparkApplicationSqlQueries($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationStageAttemptTasksTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $nextPageToken = '';
        $sparkApplicationStageAttemptTasksElement = new TaskData();
        $sparkApplicationStageAttemptTasks = [$sparkApplicationStageAttemptTasksElement];
        $expectedResponse = new SearchSparkApplicationStageAttemptTasksResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplicationStageAttemptTasks($sparkApplicationStageAttemptTasks);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $stageId = 1306191356;
        $stageAttemptId = 1371338670;
        $request = (new SearchSparkApplicationStageAttemptTasksRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId)
            ->setStageAttemptId($stageAttemptId);
        $response = $gapicClient->searchSparkApplicationStageAttemptTasks($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplicationStageAttemptTasks()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.BatchController/SearchSparkApplicationStageAttemptTasks',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getStageId();
        $this->assertProtobufEquals($stageId, $actualValue);
        $actualValue = $actualRequestObject->getStageAttemptId();
        $this->assertProtobufEquals($stageAttemptId, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationStageAttemptTasksExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $stageId = 1306191356;
        $stageAttemptId = 1371338670;
        $request = (new SearchSparkApplicationStageAttemptTasksRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId)
            ->setStageAttemptId($stageAttemptId);
        try {
            $gapicClient->searchSparkApplicationStageAttemptTasks($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationStageAttemptsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $nextPageToken = '';
        $sparkApplicationStageAttemptsElement = new StageData();
        $sparkApplicationStageAttempts = [$sparkApplicationStageAttemptsElement];
        $expectedResponse = new SearchSparkApplicationStageAttemptsResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplicationStageAttempts($sparkApplicationStageAttempts);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $stageId = 1306191356;
        $request = (new SearchSparkApplicationStageAttemptsRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId);
        $response = $gapicClient->searchSparkApplicationStageAttempts($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplicationStageAttempts()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.BatchController/SearchSparkApplicationStageAttempts',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getStageId();
        $this->assertProtobufEquals($stageId, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationStageAttemptsExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $stageId = 1306191356;
        $request = (new SearchSparkApplicationStageAttemptsRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId);
        try {
            $gapicClient->searchSparkApplicationStageAttempts($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationStagesTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $nextPageToken = '';
        $sparkApplicationStagesElement = new StageData();
        $sparkApplicationStages = [$sparkApplicationStagesElement];
        $expectedResponse = new SearchSparkApplicationStagesResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplicationStages($sparkApplicationStages);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SearchSparkApplicationStagesRequest())->setName($formattedName)->setParent($formattedParent);
        $response = $gapicClient->searchSparkApplicationStages($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplicationStages()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.BatchController/SearchSparkApplicationStages', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationStagesExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SearchSparkApplicationStagesRequest())->setName($formattedName)->setParent($formattedParent);
        try {
            $gapicClient->searchSparkApplicationStages($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $nextPageToken = '';
        $sparkApplicationsElement = new SparkApplication();
        $sparkApplications = [$sparkApplicationsElement];
        $expectedResponse = new SearchSparkApplicationsResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplications($sparkApplications);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SearchSparkApplicationsRequest())->setParent($formattedParent);
        $response = $gapicClient->searchSparkApplications($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplications()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.BatchController/SearchSparkApplications', $actualFuncCall);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSparkApplicationsExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SearchSparkApplicationsRequest())->setParent($formattedParent);
        try {
            $gapicClient->searchSparkApplications($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function summarizeSparkApplicationExecutorsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $applicationId = 'applicationId-1287148950';
        $expectedResponse = new SummarizeSparkApplicationExecutorsResponse();
        $expectedResponse->setApplicationId($applicationId);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SummarizeSparkApplicationExecutorsRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        $response = $gapicClient->summarizeSparkApplicationExecutors($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.BatchController/SummarizeSparkApplicationExecutors',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function summarizeSparkApplicationExecutorsExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SummarizeSparkApplicationExecutorsRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        try {
            $gapicClient->summarizeSparkApplicationExecutors($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function summarizeSparkApplicationJobsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new SummarizeSparkApplicationJobsResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SummarizeSparkApplicationJobsRequest())->setName($formattedName)->setParent($formattedParent);
        $response = $gapicClient->summarizeSparkApplicationJobs($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.BatchController/SummarizeSparkApplicationJobs', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function summarizeSparkApplicationJobsExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SummarizeSparkApplicationJobsRequest())->setName($formattedName)->setParent($formattedParent);
        try {
            $gapicClient->summarizeSparkApplicationJobs($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function summarizeSparkApplicationStageAttemptTasksTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new SummarizeSparkApplicationStageAttemptTasksResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $stageId = 1306191356;
        $stageAttemptId = 1371338670;
        $request = (new SummarizeSparkApplicationStageAttemptTasksRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId)
            ->setStageAttemptId($stageAttemptId);
        $response = $gapicClient->summarizeSparkApplicationStageAttemptTasks($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.BatchController/SummarizeSparkApplicationStageAttemptTasks',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getStageId();
        $this->assertProtobufEquals($stageId, $actualValue);
        $actualValue = $actualRequestObject->getStageAttemptId();
        $this->assertProtobufEquals($stageAttemptId, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function summarizeSparkApplicationStageAttemptTasksExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $stageId = 1306191356;
        $stageAttemptId = 1371338670;
        $request = (new SummarizeSparkApplicationStageAttemptTasksRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId)
            ->setStageAttemptId($stageAttemptId);
        try {
            $gapicClient->summarizeSparkApplicationStageAttemptTasks($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function summarizeSparkApplicationStagesTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new SummarizeSparkApplicationStagesResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SummarizeSparkApplicationStagesRequest())->setName($formattedName)->setParent($formattedParent);
        $response = $gapicClient->summarizeSparkApplicationStages($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.BatchController/SummarizeSparkApplicationStages', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function summarizeSparkApplicationStagesExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new SummarizeSparkApplicationStagesRequest())->setName($formattedName)->setParent($formattedParent);
        try {
            $gapicClient->summarizeSparkApplicationStages($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function getIamPolicyTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $version = 351608024;
        $etag = '21';
        $expectedResponse = new Policy();
        $expectedResponse->setVersion($version);
        $expectedResponse->setEtag($etag);
        $transport->addResponse($expectedResponse);
        // Mock request
        $resource = 'resource-341064690';
        $request = (new GetIamPolicyRequest())->setResource($resource);
        $response = $gapicClient->getIamPolicy($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.iam.v1.IAMPolicy/GetIamPolicy', $actualFuncCall);
        $actualValue = $actualRequestObject->getResource();
        $this->assertProtobufEquals($resource, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function getIamPolicyExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $resource = 'resource-341064690';
        $request = (new GetIamPolicyRequest())->setResource($resource);
        try {
            $gapicClient->getIamPolicy($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function setIamPolicyTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $version = 351608024;
        $etag = '21';
        $expectedResponse = new Policy();
        $expectedResponse->setVersion($version);
        $expectedResponse->setEtag($etag);
        $transport->addResponse($expectedResponse);
        // Mock request
        $resource = 'resource-341064690';
        $policy = new Policy();
        $request = (new SetIamPolicyRequest())->setResource($resource)->setPolicy($policy);
        $response = $gapicClient->setIamPolicy($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.iam.v1.IAMPolicy/SetIamPolicy', $actualFuncCall);
        $actualValue = $actualRequestObject->getResource();
        $this->assertProtobufEquals($resource, $actualValue);
        $actualValue = $actualRequestObject->getPolicy();
        $this->assertProtobufEquals($policy, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function setIamPolicyExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $resource = 'resource-341064690';
        $policy = new Policy();
        $request = (new SetIamPolicyRequest())->setResource($resource)->setPolicy($policy);
        try {
            $gapicClient->setIamPolicy($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function testIamPermissionsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new TestIamPermissionsResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $resource = 'resource-341064690';
        $permissions = [];
        $request = (new TestIamPermissionsRequest())->setResource($resource)->setPermissions($permissions);
        $response = $gapicClient->testIamPermissions($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.iam.v1.IAMPolicy/TestIamPermissions', $actualFuncCall);
        $actualValue = $actualRequestObject->getResource();
        $this->assertProtobufEquals($resource, $actualValue);
        $actualValue = $actualRequestObject->getPermissions();
        $this->assertProtobufEquals($permissions, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function testIamPermissionsExceptionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        $status = new stdClass();
        $status->code = Code::DATA_LOSS;
        $status->details = 'internal error';
        $expectedExceptionMessage = json_encode(
            [
                'message' => 'internal error',
                'code' => Code::DATA_LOSS,
                'status' => 'DATA_LOSS',
                'details' => [],
            ],
            JSON_PRETTY_PRINT
        );
        $transport->addResponse(null, $status);
        // Mock request
        $resource = 'resource-341064690';
        $permissions = [];
        $request = (new TestIamPermissionsRequest())->setResource($resource)->setPermissions($permissions);
        try {
            $gapicClient->testIamPermissions($request);
            // If the $gapicClient method call did not throw, fail the test
            $this->fail('Expected an ApiException, but no exception was thrown.');
        } catch (ApiException $ex) {
            $this->assertEquals($status->code, $ex->getCode());
            $this->assertEquals($expectedExceptionMessage, $ex->getMessage());
        }
        // Call popReceivedCalls to ensure the stub is exhausted
        $transport->popReceivedCalls();
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSparkApplicationAsyncTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSparkApplicationResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->batchName('[PROJECT]', '[LOCATION]', '[BATCH]');
        $request = (new AccessSparkApplicationRequest())->setName($formattedName)->setParent($formattedParent);
        $response = $gapicClient->accessSparkApplicationAsync($request)->wait();
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.BatchController/AccessSparkApplication', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }
}
