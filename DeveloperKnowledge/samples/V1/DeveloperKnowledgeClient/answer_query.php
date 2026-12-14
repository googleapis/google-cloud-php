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

// [START developerknowledge_v1_generated_DeveloperKnowledge_AnswerQuery_sync]
use Google\ApiCore\ApiException;
use Google\Developers\DeveloperKnowledge\V1\AnswerQueryRequest;
use Google\Developers\DeveloperKnowledge\V1\AnswerQueryResponse;
use Google\Developers\DeveloperKnowledge\V1\Client\DeveloperKnowledgeClient;

/**
 * Answers a query using grounded generation.
 *
 * @param string $query The query to answer. The query must not exceed 2,000 Unicode
 *                      characters; values longer than 2,000 Unicode characters will result in an
 *                      `INVALID_ARGUMENT` error.
 */
function answer_query_sample(string $query): void
{
    // Create a client.
    $developerKnowledgeClient = new DeveloperKnowledgeClient();

    // Prepare the request message.
    $request = (new AnswerQueryRequest())
        ->setQuery($query);

    // Call the API and handle any network failures.
    try {
        /** @var AnswerQueryResponse $response */
        $response = $developerKnowledgeClient->answerQuery($request);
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
    $query = '[QUERY]';

    answer_query_sample($query);
}
// [END developerknowledge_v1_generated_DeveloperKnowledge_AnswerQuery_sync]
