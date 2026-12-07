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

// [START aiplatform_v1_generated_AgentAnomalyDetectionService_AggregateAnalyzedSessions_sync]
use Google\ApiCore\ApiException;
use Google\ApiCore\PagedListResponse;
use Google\Cloud\AIPlatform\V1\AggregateAnalyzedSessionsRequest;
use Google\Cloud\AIPlatform\V1\AggregateAnalyzedSessionsResponse\AgentAggregate;
use Google\Cloud\AIPlatform\V1\Client\AgentAnomalyDetectionServiceClient;

/**
 * Aggregates AnalyzedSessions across MonitoredAgents.
 *
 * To aggregate across all MonitoredAgents in a
 * location, use the following format for the parent field:
 * `projects/{project}/locations/{location}/monitoredAgents/-`
 *
 * @param string $formattedParent The parent MonitoredAgent resource. Use the `-` wildcard
 *                                for the monitored_agent segment to aggregate across multiple agents in the
 *                                location.
 *                                Format:
 *                                `projects/{project}/locations/{location}/monitoredAgents/{monitored_agent}`
 *                                Please see {@see AgentAnomalyDetectionServiceClient::monitoredAgentName()} for help formatting this field.
 */
function aggregate_analyzed_sessions_sample(string $formattedParent): void
{
    // Create a client.
    $agentAnomalyDetectionServiceClient = new AgentAnomalyDetectionServiceClient();

    // Prepare the request message.
    $request = (new AggregateAnalyzedSessionsRequest())
        ->setParent($formattedParent);

    // Call the API and handle any network failures.
    try {
        /** @var PagedListResponse $response */
        $response = $agentAnomalyDetectionServiceClient->aggregateAnalyzedSessions($request);

        /** @var AgentAggregate $element */
        foreach ($response as $element) {
            printf('Element data: %s' . PHP_EOL, $element->serializeToJsonString());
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
    $formattedParent = AgentAnomalyDetectionServiceClient::monitoredAgentName(
        '[PROJECT]',
        '[LOCATION]',
        '[MONITORED_AGENT]'
    );

    aggregate_analyzed_sessions_sample($formattedParent);
}
// [END aiplatform_v1_generated_AgentAnomalyDetectionService_AggregateAnalyzedSessions_sync]
