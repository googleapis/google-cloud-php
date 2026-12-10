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

namespace Google\Cloud\Chronicle\Tests\Unit\V1\Client;

use Google\ApiCore\ApiException;
use Google\ApiCore\CredentialsWrapper;
use Google\ApiCore\Testing\GeneratedTest;
use Google\ApiCore\Testing\MockTransport;
use Google\Cloud\Chronicle\V1\Client\FeaturedContentRuleServiceClient;
use Google\Cloud\Chronicle\V1\FeaturedContentRule;
use Google\Cloud\Chronicle\V1\ListFeaturedContentRulesRequest;
use Google\Cloud\Chronicle\V1\ListFeaturedContentRulesResponse;
use Google\Rpc\Code;
use stdClass;

/**
 * @group chronicle
 *
 * @group gapic
 */
class FeaturedContentRuleServiceClientTest extends GeneratedTest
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

    /** @return FeaturedContentRuleServiceClient */
    private function createClient(array $options = [])
    {
        $options += [
            'credentials' => $this->createCredentials(),
        ];
        return new FeaturedContentRuleServiceClient($options);
    }

    /** @test */
    public function listFeaturedContentRulesTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $nextPageToken = '';
        $featuredContentRulesElement = new FeaturedContentRule();
        $featuredContentRules = [$featuredContentRulesElement];
        $expectedResponse = new ListFeaturedContentRulesResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setFeaturedContentRules($featuredContentRules);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->contentHubName('[PROJECT]', '[LOCATION]', '[INSTANCE]');
        $request = (new ListFeaturedContentRulesRequest())->setParent($formattedParent);
        $response = $gapicClient->listFeaturedContentRules($request);
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getFeaturedContentRules()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.chronicle.v1.FeaturedContentRuleService/ListFeaturedContentRules',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }

    /** @test */
    public function listFeaturedContentRulesExceptionTest()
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
        $formattedParent = $gapicClient->contentHubName('[PROJECT]', '[LOCATION]', '[INSTANCE]');
        $request = (new ListFeaturedContentRulesRequest())->setParent($formattedParent);
        try {
            $gapicClient->listFeaturedContentRules($request);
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
    public function listFeaturedContentRulesAsyncTest()
    {
        $transport = $this->createTransport();
        $gapicClient = $this->createClient([
            'transport' => $transport,
        ]);
        $this->assertTrue($transport->isExhausted());
        // Mock response
        $nextPageToken = '';
        $featuredContentRulesElement = new FeaturedContentRule();
        $featuredContentRules = [$featuredContentRulesElement];
        $expectedResponse = new ListFeaturedContentRulesResponse();
        $expectedResponse->setNextPageToken($nextPageToken);
        $expectedResponse->setFeaturedContentRules($featuredContentRules);
        $transport->addResponse($expectedResponse);
        // Mock request
        $formattedParent = $gapicClient->contentHubName('[PROJECT]', '[LOCATION]', '[INSTANCE]');
        $request = (new ListFeaturedContentRulesRequest())->setParent($formattedParent);
        $response = $gapicClient->listFeaturedContentRulesAsync($request)->wait();
        $this->assertEquals($expectedResponse, $response->getPage()->getResponseObject());
        $resources = iterator_to_array($response->iterateAllElements());
        $this->assertSame(1, count($resources));
        $this->assertEquals($expectedResponse->getFeaturedContentRules()[0], $resources[0]);
        $actualRequests = $transport->popReceivedCalls();
        $this->assertSame(1, count($actualRequests));
        $actualFuncCall = $actualRequests[0]->getFuncCall();
        $actualRequestObject = $actualRequests[0]->getRequestObject();
        $this->assertSame(
            '/google.cloud.chronicle.v1.FeaturedContentRuleService/ListFeaturedContentRules',
            $actualFuncCall
        );
        $actualValue = $actualRequestObject->getParent();
        $this->assertProtobufEquals($formattedParent, $actualValue);
        $this->assertTrue($transport->isExhausted());
    }
}
