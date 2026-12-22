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

// [START apihub_v1_generated_Provisioning_UpdateApiHubInstance_sync]
use Google\ApiCore\ApiException;
use Google\ApiCore\OperationResponse;
use Google\Cloud\ApiHub\V1\ApiHubInstance;
use Google\Cloud\ApiHub\V1\ApiHubInstance\Config;
use Google\Cloud\ApiHub\V1\Client\ProvisioningClient;
use Google\Cloud\ApiHub\V1\UpdateApiHubInstanceRequest;
use Google\Protobuf\FieldMask;
use Google\Rpc\Status;

/**
 * Update an Api Hub instance. The following fields in the
 * [ApiHubInstance][google.cloud.apihub.v1.ApiHubInstance] can be updated:
 *
 * * [disable_search][ApiHubInstance.config.disable_search]
 * * [vertex_location][ApiHubInstance.config.vertex_location]
 * * [agent_registry_sync_config][ApiHubInstance.config.agent_registry_sync_config]
 *
 * The
 * [update_mask][google.cloud.apihub.v1.UpdateApiHubInstanceRequest.update_mask]
 * should be used to specify the fields being updated.
 *
 * This sample has been automatically generated and should be regarded as a code
 * template only. It will require modifications to work:
 *  - It may require correct/in-range values for request initialization.
 *  - It may require specifying regional endpoints when creating the service client,
 *    please see the apiEndpoint client configuration option for more details.
 */
function update_api_hub_instance_sample(): void
{
    // Create a client.
    $provisioningClient = new ProvisioningClient();

    // Prepare the request message.
    $apiHubInstanceConfig = new Config();
    $apiHubInstance = (new ApiHubInstance())
        ->setConfig($apiHubInstanceConfig);
    $updateMask = new FieldMask();
    $request = (new UpdateApiHubInstanceRequest())
        ->setApiHubInstance($apiHubInstance)
        ->setUpdateMask($updateMask);

    // Call the API and handle any network failures.
    try {
        /** @var OperationResponse $response */
        $response = $provisioningClient->updateApiHubInstance($request);
        $response->pollUntilComplete();

        if ($response->operationSucceeded()) {
            /** @var ApiHubInstance $result */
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
// [END apihub_v1_generated_Provisioning_UpdateApiHubInstance_sync]
