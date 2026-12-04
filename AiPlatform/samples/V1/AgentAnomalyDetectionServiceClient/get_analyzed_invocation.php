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

require_once __DIR__ . '/../../../vendor/autoload.php';

// [START aiplatform_v1_generated_AgentAnomalyDetectionService_GetAnalyzedInvocation_sync]
use Google\ApiCore\ApiException;
use Google\Cloud\AIPlatform\V1\AnalyzedInvocation;
use Google\Cloud\AIPlatform\V1\Client\AgentAnomalyDetectionServiceClient;
use Google\Cloud\AIPlatform\V1\GetAnalyzedInvocationRequest;

/**
 * Gets the details of a specific AnalyzedInvocation.
 *
 * @param string $formattedName The name of the AnalyzedInvocation resource.
 *                              Format:
 *                              `projects/{project}/locations/{location}/monitoredAgents/{monitored_agent}/analyzedSessions/{analyzed_session}/analyzedInvocations/{analyzed_invocation}`
 *                              Please see {@see AgentAnomalyDetectionServiceClient::analyzedInvocationName()} for help formatting this field.
 */
function get_analyzed_invocation_sample(string $formattedName): void
{
    // Create a client.
    $agentAnomalyDetectionServiceClient = new AgentAnomalyDetectionServiceClient();

    // Prepare the request message.
    $request = (new GetAnalyzedInvocationRequest())
        ->setName($formattedName);

    // Call the API and handle any network failures.
    try {
        /** @var AnalyzedInvocation $response */
        $response = $agentAnomalyDetectionServiceClient->getAnalyzedInvocation($request);
        printf('Response data: %s' . PHP_EOL, $response->serializeToJsonString());
    } catch (ApiException $ex) {
        printf('Call failed with message: %s' . PHP_EOL, $ex->getMessage());
    }
}

/**
 * Helper to execute the sample.
 *
 * This sample has been automatically generated and should be regarded as a code
 * template only. It will require modifications to work:
 *  - It may require correct/in-range values for request initialization.
 *  - It may require specifying regional endpoints when creating the service client,
 *    please see the apiEndpoint client configuration option for more details.
 */
function callSample(): void
{
    $formattedName = AgentAnomalyDetectionServiceClient::analyzedInvocationName(
        '[PROJECT]',
        '[LOCATION]',
        '[MONITORED_AGENT]',
        '[ANALYZED_SESSION]',
        '[ANALYZED_INVOCATION]'
    );

    get_analyzed_invocation_sample($formattedName);
}
// [END aiplatform_v1_generated_AgentAnomalyDetectionService_GetAnalyzedInvocation_sync]
