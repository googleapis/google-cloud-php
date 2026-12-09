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

// [START dataproc_v1_generated_BatchController_AccessSparkApplicationStageRddOperationGraph_sync]
use Google\ApiCore\ApiException;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationStageRddOperationGraphRequest;
use Google\Cloud\Dataproc\V1\AccessSparkApplicationStageRddOperationGraphResponse;
use Google\Cloud\Dataproc\V1\Client\BatchControllerClient;

/**
 * Obtain RDD operation graph for a Spark Application Stage. Limits
 * the number of clusters returned as part of the graph to 10000.
 *
 * @param string $formattedName   The fully qualified name of the spark application to retrieve
 *                                in the format
 *                                "projects/PROJECT_ID/locations/DATAPROC_REGION/batches/BATCH_ID/sparkApplications/APPLICATION_ID"
 *                                Please see {@see BatchControllerClient::sparkApplicationName()} for help formatting this field.
 * @param string $formattedParent Parent (Batch) resource reference. Please see
 *                                {@see BatchControllerClient::batchName()} for help formatting this field.
 * @param int    $stageId         Stage ID
 */
function access_spark_application_stage_rdd_operation_graph_sample(
    string $formattedName,
    string $formattedParent,
    int $stageId
): void {
    // Create a client.
    $batchControllerClient = new BatchControllerClient();

    // Prepare the request message.
    $request = (new AccessSparkApplicationStageRddOperationGraphRequest())
        ->setName($formattedName)
        ->setParent($formattedParent)
        ->setStageId($stageId);

    // Call the API and handle any network failures.
    try {
        /** @var AccessSparkApplicationStageRddOperationGraphResponse $response */
        $response = $batchControllerClient->accessSparkApplicationStageRddOperationGraph($request);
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
    $stageId = 0;

    access_spark_application_stage_rdd_operation_graph_sample(
        $formattedName,
        $formattedParent,
        $stageId
    );
}
// [END dataproc_v1_generated_BatchController_AccessSparkApplicationStageRddOperationGraph_sync]
