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

namespace Google\Ads\AdManager\Tests\Unit\V1\Client;

use Google\Ads\AdManager\V1\BatchArchiveProposalLineItemsRequest;
use Google\Ads\AdManager\V1\BatchArchiveProposalLineItemsResponse;
use Google\Ads\AdManager\V1\BatchCreateProposalLineItemsRequest;
use Google\Ads\AdManager\V1\BatchCreateProposalLineItemsResponse;
use Google\Ads\AdManager\V1\BatchPauseProposalLineItemsRequest;
use Google\Ads\AdManager\V1\BatchPauseProposalLineItemsResponse;
use Google\Ads\AdManager\V1\BatchReleaseProposalLineItemsRequest;
use Google\Ads\AdManager\V1\BatchReleaseProposalLineItemsResponse;
use Google\Ads\AdManager\V1\BatchReserveProposalLineItemsRequest;
use Google\Ads\AdManager\V1\BatchReserveProposalLineItemsResponse;
use Google\Ads\AdManager\V1\BatchResumeProposalLineItemsRequest;
use Google\Ads\AdManager\V1\BatchResumeProposalLineItemsResponse;
use Google\Ads\AdManager\V1\BatchUnarchiveProposalLineItemsRequest;
use Google\Ads\AdManager\V1\BatchUnarchiveProposalLineItemsResponse;
use Google\Ads\AdManager\V1\BatchUpdateProposalLineItemsRequest;
use Google\Ads\AdManager\V1\BatchUpdateProposalLineItemsResponse;
use Google\Ads\AdManager\V1\Client\ProposalLineItemServiceClient;
use Google\Ads\AdManager\V1\CreateProposalLineItemRequest;
use Google\Ads\AdManager\V1\DealBuyerPermissionTypeEnum\DealBuyerPermissionType;
use Google\Ads\AdManager\V1\GetProposalLineItemRequest;
use Google\Ads\AdManager\V1\LineItemCostTypeEnum\LineItemCostType;
use Google\Ads\AdManager\V1\LineItemTypeEnum\LineItemType;
use Google\Ads\AdManager\V1\ListProposalLineItemsRequest;
use Google\Ads\AdManager\V1\ListProposalLineItemsResponse;
use Google\Ads\AdManager\V1\ProposalLineItem;
use Google\Ads\AdManager\V1\UpdateProposalLineItemRequest;
use Google\ApiCore\ApiException;
use Google\ApiCore\CredentialsWrapper;
use Google\ApiCore\Testing\GeneratedTest;
use Google\ApiCore\Testing\MockTransport;
use Google\Protobuf\Timestamp;
use Google\Rpc\Code;
use stdClass;

/**
 * @group admanager
 *
 * @group gapic
 */
