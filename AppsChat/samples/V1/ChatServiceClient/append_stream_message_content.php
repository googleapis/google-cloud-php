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

// [START chat_v1_generated_ChatService_AppendStreamMessageContent_sync]
use Google\ApiCore\ApiException;
use Google\Apps\Chat\V1\AppendStreamMessageContentRequest;
use Google\Apps\Chat\V1\Client\ChatServiceClient;
use Google\Apps\Chat\V1\StreamContentChunk;
use Google\Apps\Chat\V1\StreamMessage;

/**
 * Appends content chunks to an existing stream message in a Google Chat
 * space.
 *
 * Requires [app
 * authentication](https://developers.google.com/workspace/chat/authenticate-authorize-chat-app)
 * with the authorization scope:
 *
 * - `https://www.googleapis.com/auth/chat.bot`
 *
 * @param string $formattedName The resource name of the stream message to append content to.
 *                              Format: `spaces/{space}/streamMessages/{stream_message}`
 *                              Please see {@see ChatServiceClient::streamMessageName()} for help formatting this field.
 * @param string $chunkToken    Token for appending the next chunk of content, obtained from the
 *                              `next_chunk_token` field of the previous stream response.
 */
function append_stream_message_content_sample(string $formattedName, string $chunkToken): void
{
    // Create a client.
    $chatServiceClient = new ChatServiceClient();

    // Prepare the request message.
    $streamContentChunks = [new StreamContentChunk()];
    $request = (new AppendStreamMessageContentRequest())
        ->setName($formattedName)
        ->setChunkToken($chunkToken)
        ->setStreamContentChunks($streamContentChunks);

    // Call the API and handle any network failures.
    try {
        /** @var StreamMessage $response */
        $response = $chatServiceClient->appendStreamMessageContent($request);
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
    $formattedName = ChatServiceClient::streamMessageName('[SPACE]', '[STREAM_MESSAGE]');
    $chunkToken = '[CHUNK_TOKEN]';

    append_stream_message_content_sample($formattedName, $chunkToken);
}
// [END chat_v1_generated_ChatService_AppendStreamMessageContent_sync]
