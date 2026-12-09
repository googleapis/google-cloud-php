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

// [START agentregistry_v1_generated_AgentRegistry_GetSkillEncryptionSpec_sync]
use Google\ApiCore\ApiException;
use Google\Cloud\AgentRegistry\V1\Client\AgentRegistryClient;
use Google\Cloud\AgentRegistry\V1\GetSkillEncryptionSpecRequest;
use Google\Cloud\AgentRegistry\V1\SkillEncryptionSpec;

/**
 * =========================================================================
 * # Skill Encryption Spec Service Methods
 *
 * Gets the customer-managed encryption key (CMEK) configuration for Skills in
 * a specific project and location.
 *
 * @param string $formattedName The name of the SkillEncryptionSpec to retrieve.
 *                              Format: `projects/{project}/locations/{location}/skillEncryptionSpec`. Please see
 *                              {@see AgentRegistryClient::skillEncryptionSpecName()} for help formatting this field.
 */
function get_skill_encryption_spec_sample(string $formattedName): void
{
    // Create a client.
    $agentRegistryClient = new AgentRegistryClient();

    // Prepare the request message.
    $request = (new GetSkillEncryptionSpecRequest())
        ->setName($formattedName);

    // Call the API and handle any network failures.
    try {
        /** @var SkillEncryptionSpec $response */
        $response = $agentRegistryClient->getSkillEncryptionSpec($request);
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
    $formattedName = AgentRegistryClient::skillEncryptionSpecName('[PROJECT]', '[LOCATION]');

    get_skill_encryption_spec_sample($formattedName);
}
// [END agentregistry_v1_generated_AgentRegistry_GetSkillEncryptionSpec_sync]
