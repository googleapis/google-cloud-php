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

// [START agentregistry_v1_generated_AgentRegistry_CreateSkillRevision_sync]
use Google\ApiCore\ApiException;
use Google\ApiCore\OperationResponse;
use Google\Cloud\AgentRegistry\V1\Client\AgentRegistryClient;
use Google\Cloud\AgentRegistry\V1\CreateSkillRevisionRequest;
use Google\Cloud\AgentRegistry\V1\SkillRevision;
use Google\Rpc\Status;

/**
 * Creates a new immutable revision and triggers validation pipelines.
 *
 * @param string $formattedParent Parent logical container name. Please see
 *                                {@see AgentRegistryClient::skillName()} for help formatting this field.
 */
function create_skill_revision_sample(string $formattedParent): void
{
    // Create a client.
    $agentRegistryClient = new AgentRegistryClient();

    // Prepare the request message.
    $skillRevision = new SkillRevision();
    $request = (new CreateSkillRevisionRequest())
        ->setParent($formattedParent)
        ->setSkillRevision($skillRevision);

    // Call the API and handle any network failures.
    try {
        /** @var OperationResponse $response */
        $response = $agentRegistryClient->createSkillRevision($request);
        $response->pollUntilComplete();

        if ($response->operationSucceeded()) {
            /** @var SkillRevision $result */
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
    $formattedParent = AgentRegistryClient::skillName('[PROJECT]', '[LOCATION]', '[SKILL]');

    create_skill_revision_sample($formattedParent);
}
// [END agentregistry_v1_generated_AgentRegistry_CreateSkillRevision_sync]
