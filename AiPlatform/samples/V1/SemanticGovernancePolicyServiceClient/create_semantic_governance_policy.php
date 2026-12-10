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

// [START aiplatform_v1_generated_SemanticGovernancePolicyService_CreateSemanticGovernancePolicy_sync]
use Google\ApiCore\ApiException;
use Google\ApiCore\OperationResponse;
use Google\Cloud\AIPlatform\V1\Client\SemanticGovernancePolicyServiceClient;
use Google\Cloud\AIPlatform\V1\CreateSemanticGovernancePolicyRequest;
use Google\Cloud\AIPlatform\V1\SemanticGovernancePolicy;
use Google\Rpc\Status;

/**
 * Creates a SemanticGovernancePolicy.
 *
 * @param string $formattedParent                                   The resource name of the Location into which to create the
 *                                                                  SemanticGovernancePolicy. Format: `projects/{project}/locations/{location}`
 *                                                                  Please see {@see SemanticGovernancePolicyServiceClient::locationName()} for help formatting this field.
 * @param string $semanticGovernancePolicyNaturalLanguageConstraint The natural language constraint of the SemanticGovernancePolicy.
 * @param string $formattedSemanticGovernancePolicyAgent            The name of the agent in Agent Registry that is affected by this
 *                                                                  policy. Format: `projects/{project}/locations/{location}/agents/{agent}`
 *                                                                  Please see {@see SemanticGovernancePolicyServiceClient::agentName()} for help formatting this field.
 * @param string $semanticGovernancePolicyId                        The ID to use for the SemanticGovernancePolicy, which will become
 *                                                                  the final component of the SemanticGovernancePolicy's resource name.
 *
 *                                                                  This value may be up to 63 characters, and valid characters are
 *                                                                  `[a-z0-9-]`. The first character cannot be a number or hyphen. The last
 *                                                                  character must be a letter or a number.
 */
function create_semantic_governance_policy_sample(
    string $formattedParent,
    string $semanticGovernancePolicyNaturalLanguageConstraint,
    string $formattedSemanticGovernancePolicyAgent,
    string $semanticGovernancePolicyId
): void {
    // Create a client.
    $semanticGovernancePolicyServiceClient = new SemanticGovernancePolicyServiceClient();

    // Prepare the request message.
    $semanticGovernancePolicy = (new SemanticGovernancePolicy())
        ->setNaturalLanguageConstraint($semanticGovernancePolicyNaturalLanguageConstraint)
        ->setAgent($formattedSemanticGovernancePolicyAgent);
    $request = (new CreateSemanticGovernancePolicyRequest())
        ->setParent($formattedParent)
        ->setSemanticGovernancePolicy($semanticGovernancePolicy)
        ->setSemanticGovernancePolicyId($semanticGovernancePolicyId);

    // Call the API and handle any network failures.
    try {
        /** @var OperationResponse $response */
        $response = $semanticGovernancePolicyServiceClient->createSemanticGovernancePolicy($request);
        $response->pollUntilComplete();

        if ($response->operationSucceeded()) {
            /** @var SemanticGovernancePolicy $result */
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
    $formattedParent = SemanticGovernancePolicyServiceClient::locationName('[PROJECT]', '[LOCATION]');
    $semanticGovernancePolicyNaturalLanguageConstraint = '[NATURAL_LANGUAGE_CONSTRAINT]';
    $formattedSemanticGovernancePolicyAgent = SemanticGovernancePolicyServiceClient::agentName(
        '[PROJECT]',
        '[LOCATION]',
        '[AGENT]'
    );
    $semanticGovernancePolicyId = '[SEMANTIC_GOVERNANCE_POLICY_ID]';

    create_semantic_governance_policy_sample(
        $formattedParent,
        $semanticGovernancePolicyNaturalLanguageConstraint,
        $formattedSemanticGovernancePolicyAgent,
        $semanticGovernancePolicyId
    );
}
// [END aiplatform_v1_generated_SemanticGovernancePolicyService_CreateSemanticGovernancePolicy_sync]
