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

// [START aiplatform_v1_generated_AgentAnomalyDetectionService_CreateAgentAnomalyDetectionScope_sync]
use Google\ApiCore\ApiException;
use Google\ApiCore\OperationResponse;
use Google\Cloud\AIPlatform\V1\AgentAnomalyDetectionScope;
use Google\Cloud\AIPlatform\V1\Client\AgentAnomalyDetectionServiceClient;
use Google\Cloud\AIPlatform\V1\CreateAgentAnomalyDetectionScopeRequest;
use Google\Rpc\Status;

/**
 * Creates a new AgentAnomalyDetectionScope.
 *
 * @param string $formattedParent                                       The resource name of the Location to create the
 *                                                                      AgentAnomalyDetectionScope in. Format:
 *                                                                      `projects/{project}/locations/{location}`
 *                                                                      Please see {@see AgentAnomalyDetectionServiceClient::locationName()} for help formatting this field.
 * @param string $agentAnomalyDetectionScopeLogBucketsElement           Customer-owned Cloud Logging bucket resource names attached to
 *                                                                      this scope. Specify exactly one bucket, in the same project as this scope.
 *                                                                      Format: `projects/{project}/locations/{location}/buckets/{bucket}`.
 * @param string $agentAnomalyDetectionScopeObservabilityBucketsElement Customer-owned Cloud Observability datasets attached to this
 *                                                                      scope. Each value is the resource name of a dataset in an Observability
 *                                                                      bucket, such as the `Spans` dataset in the `_Trace` bucket. Specify
 *                                                                      exactly one dataset, in the same project as this scope.
 *                                                                      Format:
 *                                                                      `projects/{project}/locations/{location}/buckets/{bucket}/datasets/{dataset}`.
 * @param string $agentAnomalyDetectionScopeId                          The ID to use for the AgentAnomalyDetectionScope, which will
 *                                                                      become the final component of the AgentAnomalyDetectionScope's resource
 *                                                                      name.
 *
 *                                                                      This value should be 1-63 characters, and valid characters
 *                                                                      are /[a-z]([a-z0-9-]{0,61}[a-z0-9])?/.
 */
function create_agent_anomaly_detection_scope_sample(
    string $formattedParent,
    string $agentAnomalyDetectionScopeLogBucketsElement,
    string $agentAnomalyDetectionScopeObservabilityBucketsElement,
    string $agentAnomalyDetectionScopeId
): void {
    // Create a client.
    $agentAnomalyDetectionServiceClient = new AgentAnomalyDetectionServiceClient();

    // Prepare the request message.
    $agentAnomalyDetectionScopeLogBuckets = [$agentAnomalyDetectionScopeLogBucketsElement];
    $agentAnomalyDetectionScopeObservabilityBuckets = [$agentAnomalyDetectionScopeObservabilityBucketsElement];
    $agentAnomalyDetectionScope = (new AgentAnomalyDetectionScope())
        ->setLogBuckets($agentAnomalyDetectionScopeLogBuckets)
        ->setObservabilityBuckets($agentAnomalyDetectionScopeObservabilityBuckets);
    $request = (new CreateAgentAnomalyDetectionScopeRequest())
        ->setParent($formattedParent)
        ->setAgentAnomalyDetectionScope($agentAnomalyDetectionScope)
        ->setAgentAnomalyDetectionScopeId($agentAnomalyDetectionScopeId);

    // Call the API and handle any network failures.
    try {
        /** @var OperationResponse $response */
        $response = $agentAnomalyDetectionServiceClient->createAgentAnomalyDetectionScope($request);
        $response->pollUntilComplete();

        if ($response->operationSucceeded()) {
            /** @var AgentAnomalyDetectionScope $result */
            $result = $response->getResult();
            printf('Operation successful with response data: %s' . PHP_EOL, $result->serializeToJsonString());
        } else {
            /** @var Status $error */
            $error = $response->getError();
            printf('Operation failed with error data: %s' . PHP_EOL, $error->serializeToJsonString());
        }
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
    $formattedParent = AgentAnomalyDetectionServiceClient::locationName('[PROJECT]', '[LOCATION]');
    $agentAnomalyDetectionScopeLogBucketsElement = '[LOG_BUCKETS]';
    $agentAnomalyDetectionScopeObservabilityBucketsElement = '[OBSERVABILITY_BUCKETS]';
    $agentAnomalyDetectionScopeId = '[AGENT_ANOMALY_DETECTION_SCOPE_ID]';

    create_agent_anomaly_detection_scope_sample(
        $formattedParent,
        $agentAnomalyDetectionScopeLogBucketsElement,
        $agentAnomalyDetectionScopeObservabilityBucketsElement,
        $agentAnomalyDetectionScopeId
    );
}
// [END aiplatform_v1_generated_AgentAnomalyDetectionService_CreateAgentAnomalyDetectionScope_sync]
