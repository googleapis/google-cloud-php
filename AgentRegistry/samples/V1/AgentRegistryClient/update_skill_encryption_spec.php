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

// [START agentregistry_v1_generated_AgentRegistry_UpdateSkillEncryptionSpec_sync]
use Google\ApiCore\ApiException;
use Google\ApiCore\OperationResponse;
use Google\Cloud\AgentRegistry\V1\Client\AgentRegistryClient;
use Google\Cloud\AgentRegistry\V1\SkillEncryptionSpec;
use Google\Cloud\AgentRegistry\V1\UpdateSkillEncryptionSpecRequest;
use Google\Rpc\Status;

/**
 * Updates the customer-managed encryption key (CMEK) configuration for Skills
 * in a specific project and location.
 *
 * This method is only allowed when no Skills exist in the target project and
 * location. If any Skill already exists in the location, the request fails
 * with `FAILED_PRECONDITION`.
 *
 * @param string $formattedSkillEncryptionSpecCryptoKeyName The Cloud KMS CryptoKey resource name used to protect Skill
 *                                                          payloads in this project and location.
 *                                                          This field can be set or updated only when no Skills exist in the target
 *                                                          project and location. Once any Skill exists in the location, updating this
 *                                                          field is rejected with `FAILED_PRECONDITION`.
 *                                                          Format:
 *                                                          `projects/{project}/locations/{location}/keyRings/{keyRing}/cryptoKeys/{cryptoKey}`
 *                                                          Please see {@see AgentRegistryClient::cryptoKeyName()} for help formatting this field.
 */
function update_skill_encryption_spec_sample(
    string $formattedSkillEncryptionSpecCryptoKeyName
): void {
    // Create a client.
    $agentRegistryClient = new AgentRegistryClient();

    // Prepare the request message.
    $skillEncryptionSpec = (new SkillEncryptionSpec())
        ->setCryptoKeyName($formattedSkillEncryptionSpecCryptoKeyName);
    $request = (new UpdateSkillEncryptionSpecRequest())
        ->setSkillEncryptionSpec($skillEncryptionSpec);

    // Call the API and handle any network failures.
    try {
        /** @var OperationResponse $response */
        $response = $agentRegistryClient->updateSkillEncryptionSpec($request);
        $response->pollUntilComplete();

        if ($response->operationSucceeded()) {
            /** @var SkillEncryptionSpec $result */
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
    $formattedSkillEncryptionSpecCryptoKeyName = AgentRegistryClient::cryptoKeyName(
        '[PROJECT]',
        '[LOCATION]',
        '[KEY_RING]',
        '[CRYPTO_KEY]'
    );

    update_skill_encryption_spec_sample($formattedSkillEncryptionSpecCryptoKeyName);
}
// [END agentregistry_v1_generated_AgentRegistry_UpdateSkillEncryptionSpec_sync]
