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

// [START dataproc_v1_generated_BatchController_AccessSparkApplicationEnvironmentInfo_sync]
use Google\ApiCore\ApiException;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationEnvironmentInfoRequest;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationEnvironmentInfoResponse;
use Google\Cloud\Dataproc\V1\Client\BatchControllerClient;

/**
 * Obtain environment details for a Spark Application
 *
 * @param string $formattedName   The fully qualified name of the spark application to retrieve
 *                                in the format
 *                                "projects/PROJECT_ID/locations/DATAPROC_REGION/batches/BATCH_ID/sparkApplications/APPLICATION_ID"
 *                                Please see {@see BatchControllerClient::sparkApplicationName()} for help formatting this field.
 * @param string $formattedParent Parent (Batch) resource reference. Please see
 *                                {@see BatchControllerClient::batchName()} for help formatting this field.
 */
function access_spark_application_environment_info_sample(
    string $formattedName,
    string $formattedParent
): void {
    // Create a client.
    $batchControllerClient = new BatchControllerClient();

    // Prepare the request message.
    $request = (new AccessSparkApplicationEnvironmentInfoRequest())
        ->setName($formattedName)
        ->setParent($formattedParent);

    // Call the API and handle any network failures.
    try {
        /** @var AccessSparkApplicationEnvironmentInfoResponse $response */
        $response = $batchControllerClient->accessSparkApplicationEnvironmentInfo($request);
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
    $formattedName = BatchControllerClient::sparkApplicationName(
        '[PROJECT]',
        '[LOCATION]',
        '[BATCH]',
        '[APPLICATION]'
    );
    $formattedParent = BatchControllerClient::batchName('[PROJECT]', '[LOCATION]', '[BATCH]');

    access_spark_application_environment_info_sample($formattedName, $formattedParent);
}
// [END dataproc_v1_generated_BatchController_AccessSparkApplicationEnvironmentInfo_sync]
