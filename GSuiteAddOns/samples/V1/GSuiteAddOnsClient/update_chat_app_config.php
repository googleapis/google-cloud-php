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

// [START gsuiteaddons_v1_generated_GSuiteAddOns_UpdateChatAppConfig_sync]
use Google\ApiCore\ApiException;
use Google\Cloud\GSuiteAddOns\V1\ChatAppConfig;
use Google\Cloud\GSuiteAddOns\V1\Client\GSuiteAddOnsClient;
use Google\Cloud\GSuiteAddOns\V1\UpdateChatAppConfigRequest;

/**
 * Updates the Chat app configuration of a project. Only Chat apps built as
 * Google Workspace add-ons are supported. Each Google Cloud project has
 * exactly one Chat app configuration.
 *
 * Requires authenticating and authorizing with user credentials and the
 * `gsuiteaddons.chatAppConfigs.update`, `chat.bots.update` and
 * `chat.bots.get` IAM permissions on the project.
 *
 * @param string $chatAppConfigName        Identifier. Resource name of the Chat app configuration.
 *
 *                                         Format: `projects/{project}/chatAppConfig`, where `{project}` is the Google
 *                                         Cloud project number.
 * @param string $chatAppConfigDisplayName The display name of the Chat app. Length should be between 3 and
 *                                         25 characters.
 * @param string $chatAppConfigDescription A short description of the Chat app.
 *                                         Should be between 1 and 40 characters.
 */
function update_chat_app_config_sample(
    string $chatAppConfigName,
    string $chatAppConfigDisplayName,
    string $chatAppConfigDescription
): void {
    // Create a client.
    $gSuiteAddOnsClient = new GSuiteAddOnsClient();

    // Prepare the request message.
    $chatAppConfig = (new ChatAppConfig())
        ->setName($chatAppConfigName)
        ->setDisplayName($chatAppConfigDisplayName)
        ->setDescription($chatAppConfigDescription);
    $request = (new UpdateChatAppConfigRequest())
        ->setChatAppConfig($chatAppConfig);

    // Call the API and handle any network failures.
    try {
        /** @var ChatAppConfig $response */
        $response = $gSuiteAddOnsClient->updateChatAppConfig($request);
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
    $chatAppConfigName = '[NAME]';
    $chatAppConfigDisplayName = '[DISPLAY_NAME]';
    $chatAppConfigDescription = '[DESCRIPTION]';

    update_chat_app_config_sample(
        $chatAppConfigName,
        $chatAppConfigDisplayName,
        $chatAppConfigDescription
    );
}
// [END gsuiteaddons_v1_generated_GSuiteAddOns_UpdateChatAppConfig_sync]
