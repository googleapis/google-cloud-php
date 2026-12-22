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

// [START apihub_v1_generated_ApiHubPlugin_ManagePluginInstanceSourceData_sync]
use Google\ApiCore\ApiException;
use Google\Cloud\ApiHub\V1\Client\ApiHubPluginClient;
use Google\Cloud\ApiHub\V1\ManagePluginInstanceSourceDataRequest;
use Google\Cloud\ApiHub\V1\ManagePluginInstanceSourceDataRequest\Action;
use Google\Cloud\ApiHub\V1\ManagePluginInstanceSourceDataRequest\DataType;
use Google\Cloud\ApiHub\V1\ManagePluginInstanceSourceDataResponse;

/**
 * Manages data for a given plugin instance.
 *
 * @param string $formattedName The name of the plugin instance for which data needs to be
 *                              managed. Format:
 *                              `projects/{project}/locations/{location}/plugins/{plugin}/instances/{instance}`
 *                              Please see {@see ApiHubPluginClient::pluginInstanceName()} for help formatting this field.
 * @param int    $dataType      Type of data to be managed.
 * @param int    $action        Action to be performed.
 * @param string $relativePath  Relative path of data being managed for a given plugin instance.
 * @param string $data          Data to be managed.
 */
function manage_plugin_instance_source_data_sample(
    string $formattedName,
    int $dataType,
    int $action,
    string $relativePath,
    string $data
): void {
    // Create a client.
    $apiHubPluginClient = new ApiHubPluginClient();

    // Prepare the request message.
    $request = (new ManagePluginInstanceSourceDataRequest())
        ->setName($formattedName)
        ->setDataType($dataType)
        ->setAction($action)
        ->setRelativePath($relativePath)
        ->setData($data);

    // Call the API and handle any network failures.
    try {
        /** @var ManagePluginInstanceSourceDataResponse $response */
        $response = $apiHubPluginClient->managePluginInstanceSourceData($request);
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
    $formattedName = ApiHubPluginClient::pluginInstanceName(
        '[PROJECT]',
        '[LOCATION]',
        '[PLUGIN]',
        '[INSTANCE]'
    );
    $dataType = DataType::DATA_TYPE_UNSPECIFIED;
    $action = Action::ACTION_UNSPECIFIED;
    $relativePath = '[RELATIVE_PATH]';
    $data = '...';

    manage_plugin_instance_source_data_sample($formattedName, $dataType, $action, $relativePath, $data);
}
// [END apihub_v1_generated_ApiHubPlugin_ManagePluginInstanceSourceData_sync]
