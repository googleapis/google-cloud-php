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

// [START dataproc_v1_generated_SessionController_SearchSessionSparkApplicationExecutorStageSummary_sync]
use Google\ApiCore\ApiException;
use Google\ApiCore\PagedListResponse;
use Google\Cloud\Dataproc\V1\Client\SessionControllerClient;
use Google\Cloud\Dataproc\V1\ExecutorStageSummary;
use Google\Cloud\Dataproc\V1\SearchSessionSparkApplicationExecutorStageSummaryRequest;

/**
 * Obtain executor summary with respect to a spark stage attempt.
 *
 * @param string $formattedName   The fully qualified name of the spark application to retrieve
 *                                in the format
 *                                "projects/PROJECT_ID/locations/DATAPROC_REGION/sessions/SESSION_ID/sparkApplications/APPLICATION_ID"
 *                                Please see {@see SessionControllerClient::sparkApplicationName()} for help formatting this field.
 * @param string $formattedParent Parent (Session) resource reference. Please see
 *                                {@see SessionControllerClient::sessionName()} for help formatting this field.
 * @param int    $stageId         Stage ID
 * @param int    $stageAttemptId  Stage Attempt ID
 */
function search_session_spark_application_executor_stage_summary_sample(
    string $formattedName,
    string $formattedParent,
    int $stageId,
    int $stageAttemptId
): void {
    // Create a client.
    $sessionControllerClient = new SessionControllerClient();

    // Prepare the request message.
    $request = (new SearchSessionSparkApplicationExecutorStageSummaryRequest())
        ->setName($formattedName)
        ->setParent($formattedParent)
        ->setStageId($stageId)
        ->setStageAttemptId($stageAttemptId);

    // Call the API and handle any network failures.
    try {
        /** @var PagedListResponse $response */
        $response = $sessionControllerClient->searchSessionSparkApplicationExecutorStageSummary($request);

        /** @var ExecutorStageSummary $element */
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
    $formattedName = SessionControllerClient::sparkApplicationName(
        '[PROJECT]',
        '[LOCATION]',
        '[BATCH]',
        '[APPLICATION]'
    );
    $formattedParent = SessionControllerClient::sessionName('[PROJECT]', '[LOCATION]', '[SESSION]');
    $stageId = 0;
    $stageAttemptId = 0;

    search_session_spark_application_executor_stage_summary_sample(
        $formattedName,
        $formattedParent,
        $stageId,
        $stageAttemptId
    );
}
// [END dataproc_v1_generated_SessionController_SearchSessionSparkApplicationExecutorStageSummary_sync]
