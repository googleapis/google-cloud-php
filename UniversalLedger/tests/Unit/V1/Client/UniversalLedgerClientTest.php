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

namespace Google\Cloud\UniversalLedger\Tests\Unit\V1\Client;

use Google\ApiCore\ApiException;
use Google\ApiCore\CredentialsWrapper;
use Google\ApiCore\Testing\GeneratedTest;
use Google\ApiCore\Testing\MockTransport;
use Google\Cloud\UniversalLedger\V1\Client\UniversalLedgerClient;
use Google\Cloud\UniversalLedger\V1\Endpoint;
use Google\Cloud\UniversalLedger\V1\GetEndpointRequest;
use Google\Cloud\UniversalLedger\V1\ListEndpointsRequest;
use Google\Cloud\UniversalLedger\V1\ListEndpointsResponse;
use Google\Cloud\UniversalLedger\V1\QueryAccountRequest;
use Google\Cloud\UniversalLedger\V1\QueryAccountResponse;
use Google\Cloud\UniversalLedger\V1\QueryDataRequest;
use Google\Cloud\UniversalLedger\V1\QueryDataResponse;
use Google\Cloud\UniversalLedger\V1\QueryTransactionStateRequest;
use Google\Cloud\UniversalLedger\V1\QueryTransactionStateResponse;
use Google\Cloud\UniversalLedger\V1\SubmitOperationalTransactionRequest;
use Google\Cloud\UniversalLedger\V1\SubmitOperationalTransactionResponse;
use Google\Cloud\UniversalLedger\V1\SubmitTransactionRequest;
use Google\Cloud\UniversalLedger\V1\SubmitTransactionResponse;
use Google\Rpc\Code;
use stdClass;

/**
 * @group universalledger
 *
 * @group gapic
 */
