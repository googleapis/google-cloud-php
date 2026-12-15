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

// [START chat_v1_generated_ChatService_GetThread_sync]
use Google\ApiCore\ApiException;
use Google\Apps\Chat\V1\Client\ChatServiceClient;
use Google\Apps\Chat\V1\GetThreadRequest;
use Google\Apps\Chat\V1\Thread;

/**
 * Gets details about a thread in a 1:1 App DM space.
 *
 * Supports the following types of
 * [authentication](https://developers.google.com/workspace/chat/authenticate-authorize):
 *
 * - [App
 * authentication](https://developers.google.com/workspace/chat/authenticate-authorize-chat-app)
 * with the authorization scope:
 * - `https://www.googleapis.com/auth/chat.bot`
 *
 * Only supported in 1:1 App DM spaces. Calls in other space types or using
 * user authentication will return an error.
 *
 * @param string $formattedName Resource name of the thread to retrieve.
 *
 *                              Format: `spaces/{space}/threads/{thread}`
 *                              Please see {@see ChatServiceClient::threadName()} for help formatting this field.
 */
function get_thread_sample(string $formattedName): void
{
    // Create a client.
    $chatServiceClient = new ChatServiceClient();

    // Prepare the request message.
    $request = (new GetThreadRequest())
        ->setName($formattedName);

    // Call the API and handle any network failures.
    try {
        /** @var Thread $response */
        $response = $chatServiceClient->getThread($request);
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
    $formattedName = ChatServiceClient::threadName('[SPACE]', '[THREAD]');

    get_thread_sample($formattedName);
}
// [END chat_v1_generated_ChatService_GetThread_sync]
