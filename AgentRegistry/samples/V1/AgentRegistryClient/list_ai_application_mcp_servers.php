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

// [START agentregistry_v1_generated_AgentRegistry_ListAiApplicationMcpServers_sync]
use Google\ApiCore\ApiException;
use Google\ApiCore\PagedListResponse;
use Google\Cloud\AgentRegistry\V1\Client\AgentRegistryClient;
use Google\Cloud\AgentRegistry\V1\ListAiApplicationMcpServersRequest;
use Google\Cloud\AgentRegistry\V1\McpServer;

/**
 * Lists McpServers under an AI Application.
 *
 * @param string $formattedParent Parent value (AI Application) for
 *                                ListAiApplicationMcpServersRequest.
 *                                Format:
 *                                `projects/{project}/locations/{location}/aiApplications/{ai_application}`
 *                                Please see {@see AgentRegistryClient::aiApplicationName()} for help formatting this field.
 */
function list_ai_application_mcp_servers_sample(string $formattedParent): void
{
    // Create a client.
    $agentRegistryClient = new AgentRegistryClient();

    // Prepare the request message.
    $request = (new ListAiApplicationMcpServersRequest())
        ->setParent($formattedParent);

    // Call the API and handle any network failures.
    try {
        /** @var PagedListResponse $response */
        $response = $agentRegistryClient->listAiApplicationMcpServers($request);

        /** @var McpServer $element */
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
    $formattedParent = AgentRegistryClient::aiApplicationName(
        '[PROJECT]',
        '[LOCATION]',
        '[AI_APPLICATION]'
    );

    list_ai_application_mcp_servers_sample($formattedParent);
}
// [END agentregistry_v1_generated_AgentRegistry_ListAiApplicationMcpServers_sync]
