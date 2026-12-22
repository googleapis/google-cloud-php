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
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationEnvironmentInfoRequest;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationEnvironmentInfoResponse;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationJobRequest;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationJobResponse;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationNativeBuildInfoRequest;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationNativeBuildInfoResponse;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationNativeSqlQueryRequest;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationNativeSqlQueryResponse;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationRequest;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationResponse;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationSqlQueryRequest;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationSqlQueryResponse;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationSqlSparkPlanGraphRequest;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationSqlSparkPlanGraphResponse;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationStageAttemptRequest;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationStageAttemptResponse;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationStageRddOperationGraphRequest;
use Google\Cloud\Dataproc\V1\AccessSessionSparkApplicationStageRddOperationGraphResponse;
use Google\Cloud\Dataproc\V1\Client\SessionControllerClient;
use Google\Cloud\Dataproc\V1\CreateSessionRequest;
use Google\Cloud\Dataproc\V1\DeleteSessionRequest;
use Google\Cloud\Dataproc\V1\ExecutorStageSummary;
use Google\Cloud\Dataproc\V1\ExecutorSummary;
use Google\Cloud\Dataproc\V1\GetSessionRequest;
use Google\Cloud\Dataproc\V1\JobData;
use Google\Cloud\Dataproc\V1\ListSessionsRequest;
use Google\Cloud\Dataproc\V1\ListSessionsResponse;
use Google\Cloud\Dataproc\V1\NativeSqlExecutionUiData;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationExecutorStageSummaryRequest;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationExecutorStageSummaryResponse;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationExecutorsRequest;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationExecutorsResponse;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationJobsRequest;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationJobsResponse;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationNativeSqlQueriesRequest;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationNativeSqlQueriesResponse;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationSqlQueriesRequest;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationSqlQueriesResponse;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationStageAttemptTasksRequest;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationStageAttemptTasksResponse;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationStageAttemptsRequest;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationStageAttemptsResponse;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationStagesRequest;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationStagesResponse;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationsRequest;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationsResponse;
use Google\Cloud\Dataproc\V1\Session;
use Google\Cloud\Dataproc\V1\SparkApplication;
use Google\Cloud\Dataproc\V1\SqlExecutionUiData;
use Google\Cloud\Dataproc\V1\StageData;
use Google\Cloud\Dataproc\V1\SummarizeSessionSparkApplicationExecutorsRequest;
use Google\Cloud\Dataproc\V1\SummarizeSessionSparkApplicationExecutorsResponse;
use Google\Cloud\Dataproc\V1\SummarizeSessionSparkApplicationJobsRequest;
use Google\Cloud\Dataproc\V1\SummarizeSessionSparkApplicationJobsResponse;
use Google\Cloud\Dataproc\V1\SummarizeSessionSparkApplicationStageAttemptTasksRequest;
use Google\Cloud\Dataproc\V1\SummarizeSessionSparkApplicationStageAttemptTasksResponse;
use Google\Cloud\Dataproc\V1\SummarizeSessionSparkApplicationStagesRequest;
use Google\Cloud\Dataproc\V1\SummarizeSessionSparkApplicationStagesResponse;
use Google\Cloud\Dataproc\V1\TaskData;
use Google\Cloud\Dataproc\V1\TerminateSessionRequest;
use Google\Cloud\Iam\V1\GetIamPolicyRequest;
use Google\Cloud\Iam\V1\Policy;
use Google\Cloud\Iam\V1\SetIamPolicyRequest;
use Google\Cloud\Iam\V1\TestIamPermissionsRequest;
use Google\Cloud\Iam\V1\TestIamPermissionsResponse;
use Google\LongRunning\Client\OperationsClient;
use Google\LongRunning\GetOperationRequest;
use Google\LongRunning\Operation;
use Google\Protobuf\Any;
use Google\Rpc\Code;
use stdClass;

/**
 * @group dataproc
 *
 * @group gapic
 */