class ProposalLineItemServiceClientTest extends GeneratedTest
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

    /** @return ProposalLineItemServiceClient */
    private function createClient(array $options = [])
    {
        $options += [
            'credentials' => $this->createCredentials(),
        ];
        return new ProposalLineItemServiceClient($options);
    }

    /** @test */
    public function batchArchiveProposalLineItemsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new BatchArchiveProposalLineItemsResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $formattedNames = [$gapicClient->proposalLineItemName('[NETWORK_CODE]', '[PROPOSAL_LINE_ITEM]')];
        $request = (new BatchArchiveProposalLineItemsRequest())->setParent($formattedParent)->setNames($formattedNames);
        $response = $gapicClient->batchArchiveProposalLineItems($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.ads.admanager.v1.ProposalLineItemService/BatchArchiveProposalLineItems',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getNames();
        $this->assertProtobufEquals($formattedNames, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function batchArchiveProposalLineItemsExceptionTest()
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
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $formattedNames = [$gapicClient->proposalLineItemName('[NETWORK_CODE]', '[PROPOSAL_LINE_ITEM]')];
        $request = (new BatchArchiveProposalLineItemsRequest())->setParent($formattedParent)->setNames($formattedNames);
        try {
            $gapicClient->batchArchiveProposalLineItems($request);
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
    public function batchCreateProposalLineItemsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new BatchCreateProposalLineItemsResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $requests = [];
        $request = (new BatchCreateProposalLineItemsRequest())->setParent($formattedParent)->setRequests($requests);
        $response = $gapicClient->batchCreateProposalLineItems($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.ads.admanager.v1.ProposalLineItemService/BatchCreateProposalLineItems',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getRequests();
        $this->assertProtobufEquals($requests, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function batchCreateProposalLineItemsExceptionTest()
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
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $requests = [];
        $request = (new BatchCreateProposalLineItemsRequest())->setParent($formattedParent)->setRequests($requests);
        try {
            $gapicClient->batchCreateProposalLineItems($request);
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
    public function batchPauseProposalLineItemsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new BatchPauseProposalLineItemsResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $formattedNames = [$gapicClient->proposalLineItemName('[NETWORK_CODE]', '[PROPOSAL_LINE_ITEM]')];
        $reason = 'reason-934964668';
        $request = (new BatchPauseProposalLineItemsRequest())
            ->setParent($formattedParent)
            ->setNames($formattedNames)
            ->setReason($reason);
        $response = $gapicClient->batchPauseProposalLineItems($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.ads.admanager.v1.ProposalLineItemService/BatchPauseProposalLineItems',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getNames();
        $this->assertProtobufEquals($formattedNames, $actualValue);
        $actualValue = $actualRequestObject->getReason();
        $this->assertProtobufEquals($reason, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function batchPauseProposalLineItemsExceptionTest()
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
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $formattedNames = [$gapicClient->proposalLineItemName('[NETWORK_CODE]', '[PROPOSAL_LINE_ITEM]')];
        $reason = 'reason-934964668';
        $request = (new BatchPauseProposalLineItemsRequest())
            ->setParent($formattedParent)
            ->setNames($formattedNames)
            ->setReason($reason);
        try {
            $gapicClient->batchPauseProposalLineItems($request);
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
    public function batchReleaseProposalLineItemsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new BatchReleaseProposalLineItemsResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $formattedNames = [$gapicClient->proposalLineItemName('[NETWORK_CODE]', '[PROPOSAL_LINE_ITEM]')];
        $request = (new BatchReleaseProposalLineItemsRequest())->setParent($formattedParent)->setNames($formattedNames);
        $response = $gapicClient->batchReleaseProposalLineItems($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.ads.admanager.v1.ProposalLineItemService/BatchReleaseProposalLineItems',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getNames();
        $this->assertProtobufEquals($formattedNames, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function batchReleaseProposalLineItemsExceptionTest()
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
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $formattedNames = [$gapicClient->proposalLineItemName('[NETWORK_CODE]', '[PROPOSAL_LINE_ITEM]')];
        $request = (new BatchReleaseProposalLineItemsRequest())->setParent($formattedParent)->setNames($formattedNames);
        try {
            $gapicClient->batchReleaseProposalLineItems($request);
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
    public function batchReserveProposalLineItemsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new BatchReserveProposalLineItemsResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $formattedNames = [$gapicClient->proposalLineItemName('[NETWORK_CODE]', '[PROPOSAL_LINE_ITEM]')];
        $request = (new BatchReserveProposalLineItemsRequest())->setParent($formattedParent)->setNames($formattedNames);
        $response = $gapicClient->batchReserveProposalLineItems($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.ads.admanager.v1.ProposalLineItemService/BatchReserveProposalLineItems',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getNames();
        $this->assertProtobufEquals($formattedNames, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function batchReserveProposalLineItemsExceptionTest()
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
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $formattedNames = [$gapicClient->proposalLineItemName('[NETWORK_CODE]', '[PROPOSAL_LINE_ITEM]')];
        $request = (new BatchReserveProposalLineItemsRequest())->setParent($formattedParent)->setNames($formattedNames);
        try {
            $gapicClient->batchReserveProposalLineItems($request);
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
    public function batchResumeProposalLineItemsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new BatchResumeProposalLineItemsResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $formattedNames = [$gapicClient->proposalLineItemName('[NETWORK_CODE]', '[PROPOSAL_LINE_ITEM]')];
        $request = (new BatchResumeProposalLineItemsRequest())->setParent($formattedParent)->setNames($formattedNames);
        $response = $gapicClient->batchResumeProposalLineItems($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.ads.admanager.v1.ProposalLineItemService/BatchResumeProposalLineItems',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getNames();
        $this->assertProtobufEquals($formattedNames, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function batchResumeProposalLineItemsExceptionTest()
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
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $formattedNames = [$gapicClient->proposalLineItemName('[NETWORK_CODE]', '[PROPOSAL_LINE_ITEM]')];
        $request = (new BatchResumeProposalLineItemsRequest())->setParent($formattedParent)->setNames($formattedNames);
        try {
            $gapicClient->batchResumeProposalLineItems($request);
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
    public function batchUnarchiveProposalLineItemsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new BatchUnarchiveProposalLineItemsResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $formattedNames = [$gapicClient->proposalLineItemName('[NETWORK_CODE]', '[PROPOSAL_LINE_ITEM]')];
        $request = (new BatchUnarchiveProposalLineItemsRequest())
            ->setParent($formattedParent)
            ->setNames($formattedNames);
        $response = $gapicClient->batchUnarchiveProposalLineItems($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.ads.admanager.v1.ProposalLineItemService/BatchUnarchiveProposalLineItems',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getNames();
        $this->assertProtobufEquals($formattedNames, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function batchUnarchiveProposalLineItemsExceptionTest()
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
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $formattedNames = [$gapicClient->proposalLineItemName('[NETWORK_CODE]', '[PROPOSAL_LINE_ITEM]')];
        $request = (new BatchUnarchiveProposalLineItemsRequest())
            ->setParent($formattedParent)
            ->setNames($formattedNames);
        try {
            $gapicClient->batchUnarchiveProposalLineItems($request);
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
    public function batchUpdateProposalLineItemsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new BatchUpdateProposalLineItemsResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $requests = [];
        $request = (new BatchUpdateProposalLineItemsRequest())->setParent($formattedParent)->setRequests($requests);
        $response = $gapicClient->batchUpdateProposalLineItems($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.ads.admanager.v1.ProposalLineItemService/BatchUpdateProposalLineItems',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getRequests();
        $this->assertProtobufEquals($requests, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function batchUpdateProposalLineItemsExceptionTest()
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
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $requests = [];
        $request = (new BatchUpdateProposalLineItemsRequest())->setParent($formattedParent)->setRequests($requests);
        try {
            $gapicClient->batchUpdateProposalLineItems($request);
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
    public function createProposalLineItemTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $name = 'name3373707';
        $proposal = 'proposal-992843022';
        $displayName = 'displayName1615086568';
        $notes = 'notes105008833';
        $archived = true;
        $contractedUnitsBought = 424175607;
        $lineItem = 'lineItem-1796383618';
        $lineItemPriority = 107838533;
        $enabledForSameAdvertiserException = true;
        $sold = true;
        $additionalTerms = 'additionalTerms638102383';
        $estimatedMinimumImpressions = 1341091754;
        $pauseReason = 'pauseReason1849354413';
        $expectedResponse = new ProposalLineItem();
        $expectedResponse->setName($name);
        $expectedResponse->setProposal($proposal);
        $expectedResponse->setDisplayName($displayName);
        $expectedResponse->setNotes($notes);
        $expectedResponse->setArchived($archived);
        $expectedResponse->setContractedUnitsBought($contractedUnitsBought);
        $expectedResponse->setLineItem($lineItem);
        $expectedResponse->setLineItemPriority($lineItemPriority);
        $expectedResponse->setEnabledForSameAdvertiserException($enabledForSameAdvertiserException);
        $expectedResponse->setSold($sold);
        $expectedResponse->setAdditionalTerms($additionalTerms);
        $expectedResponse->setEstimatedMinimumImpressions($estimatedMinimumImpressions);
        $expectedResponse->setPauseReason($pauseReason);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $proposalLineItem = new ProposalLineItem();
        $proposalLineItemProposal = $gapicClient->proposalName('[NETWORK_CODE]', '[PROPOSAL]');
        $proposalLineItem->setProposal($proposalLineItemProposal);
        $proposalLineItemDisplayName = 'proposalLineItemDisplayName127782516';
        $proposalLineItem->setDisplayName($proposalLineItemDisplayName);
        $proposalLineItemStartTime = new Timestamp();
        $proposalLineItem->setStartTime($proposalLineItemStartTime);
        $proposalLineItemBuyerPermissionType = DealBuyerPermissionType::DEAL_BUYER_PERMISSION_TYPE_UNSPECIFIED;
        $proposalLineItem->setBuyerPermissionType($proposalLineItemBuyerPermissionType);
        $proposalLineItemLineItemType = LineItemType::LINE_ITEM_TYPE_UNSPECIFIED;
        $proposalLineItem->setLineItemType($proposalLineItemLineItemType);
        $proposalLineItemCostType = LineItemCostType::LINE_ITEM_COST_TYPE_UNSPECIFIED;
        $proposalLineItem->setCostType($proposalLineItemCostType);
        $proposalLineItemCreativePlaceholders = [];
        $proposalLineItem->setCreativePlaceholders($proposalLineItemCreativePlaceholders);
        $request = (new CreateProposalLineItemRequest())
            ->setParent($formattedParent)
            ->setProposalLineItem($proposalLineItem);
        $response = $gapicClient->createProposalLineItem($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.ads.admanager.v1.ProposalLineItemService/CreateProposalLineItem', $actualFuncCall);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getProposalLineItem();
        $this->assertProtobufEquals($proposalLineItem, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function createProposalLineItemExceptionTest()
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
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $proposalLineItem = new ProposalLineItem();
        $proposalLineItemProposal = $gapicClient->proposalName('[NETWORK_CODE]', '[PROPOSAL]');
        $proposalLineItem->setProposal($proposalLineItemProposal);
        $proposalLineItemDisplayName = 'proposalLineItemDisplayName127782516';
        $proposalLineItem->setDisplayName($proposalLineItemDisplayName);
        $proposalLineItemStartTime = new Timestamp();
        $proposalLineItem->setStartTime($proposalLineItemStartTime);
        $proposalLineItemBuyerPermissionType = DealBuyerPermissionType::DEAL_BUYER_PERMISSION_TYPE_UNSPECIFIED;
        $proposalLineItem->setBuyerPermissionType($proposalLineItemBuyerPermissionType);
        $proposalLineItemLineItemType = LineItemType::LINE_ITEM_TYPE_UNSPECIFIED;
        $proposalLineItem->setLineItemType($proposalLineItemLineItemType);
        $proposalLineItemCostType = LineItemCostType::LINE_ITEM_COST_TYPE_UNSPECIFIED;
        $proposalLineItem->setCostType($proposalLineItemCostType);
        $proposalLineItemCreativePlaceholders = [];
        $proposalLineItem->setCreativePlaceholders($proposalLineItemCreativePlaceholders);
        $request = (new CreateProposalLineItemRequest())
            ->setParent($formattedParent)
            ->setProposalLineItem($proposalLineItem);
        try {
            $gapicClient->createProposalLineItem($request);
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
    public function getProposalLineItemTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $name2 = 'name2-1052831874';
        $proposal = 'proposal-992843022';
        $displayName = 'displayName1615086568';
        $notes = 'notes105008833';
        $archived = true;
        $contractedUnitsBought = 424175607;
        $lineItem = 'lineItem-1796383618';
        $lineItemPriority = 107838533;
        $enabledForSameAdvertiserException = true;
        $sold = true;
        $additionalTerms = 'additionalTerms638102383';
        $estimatedMinimumImpressions = 1341091754;
        $pauseReason = 'pauseReason1849354413';
        $expectedResponse = new ProposalLineItem();
        $expectedResponse->setName($name2);
        $expectedResponse->setProposal($proposal);
        $expectedResponse->setDisplayName($displayName);
        $expectedResponse->setNotes($notes);
        $expectedResponse->setArchived($archived);
        $expectedResponse->setContractedUnitsBought($contractedUnitsBought);
        $expectedResponse->setLineItem($lineItem);
        $expectedResponse->setLineItemPriority($lineItemPriority);
        $expectedResponse->setEnabledForSameAdvertiserException($enabledForSameAdvertiserException);
        $expectedResponse->setSold($sold);
        $expectedResponse->setAdditionalTerms($additionalTerms);
        $expectedResponse->setEstimatedMinimumImpressions($estimatedMinimumImpressions);
        $expectedResponse->setPauseReason($pauseReason);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedName = $gapicClient->proposalLineItemName('[NETWORK_CODE]', '[PROPOSAL_LINE_ITEM]');
        $request = (new GetProposalLineItemRequest())->setName($formattedName);
        $response = $gapicClient->getProposalLineItem($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.ads.admanager.v1.ProposalLineItemService/GetProposalLineItem', $actualFuncCall);
        $actualValue = $actualRequestObject->getName();
        $this->assertProtobufEquals($formattedName, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function getProposalLineItemExceptionTest()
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
        $formattedName = $gapicClient->proposalLineItemName('[NETWORK_CODE]', '[PROPOSAL_LINE_ITEM]');
        $request = (new GetProposalLineItemRequest())->setName($formattedName);
        try {
            $gapicClient->getProposalLineItem($request);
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
    public function listProposalLineItemsTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $nextPageToken = '';
        $totalSize = 705419236;
        $proposalLineItemsElement = new ProposalLineItem();
        $proposalLineItems = [$proposalLineItemsElement];
        $expectedResponse = new ListProposalLineItemsResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setTotalSize($totalSize);
        $expectedResponse->setProposalLineItems($proposalLineItems);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $request = (new ListProposalLineItemsRequest())->setParent($formattedParent);
        $response = $gapicClient->listProposalLineItems($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getProposalLineItems()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.ads.admanager.v1.ProposalLineItemService/ListProposalLineItems', $actualFuncCall);
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function listProposalLineItemsExceptionTest()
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
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $request = (new ListProposalLineItemsRequest())->setParent($formattedParent);
        try {
            $gapicClient->listProposalLineItems($request);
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
    public function updateProposalLineItemTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $name = 'name3373707';
        $proposal = 'proposal-992843022';
        $displayName = 'displayName1615086568';
        $notes = 'notes105008833';
        $archived = true;
        $contractedUnitsBought = 424175607;
        $lineItem = 'lineItem-1796383618';
        $lineItemPriority = 107838533;
        $enabledForSameAdvertiserException = true;
        $sold = true;
        $additionalTerms = 'additionalTerms638102383';
        $estimatedMinimumImpressions = 1341091754;
        $pauseReason = 'pauseReason1849354413';
        $expectedResponse = new ProposalLineItem();
        $expectedResponse->setName($name);
        $expectedResponse->setProposal($proposal);
        $expectedResponse->setDisplayName($displayName);
        $expectedResponse->setNotes($notes);
        $expectedResponse->setArchived($archived);
        $expectedResponse->setContractedUnitsBought($contractedUnitsBought);
        $expectedResponse->setLineItem($lineItem);
        $expectedResponse->setLineItemPriority($lineItemPriority);
        $expectedResponse->setEnabledForSameAdvertiserException($enabledForSameAdvertiserException);
        $expectedResponse->setSold($sold);
        $expectedResponse->setAdditionalTerms($additionalTerms);
        $expectedResponse->setEstimatedMinimumImpressions($estimatedMinimumImpressions);
        $expectedResponse->setPauseReason($pauseReason);
        $transport->addResponse($expectedResponse);
        // Mock request
        $proposalLineItem = new ProposalLineItem();
        $proposalLineItemProposal = $gapicClient->proposalName('[NETWORK_CODE]', '[PROPOSAL]');
        $proposalLineItem->setProposal($proposalLineItemProposal);
        $proposalLineItemDisplayName = 'proposalLineItemDisplayName127782516';
        $proposalLineItem->setDisplayName($proposalLineItemDisplayName);
        $proposalLineItemStartTime = new Timestamp();
        $proposalLineItem->setStartTime($proposalLineItemStartTime);
        $proposalLineItemBuyerPermissionType = DealBuyerPermissionType::DEAL_BUYER_PERMISSION_TYPE_UNSPECIFIED;
        $proposalLineItem->setBuyerPermissionType($proposalLineItemBuyerPermissionType);
        $proposalLineItemLineItemType = LineItemType::LINE_ITEM_TYPE_UNSPECIFIED;
        $proposalLineItem->setLineItemType($proposalLineItemLineItemType);
        $proposalLineItemCostType = LineItemCostType::LINE_ITEM_COST_TYPE_UNSPECIFIED;
        $proposalLineItem->setCostType($proposalLineItemCostType);
        $proposalLineItemCreativePlaceholders = [];
        $proposalLineItem->setCreativePlaceholders($proposalLineItemCreativePlaceholders);
        $request = (new UpdateProposalLineItemRequest())->setProposalLineItem($proposalLineItem);
        $response = $gapicClient->updateProposalLineItem($request);
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame('/google.ads.admanager.v1.ProposalLineItemService/UpdateProposalLineItem', $actualFuncCall);
        $actualValue = $actualRequestObject->getProposalLineItem();
        $this->assertProtobufEquals($proposalLineItem, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function updateProposalLineItemExceptionTest()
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
        $proposalLineItem = new ProposalLineItem();
        $proposalLineItemProposal = $gapicClient->proposalName('[NETWORK_CODE]', '[PROPOSAL]');
        $proposalLineItem->setProposal($proposalLineItemProposal);
        $proposalLineItemDisplayName = 'proposalLineItemDisplayName127782516';
        $proposalLineItem->setDisplayName($proposalLineItemDisplayName);
        $proposalLineItemStartTime = new Timestamp();
        $proposalLineItem->setStartTime($proposalLineItemStartTime);
        $proposalLineItemBuyerPermissionType = DealBuyerPermissionType::DEAL_BUYER_PERMISSION_TYPE_UNSPECIFIED;
        $proposalLineItem->setBuyerPermissionType($proposalLineItemBuyerPermissionType);
        $proposalLineItemLineItemType = LineItemType::LINE_ITEM_TYPE_UNSPECIFIED;
        $proposalLineItem->setLineItemType($proposalLineItemLineItemType);
        $proposalLineItemCostType = LineItemCostType::LINE_ITEM_COST_TYPE_UNSPECIFIED;
        $proposalLineItem->setCostType($proposalLineItemCostType);
        $proposalLineItemCreativePlaceholders = [];
        $proposalLineItem->setCreativePlaceholders($proposalLineItemCreativePlaceholders);
        $request = (new UpdateProposalLineItemRequest())->setProposalLineItem($proposalLineItem);
        try {
            $gapicClient->updateProposalLineItem($request);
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
    public function batchArchiveProposalLineItemsAsyncTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $expectedResponse = new BatchArchiveProposalLineItemsResponse();
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->networkName('[NETWORK_CODE]');
        $formattedNames = [$gapicClient->proposalLineItemName('[NETWORK_CODE]', '[PROPOSAL_LINE_ITEM]')];
        $request = (new BatchArchiveProposalLineItemsRequest())->setParent($formattedParent)->setNames($formattedNames);
        $response = $gapicClient->batchArchiveProposalLineItemsAsync($request)->wait();
        $this->assertEquals($expectedResponse, $response);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.ads.admanager.v1.ProposalLineItemService/BatchArchiveProposalLineItems',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $actualValue = $actualRequestObject->getNames();
        $this->assertProtobufEquals($formattedNames, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }
}