class UniversalLedgerClientTest extends GeneratedTest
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

    /** @return UniversalLedgerClient */
    private function createClient(array $options = [])
    {
        $options += [
            'credentials' => $this->createCredentials(),
        ];
        return new UniversalLedgerClient($options);
    }

    /** @test */
    public function getEndpointTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $name2 = 'name2-1052831874';
        $expectedResponse = new Endpoint();
        $expectedResponse->setName($name2);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->endpointName('[PROJECT]', '[LOCATION]', '[ENDPOINT]');
        $request = (new GetEndpointRequest())->setName($formattedName);
        $response = $gapicClient->getEndpoint($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.universalledger.v1.UniversalLedger/GetEndpoint', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function getEndpointExceptionTest()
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
        $formattedName = $gapicClient->endpointName('[PROJECT]', '[LOCATION]', '[ENDPOINT]');
        $request = (new GetEndpointRequest())->setName($formattedName);
        try {
            $gapicClient->getEndpoint($request);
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
    public function listEndpointsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $nextPageToken = '';
        $endpointsElement = new Endpoint();
        $endpoints = [$endpointsElement];
        $expectedResponse = new ListEndpointsResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setEndpoints($endpoints);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->locationName('[PROJECT]', '[LOCATION]');
        $request = (new ListEndpointsRequest())->setParent($formattedParent);
        $response = $gapicClient->listEndpoints($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getEndpoints()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.universalledger.v1.UniversalLedger/ListEndpoints', $actualFuncCall);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function listEndpointsExceptionTest()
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
        $request = (new ListEndpointsRequest())->setParent($formattedParent);
        try {
            $gapicClient->listEndpoints($request);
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
    public function queryAccountTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new QueryAccountResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $endpoint = 'endpoint1741102485';
        $accountId = 'accountId-803333011';
        $request = (new QueryAccountRequest())->setEndpoint($endpoint)->setAccountId($accountId);
        $response = $gapicClient->queryAccount($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.universalledger.v1.UniversalLedger/QueryAccount', $actualFuncCall);
        $actualValue = $actualRequestObject->getEndpoint();
        $this->assertProtobufEquals($endpoint, $actualValue);
        $actualValue = $actualRequestObject->getAccountId();
        $this->assertProtobufEquals($accountId, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function queryAccountExceptionTest()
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
        $endpoint = 'endpoint1741102485';
        $accountId = 'accountId-803333011';
        $request = (new QueryAccountRequest())->setEndpoint($endpoint)->setAccountId($accountId);
        try {
            $gapicClient->queryAccount($request);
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
    public function queryDataTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new QueryDataResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $endpoint = 'endpoint1741102485';
        $serializedSignedQueryRequest = '16';
        $request = (new QueryDataRequest())
            ->setEndpoint($endpoint)
            ->setSerializedSignedQueryRequest($serializedSignedQueryRequest);
        $response = $gapicClient->queryData($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.universalledger.v1.UniversalLedger/QueryData', $actualFuncCall);
        $actualValue = $actualRequestObject->getEndpoint();
        $this->assertProtobufEquals($endpoint, $actualValue);
        $actualValue = $actualRequestObject->getSerializedSignedQueryRequest();
        $this->assertProtobufEquals($serializedSignedQueryRequest, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function queryDataExceptionTest()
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
        $endpoint = 'endpoint1741102485';
        $serializedSignedQueryRequest = '16';
        $request = (new QueryDataRequest())
            ->setEndpoint($endpoint)
            ->setSerializedSignedQueryRequest($serializedSignedQueryRequest);
        try {
            $gapicClient->queryData($request);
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
    public function queryTransactionStateTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new QueryTransactionStateResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $endpoint = 'endpoint1741102485';
        $transactionDigestHex = 'transactionDigestHex-722433503';
        $request = (new QueryTransactionStateRequest())
            ->setEndpoint($endpoint)
            ->setTransactionDigestHex($transactionDigestHex);
        $response = $gapicClient->queryTransactionState($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.universalledger.v1.UniversalLedger/QueryTransactionState', $actualFuncCall);
        $actualValue = $actualRequestObject->getEndpoint();
        $this->assertProtobufEquals($endpoint, $actualValue);
        $actualValue = $actualRequestObject->getTransactionDigestHex();
        $this->assertProtobufEquals($transactionDigestHex, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function queryTransactionStateExceptionTest()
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
        $endpoint = 'endpoint1741102485';
        $transactionDigestHex = 'transactionDigestHex-722433503';
        $request = (new QueryTransactionStateRequest())
            ->setEndpoint($endpoint)
            ->setTransactionDigestHex($transactionDigestHex);
        try {
            $gapicClient->queryTransactionState($request);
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
    public function submitOperationalTransactionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $transactionDigestHex = 'transactionDigestHex-722433503';
        $expectedResponse = new SubmitOperationalTransactionResponse();
        $expectedResponse->setTransactionDigestHex($transactionDigestHex);
        $transport->addResponse($expectedResponse);
        // Mock request
        $endpoint = 'endpoint1741102485';
        $serializedSignedOperationalTransaction = '-23';
        $request = (new SubmitOperationalTransactionRequest())
            ->setEndpoint($endpoint)
            ->setSerializedSignedOperationalTransaction($serializedSignedOperationalTransaction);
        $response = $gapicClient->submitOperationalTransaction($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.universalledger.v1.UniversalLedger/SubmitOperationalTransaction',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getEndpoint();
        $this->assertProtobufEquals($endpoint, $actualValue);
        $actualValue = $actualRequestObject->getSerializedSignedOperationalTransaction();
        $this->assertProtobufEquals($serializedSignedOperationalTransaction, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function submitOperationalTransactionExceptionTest()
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
        $endpoint = 'endpoint1741102485';
        $serializedSignedOperationalTransaction = '-23';
        $request = (new SubmitOperationalTransactionRequest())
            ->setEndpoint($endpoint)
            ->setSerializedSignedOperationalTransaction($serializedSignedOperationalTransaction);
        try {
            $gapicClient->submitOperationalTransaction($request);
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
    public function submitTransactionTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $transactionDigestHex = 'transactionDigestHex-722433503';
        $expectedResponse = new SubmitTransactionResponse();
        $expectedResponse->setTransactionDigestHex($transactionDigestHex);
        $transport->addResponse($expectedResponse);
        // Mock request
        $endpoint = 'endpoint1741102485';
        $serializedSignedTransaction = '-42';
        $request = (new SubmitTransactionRequest())
            ->setEndpoint($endpoint)
            ->setSerializedSignedTransaction($serializedSignedTransaction);
        $response = $gapicClient->submitTransaction($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.universalledger.v1.UniversalLedger/SubmitTransaction', $actualFuncCall);
        $actualValue = $actualRequestObject->getEndpoint();
        $this->assertProtobufEquals($endpoint, $actualValue);
        $actualValue = $actualRequestObject->getSerializedSignedTransaction();
        $this->assertProtobufEquals($serializedSignedTransaction, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function submitTransactionExceptionTest()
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
        $endpoint = 'endpoint1741102485';
        $serializedSignedTransaction = '-42';
        $request = (new SubmitTransactionRequest())
            ->setEndpoint($endpoint)
            ->setSerializedSignedTransaction($serializedSignedTransaction);
        try {
            $gapicClient->submitTransaction($request);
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
    public function getEndpointAsyncTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $name2 = 'name2-1052831874';
        $expectedResponse = new Endpoint();
        $expectedResponse->setName($name2);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->endpointName('[PROJECT]', '[LOCATION]', '[ENDPOINT]');
        $request = (new GetEndpointRequest())->setName($formattedName);
        $response = $gapicClient->getEndpointAsync($request)->wait();
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.cloud.universalledger.v1.UniversalLedger/GetEndpoint', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }
}