class SessionControllerClientTest extends GeneratedTest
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

    /** @return SessionControllerClient */
    private function createClient(array $options = [])
    {
        $options += [
            'credentials' => $this->createCredentials(),
        ];
        return new SessionControllerClient($options);
    }

    /** @test */
    public function accessSessionSparkApplicationTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSessionSparkApplicationResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new AccessSessionSparkApplicationRequest())->setName($formattedName)->setParent($formattedParent);
        $response = $gapicClient->accessSessionSparkApplication($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.SessionController/AccessSessionSparkApplication', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSessionSparkApplicationExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new AccessSessionSparkApplicationRequest())->setName($formattedName)->setParent($formattedParent);
        try {
            $gapicClient->accessSessionSparkApplication($request);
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
    public function accessSessionSparkApplicationEnvironmentInfoTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSessionSparkApplicationEnvironmentInfoResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new AccessSessionSparkApplicationEnvironmentInfoRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        $response = $gapicClient->accessSessionSparkApplicationEnvironmentInfo($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/AccessSessionSparkApplicationEnvironmentInfo',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSessionSparkApplicationEnvironmentInfoExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new AccessSessionSparkApplicationEnvironmentInfoRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        try {
            $gapicClient->accessSessionSparkApplicationEnvironmentInfo($request);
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
    public function accessSessionSparkApplicationJobTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSessionSparkApplicationJobResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $jobId = 1154752291;
        $request = (new AccessSessionSparkApplicationJobRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setJobId($jobId);
        $response = $gapicClient->accessSessionSparkApplicationJob($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/AccessSessionSparkApplicationJob',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getJobId();
        $this->assertProtobufEquals($jobId, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSessionSparkApplicationJobExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $jobId = 1154752291;
        $request = (new AccessSessionSparkApplicationJobRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setJobId($jobId);
        try {
            $gapicClient->accessSessionSparkApplicationJob($request);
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
    public function accessSessionSparkApplicationNativeBuildInfoTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSessionSparkApplicationNativeBuildInfoResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new AccessSessionSparkApplicationNativeBuildInfoRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        $response = $gapicClient->accessSessionSparkApplicationNativeBuildInfo($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/AccessSessionSparkApplicationNativeBuildInfo',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function accessSessionSparkApplicationNativeBuildInfoExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new AccessSessionSparkApplicationNativeBuildInfoRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        try {
            $gapicClient->accessSessionSparkApplicationNativeBuildInfo($request);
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
    public function accessSessionSparkApplicationNativeSqlQueryTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSessionSparkApplicationNativeSqlQueryResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $executionId = 1217171550;
        $request = (new AccessSessionSparkApplicationNativeSqlQueryRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setExecutionId($executionId);
        $response = $gapicClient->accessSessionSparkApplicationNativeSqlQuery($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/AccessSessionSparkApplicationNativeSqlQuery',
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
    public function accessSessionSparkApplicationNativeSqlQueryExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $executionId = 1217171550;
        $request = (new AccessSessionSparkApplicationNativeSqlQueryRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setExecutionId($executionId);
        try {
            $gapicClient->accessSessionSparkApplicationNativeSqlQuery($request);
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
    public function accessSessionSparkApplicationSqlQueryTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSessionSparkApplicationSqlQueryResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $executionId = 1217171550;
        $request = (new AccessSessionSparkApplicationSqlQueryRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setExecutionId($executionId);
        $response = $gapicClient->accessSessionSparkApplicationSqlQuery($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/AccessSessionSparkApplicationSqlQuery',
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
    public function accessSessionSparkApplicationSqlQueryExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $executionId = 1217171550;
        $request = (new AccessSessionSparkApplicationSqlQueryRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setExecutionId($executionId);
        try {
            $gapicClient->accessSessionSparkApplicationSqlQuery($request);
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
    public function accessSessionSparkApplicationSqlSparkPlanGraphTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSessionSparkApplicationSqlSparkPlanGraphResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $executionId = 1217171550;
        $request = (new AccessSessionSparkApplicationSqlSparkPlanGraphRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setExecutionId($executionId);
        $response = $gapicClient->accessSessionSparkApplicationSqlSparkPlanGraph($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/AccessSessionSparkApplicationSqlSparkPlanGraph',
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
    public function accessSessionSparkApplicationSqlSparkPlanGraphExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $executionId = 1217171550;
        $request = (new AccessSessionSparkApplicationSqlSparkPlanGraphRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setExecutionId($executionId);
        try {
            $gapicClient->accessSessionSparkApplicationSqlSparkPlanGraph($request);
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
    public function accessSessionSparkApplicationStageAttemptTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSessionSparkApplicationStageAttemptResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $stageId = 1306191356;
        $stageAttemptId = 1371338670;
        $request = (new AccessSessionSparkApplicationStageAttemptRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId)
            ->setStageAttemptId($stageAttemptId);
        $response = $gapicClient->accessSessionSparkApplicationStageAttempt($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/AccessSessionSparkApplicationStageAttempt',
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
    public function accessSessionSparkApplicationStageAttemptExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $stageId = 1306191356;
        $stageAttemptId = 1371338670;
        $request = (new AccessSessionSparkApplicationStageAttemptRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId)
            ->setStageAttemptId($stageAttemptId);
        try {
            $gapicClient->accessSessionSparkApplicationStageAttempt($request);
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
    public function accessSessionSparkApplicationStageRddOperationGraphTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSessionSparkApplicationStageRddOperationGraphResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $stageId = 1306191356;
        $request = (new AccessSessionSparkApplicationStageRddOperationGraphRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId);
        $response = $gapicClient->accessSessionSparkApplicationStageRddOperationGraph($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/AccessSessionSparkApplicationStageRddOperationGraph',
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
    public function accessSessionSparkApplicationStageRddOperationGraphExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $stageId = 1306191356;
        $request = (new AccessSessionSparkApplicationStageRddOperationGraphRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId);
        try {
            $gapicClient->accessSessionSparkApplicationStageRddOperationGraph($request);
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
    public function createSessionTest()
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
        $incompleteOperation->setName('operations/createSessionTest');
        $incompleteOperation->setDone(false);
        $transport->addResponse($incompleteOperation);
        $name = 'name3373707';
        $uuid = 'uuid3601339';
        $stateMessage = 'stateMessage29641305';
        $creator = 'creator1028554796';
        $user = 'user3599307';
        $sessionTemplate = 'sessionTemplate-926284797';
        $expectedResponse = new Session();
        $expectedResponse->setName($name);
        $expectedResponse->setUuid($uuid);
        $expectedResponse->setStateMessage($stateMessage);
        $expectedResponse->setCreator($creator);
        $expectedResponse->setUser($user);
        $expectedResponse->setSessionTemplate($sessionTemplate);
        $anyResponse = new Any();
        $anyResponse->setValue($expectedResponse->serializeToString());
        $completeOperation = new Operation();
        $completeOperation->setName('operations/createSessionTest');
        $completeOperation->setDone(true);
        $completeOperation->setResponse($anyResponse);
        $operationsTransport->addResponse($completeOperation);
        // Mock request
        $formattedParent = $gapicClient->locationName('[PROJECT]', '[LOCATION]');
        $session = new Session();
        $sessionId = 'sessionId1661853540';
        $request = (new CreateSessionRequest())
            ->setParent($formattedParent)
            ->setSession($session)
            ->setSessionId($sessionId);
        $response = $gapicClient->createSession($request);
        $this->assertFalse($response->isDone());
        $this->assertNull($response->getResult());
        $apiRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($apiRequests));
        $operationsRequestsEmpty = $operationsTransport->popReceivedCalls();
        $this->assertSame(0, count($operationsRequestsEmpty));
        $actualApiFuncCall = $apiRequests[0]->getFuncCall();
        $actualApiRequestObject = $apiRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.SessionController/CreateSession', $actualApiFuncCall);
        $actualValue = $actualApiRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualApiRequestObject->getSession();
        $this->assertProtobufEquals($session, $actualValue);
        $actualValue = $actualApiRequestObject->getSessionId();
        $this->assertProtobufEquals($sessionId, $actualValue);
        $expectedOperationsRequestObject = new GetOperationRequest();
        $expectedOperationsRequestObject->setName('operations/createSessionTest');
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
    public function createSessionExceptionTest()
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
        $incompleteOperation->setName('operations/createSessionTest');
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
        $session = new Session();
        $sessionId = 'sessionId1661853540';
        $request = (new CreateSessionRequest())
            ->setParent($formattedParent)
            ->setSession($session)
            ->setSessionId($sessionId);
        $response = $gapicClient->createSession($request);
        $this->assertFalse($response->isDone());
        $this->assertNull($response->getResult());
        $expectedOperationsRequestObject = new GetOperationRequest();
        $expectedOperationsRequestObject->setName('operations/createSessionTest');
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
    public function deleteSessionTest()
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
        $incompleteOperation->setName('operations/deleteSessionTest');
        $incompleteOperation->setDone(false);
        $transport->addResponse($incompleteOperation);
        $name2 = 'name2-1052831874';
        $uuid = 'uuid3601339';
        $stateMessage = 'stateMessage29641305';
        $creator = 'creator1028554796';
        $user = 'user3599307';
        $sessionTemplate = 'sessionTemplate-926284797';
        $expectedResponse = new Session();
        $expectedResponse->setName($name2);
        $expectedResponse->setUuid($uuid);
        $expectedResponse->setStateMessage($stateMessage);
        $expectedResponse->setCreator($creator);
        $expectedResponse->setUser($user);
        $expectedResponse->setSessionTemplate($sessionTemplate);
        $anyResponse = new Any();
        $anyResponse->setValue($expectedResponse->serializeToString());
        $completeOperation = new Operation();
        $completeOperation->setName('operations/deleteSessionTest');
        $completeOperation->setDone(true);
        $completeOperation->setResponse($anyResponse);
        $operationsTransport->addResponse($completeOperation);
        // Mock request
        $formattedName = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new DeleteSessionRequest())->setName($formattedName);
        $response = $gapicClient->deleteSession($request);
        $this->assertFalse($response->isDone());
        $this->assertNull($response->getResult());
        $apiRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($apiRequests));
        $operationsRequestsEmpty = $operationsTransport->popReceivedCalls();
        $this->assertSame(0, count($operationsRequestsEmpty));
        $actualApiFuncCall = $apiRequests[0]->getFuncCall();
        $actualApiRequestObject = $apiRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.SessionController/DeleteSession', $actualApiFuncCall);
        $actualValue = $actualApiRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $expectedOperationsRequestObject = new GetOperationRequest();
        $expectedOperationsRequestObject->setName('operations/deleteSessionTest');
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
    public function deleteSessionExceptionTest()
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
        $incompleteOperation->setName('operations/deleteSessionTest');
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
        $formattedName = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new DeleteSessionRequest())->setName($formattedName);
        $response = $gapicClient->deleteSession($request);
        $this->assertFalse($response->isDone());
        $this->assertNull($response->getResult());
        $expectedOperationsRequestObject = new GetOperationRequest();
        $expectedOperationsRequestObject->setName('operations/deleteSessionTest');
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
    public function getSessionTest()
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
        $user = 'user3599307';
        $sessionTemplate = 'sessionTemplate-926284797';
        $expectedResponse = new Session();
        $expectedResponse->setName($name2);
        $expectedResponse->setUuid($uuid);
        $expectedResponse->setStateMessage($stateMessage);
        $expectedResponse->setCreator($creator);
        $expectedResponse->setUser($user);
        $expectedResponse->setSessionTemplate($sessionTemplate);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new GetSessionRequest())->setName($formattedName);
        $response = $gapicClient->getSession($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.SessionController/GetSession', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function getSessionExceptionTest()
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
        $formattedName = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new GetSessionRequest())->setName($formattedName);
        try {
            $gapicClient->getSession($request);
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
    public function listSessionsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $nextPageToken = '';
        $sessionsElement = new Session();
        $sessions = [$sessionsElement];
        $expectedResponse = new ListSessionsResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSessions($sessions);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->locationName('[PROJECT]', '[LOCATION]');
        $request = (new ListSessionsRequest())->setParent($formattedParent);
        $response = $gapicClient->listSessions($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSessions()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.SessionController/ListSessions', $actualFuncCall);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function listSessionsExceptionTest()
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
        $request = (new ListSessionsRequest())->setParent($formattedParent);
        try {
            $gapicClient->listSessions($request);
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
    public function searchSessionSparkApplicationExecutorStageSummaryTest()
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
        $expectedResponse = new SearchSessionSparkApplicationExecutorStageSummaryResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplicationStageExecutors($sparkApplicationStageExecutors);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $stageId = 1306191356;
        $stageAttemptId = 1371338670;
        $request = (new SearchSessionSparkApplicationExecutorStageSummaryRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId)
            ->setStageAttemptId($stageAttemptId);
        $response = $gapicClient->searchSessionSparkApplicationExecutorStageSummary($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplicationStageExecutors()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/SearchSessionSparkApplicationExecutorStageSummary',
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
    public function searchSessionSparkApplicationExecutorStageSummaryExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $stageId = 1306191356;
        $stageAttemptId = 1371338670;
        $request = (new SearchSessionSparkApplicationExecutorStageSummaryRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId)
            ->setStageAttemptId($stageAttemptId);
        try {
            $gapicClient->searchSessionSparkApplicationExecutorStageSummary($request);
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
    public function searchSessionSparkApplicationExecutorsTest()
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
        $expectedResponse = new SearchSessionSparkApplicationExecutorsResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplicationExecutors($sparkApplicationExecutors);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SearchSessionSparkApplicationExecutorsRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        $response = $gapicClient->searchSessionSparkApplicationExecutors($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplicationExecutors()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/SearchSessionSparkApplicationExecutors',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSessionSparkApplicationExecutorsExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SearchSessionSparkApplicationExecutorsRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        try {
            $gapicClient->searchSessionSparkApplicationExecutors($request);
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
    public function searchSessionSparkApplicationJobsTest()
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
        $expectedResponse = new SearchSessionSparkApplicationJobsResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplicationJobs($sparkApplicationJobs);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SearchSessionSparkApplicationJobsRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        $response = $gapicClient->searchSessionSparkApplicationJobs($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplicationJobs()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/SearchSessionSparkApplicationJobs',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSessionSparkApplicationJobsExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SearchSessionSparkApplicationJobsRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        try {
            $gapicClient->searchSessionSparkApplicationJobs($request);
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
    public function searchSessionSparkApplicationNativeSqlQueriesTest()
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
        $expectedResponse = new SearchSessionSparkApplicationNativeSqlQueriesResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplicationNativeSqlQueries($sparkApplicationNativeSqlQueries);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SearchSessionSparkApplicationNativeSqlQueriesRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        $response = $gapicClient->searchSessionSparkApplicationNativeSqlQueries($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplicationNativeSqlQueries()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/SearchSessionSparkApplicationNativeSqlQueries',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSessionSparkApplicationNativeSqlQueriesExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SearchSessionSparkApplicationNativeSqlQueriesRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        try {
            $gapicClient->searchSessionSparkApplicationNativeSqlQueries($request);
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
    public function searchSessionSparkApplicationSqlQueriesTest()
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
        $expectedResponse = new SearchSessionSparkApplicationSqlQueriesResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplicationSqlQueries($sparkApplicationSqlQueries);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SearchSessionSparkApplicationSqlQueriesRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        $response = $gapicClient->searchSessionSparkApplicationSqlQueries($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplicationSqlQueries()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/SearchSessionSparkApplicationSqlQueries',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSessionSparkApplicationSqlQueriesExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SearchSessionSparkApplicationSqlQueriesRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        try {
            $gapicClient->searchSessionSparkApplicationSqlQueries($request);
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
    public function searchSessionSparkApplicationStageAttemptTasksTest()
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
        $expectedResponse = new SearchSessionSparkApplicationStageAttemptTasksResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplicationStageAttemptTasks($sparkApplicationStageAttemptTasks);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $stageId = 1306191356;
        $stageAttemptId = 1371338670;
        $request = (new SearchSessionSparkApplicationStageAttemptTasksRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId)
            ->setStageAttemptId($stageAttemptId);
        $response = $gapicClient->searchSessionSparkApplicationStageAttemptTasks($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplicationStageAttemptTasks()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/SearchSessionSparkApplicationStageAttemptTasks',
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
    public function searchSessionSparkApplicationStageAttemptTasksExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $stageId = 1306191356;
        $stageAttemptId = 1371338670;
        $request = (new SearchSessionSparkApplicationStageAttemptTasksRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId)
            ->setStageAttemptId($stageAttemptId);
        try {
            $gapicClient->searchSessionSparkApplicationStageAttemptTasks($request);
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
    public function searchSessionSparkApplicationStageAttemptsTest()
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
        $expectedResponse = new SearchSessionSparkApplicationStageAttemptsResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplicationStageAttempts($sparkApplicationStageAttempts);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $stageId = 1306191356;
        $request = (new SearchSessionSparkApplicationStageAttemptsRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId);
        $response = $gapicClient->searchSessionSparkApplicationStageAttempts($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplicationStageAttempts()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/SearchSessionSparkApplicationStageAttempts',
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
    public function searchSessionSparkApplicationStageAttemptsExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $stageId = 1306191356;
        $request = (new SearchSessionSparkApplicationStageAttemptsRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId);
        try {
            $gapicClient->searchSessionSparkApplicationStageAttempts($request);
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
    public function searchSessionSparkApplicationStagesTest()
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
        $expectedResponse = new SearchSessionSparkApplicationStagesResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplicationStages($sparkApplicationStages);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SearchSessionSparkApplicationStagesRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        $response = $gapicClient->searchSessionSparkApplicationStages($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplicationStages()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/SearchSessionSparkApplicationStages',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSessionSparkApplicationStagesExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SearchSessionSparkApplicationStagesRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        try {
            $gapicClient->searchSessionSparkApplicationStages($request);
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
    public function searchSessionSparkApplicationsTest()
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
        $expectedResponse = new SearchSessionSparkApplicationsResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setSparkApplications($sparkApplications);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SearchSessionSparkApplicationsRequest())->setParent($formattedParent);
        $response = $gapicClient->searchSessionSparkApplications($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getSparkApplications()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/SearchSessionSparkApplications',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function searchSessionSparkApplicationsExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SearchSessionSparkApplicationsRequest())->setParent($formattedParent);
        try {
            $gapicClient->searchSessionSparkApplications($request);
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
    public function summarizeSessionSparkApplicationExecutorsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $applicationId = 'applicationId-1287148950';
        $expectedResponse = new SummarizeSessionSparkApplicationExecutorsResponse();
        $expectedResponse->setApplicationId($applicationId);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SummarizeSessionSparkApplicationExecutorsRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        $response = $gapicClient->summarizeSessionSparkApplicationExecutors($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/SummarizeSessionSparkApplicationExecutors',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function summarizeSessionSparkApplicationExecutorsExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SummarizeSessionSparkApplicationExecutorsRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        try {
            $gapicClient->summarizeSessionSparkApplicationExecutors($request);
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
    public function summarizeSessionSparkApplicationJobsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new SummarizeSessionSparkApplicationJobsResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SummarizeSessionSparkApplicationJobsRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        $response = $gapicClient->summarizeSessionSparkApplicationJobs($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/SummarizeSessionSparkApplicationJobs',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function summarizeSessionSparkApplicationJobsExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SummarizeSessionSparkApplicationJobsRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        try {
            $gapicClient->summarizeSessionSparkApplicationJobs($request);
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
    public function summarizeSessionSparkApplicationStageAttemptTasksTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new SummarizeSessionSparkApplicationStageAttemptTasksResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $stageId = 1306191356;
        $stageAttemptId = 1371338670;
        $request = (new SummarizeSessionSparkApplicationStageAttemptTasksRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId)
            ->setStageAttemptId($stageAttemptId);
        $response = $gapicClient->summarizeSessionSparkApplicationStageAttemptTasks($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/SummarizeSessionSparkApplicationStageAttemptTasks',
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
    public function summarizeSessionSparkApplicationStageAttemptTasksExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $stageId = 1306191356;
        $stageAttemptId = 1371338670;
        $request = (new SummarizeSessionSparkApplicationStageAttemptTasksRequest())
            ->setName($formattedName)
            ->setParent($formattedParent)
            ->setStageId($stageId)
            ->setStageAttemptId($stageAttemptId);
        try {
            $gapicClient->summarizeSessionSparkApplicationStageAttemptTasks($request);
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
    public function summarizeSessionSparkApplicationStagesTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new SummarizeSessionSparkApplicationStagesResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SummarizeSessionSparkApplicationStagesRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        $response = $gapicClient->summarizeSessionSparkApplicationStages($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.dataproc.v1.SessionController/SummarizeSessionSparkApplicationStages',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function summarizeSessionSparkApplicationStagesExceptionTest()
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
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new SummarizeSessionSparkApplicationStagesRequest())
            ->setName($formattedName)
            ->setParent($formattedParent);
        try {
            $gapicClient->summarizeSessionSparkApplicationStages($request);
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
    public function terminateSessionTest()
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
        $incompleteOperation->setName('operations/terminateSessionTest');
        $incompleteOperation->setDone(false);
        $transport->addResponse($incompleteOperation);
        $name2 = 'name2-1052831874';
        $uuid = 'uuid3601339';
        $stateMessage = 'stateMessage29641305';
        $creator = 'creator1028554796';
        $user = 'user3599307';
        $sessionTemplate = 'sessionTemplate-926284797';
        $expectedResponse = new Session();
        $expectedResponse->setName($name2);
        $expectedResponse->setUuid($uuid);
        $expectedResponse->setStateMessage($stateMessage);
        $expectedResponse->setCreator($creator);
        $expectedResponse->setUser($user);
        $expectedResponse->setSessionTemplate($sessionTemplate);
        $anyResponse = new Any();
        $anyResponse->setValue($expectedResponse->serializeToString());
        $completeOperation = new Operation();
        $completeOperation->setName('operations/terminateSessionTest');
        $completeOperation->setDone(true);
        $completeOperation->setResponse($anyResponse);
        $operationsTransport->addResponse($completeOperation);
        // Mock request
        $formattedName = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new TerminateSessionRequest())->setName($formattedName);
        $response = $gapicClient->terminateSession($request);
        $this->assertFalse($response->isDone());
        $this->assertNull($response->getResult());
        $apiRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($apiRequests));
        $operationsRequestsEmpty = $operationsTransport->popReceivedCalls();
        $this->assertSame(0, count($operationsRequestsEmpty));
        $actualApiFuncCall = $apiRequests[0]->getFuncCall();
        $actualApiRequestObject = $apiRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.SessionController/TerminateSession', $actualApiFuncCall);
        $actualValue = $actualApiRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $expectedOperationsRequestObject = new GetOperationRequest();
        $expectedOperationsRequestObject->setName('operations/terminateSessionTest');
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
    public function terminateSessionExceptionTest()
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
        $incompleteOperation->setName('operations/terminateSessionTest');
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
        $formattedName = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new TerminateSessionRequest())->setName($formattedName);
        $response = $gapicClient->terminateSession($request);
        $this->assertFalse($response->isDone());
        $this->assertNull($response->getResult());
        $expectedOperationsRequestObject = new GetOperationRequest();
        $expectedOperationsRequestObject->setName('operations/terminateSessionTest');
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
    public function accessSessionSparkApplicationAsyncTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new AccessSessionSparkApplicationResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->sparkApplicationName('[PROJECT]', '[LOCATION]', '[BATCH]', '[APPLICATION]');
        $formattedParent = $gapicClient->sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
        $request = (new AccessSessionSparkApplicationRequest())->setName($formattedName)->setParent($formattedParent);
        $response = $gapicClient->accessSessionSparkApplicationAsync($request)->wait();
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.dataproc.v1.SessionController/AccessSessionSparkApplication', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }
}
