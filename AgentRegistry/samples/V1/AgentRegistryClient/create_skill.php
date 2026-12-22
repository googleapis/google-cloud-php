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

// [START agentregistry_v1_generated_AgentRegistry_CreateSkill_sync]
use Google\ApiCore\ApiException;
use Google\ApiCore\OperationResponse;
use Google\Cloud\AgentRegistry\V1\Client\AgentRegistryClient;
use Google\Cloud\AgentRegistry\V1\CreateSkillRequest;
use Google\Cloud\AgentRegistry\V1\Skill;
use Google\Cloud\AgentRegistry\V1\Skill\TargetState;
use Google\Cloud\AgentRegistry\V1\Skill\Type;
use Google\Rpc\Status;

/**
 * =========================================================================
 * # Skills Collection APIs
 *
 * Creates a Skill resource container, optionally publishing the initial
 * SkillRevision inline in a single, atomic CRUD roundtrip.
 *
 * @param string $formattedParent  The project and location location to bootstrap. Please see
 *                                 {@see AgentRegistryClient::locationName()} for help formatting this field.
 * @param string $skillId          Custom, user-defined unique container identifier.
 *                                 Must be unique within the parent project and location.
 *                                 This value should be 4-64 characters, and valid characters
 *                                 are `/[a-z][0-9]-/`.
 * @param int    $skillType        Structural deployment type (SIMPLE leaf vs COMPOSITE bundle).
 * @param int    $skillTargetState User-managed target state of the skill.
 */
function create_skill_sample(
    string $formattedParent,
    string $skillId,
    int $skillType,
    int $skillTargetState
): void {
    // Create a client.
    $agentRegistryClient = new AgentRegistryClient();

    // Prepare the request message.
    $skill = (new Skill())
        ->setType($skillType)
        ->setTargetState($skillTargetState);
    $request = (new CreateSkillRequest())
        ->setParent($formattedParent)
        ->setSkillId($skillId)
        ->setSkill($skill);

    // Call the API and handle any network failures.
    try {
        /** @var OperationResponse $response */
        $response = $agentRegistryClient->createSkill($request);
        $response->pollUntilComplete();

        if ($response->operationSucceeded()) {
            /** @var Skill $result */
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
    $formattedParent = AgentRegistryClient::locationName('[PROJECT]', '[LOCATION]');
    $skillId = '[SKILL_ID]';
    $skillType = Type::TYPE_UNSPECIFIED;
    $skillTargetState = TargetState::TARGET_STATE_UNSPECIFIED;

    create_skill_sample($formattedParent, $skillId, $skillType, $skillTargetState);
}
// [END agentregistry_v1_generated_AgentRegistry_CreateSkill_sync]
