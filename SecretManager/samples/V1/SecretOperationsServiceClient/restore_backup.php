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

// [START secretmanager_v1_generated_SecretOperationsService_RestoreBackup_sync]
use Google\ApiCore\ApiException;
use Google\ApiCore\OperationResponse;
use Google\Cloud\SecretManager\V1\Client\SecretOperationsServiceClient;
use Google\Cloud\SecretManager\V1\RestoreBackupRequest;
use Google\Cloud\SecretManager\V1\Secret;
use Google\Rpc\Status;

/**
 * Restores a [Secret][google.cloud.secretmanager.v1.Secret] from the given
 * [Backup][google.cloud.secretmanager.v1.Backup]. This creates a *new*
 * [Secret][google.cloud.secretmanager.v1.Secret] resource. The LRO tracks the
 * restoration process, and the result of the LRO is the newly created Secret.
 *
 * @param string $formattedName                    The resource name of the
 *                                                 [Backup][google.cloud.secretmanager.v1.Backup] to restore from. Format:
 *                                                 `projects/{project}/locations/{location}/backups/{backup}`
 *                                                 Please see {@see SecretOperationsServiceClient::backupName()} for help formatting this field.
 * @param string $formattedDestinationSecretParent Parent of the new [Secret][google.cloud.secretmanager.v1.Secret]
 *                                                 to be created from this backup. Formats:
 *                                                 - `projects/{project}/locations/{location}` (for regional secrets)
 *                                                 - `projects/{project}` (for global secrets)
 *                                                 Please see {@see SecretOperationsServiceClient::projectName()} for help formatting this field.
 * @param string $destinationSecretId              ID of the new [Secret][google.cloud.secretmanager.v1.Secret] to
 *                                                 be created from this backup. This must be unique within the project.
 *
 *                                                 A secret ID is a string with a maximum length of 255 characters and can
 *                                                 contain uppercase and lowercase letters, numerals, and the hyphen (`-`)
 *                                                 and underscore (`_`) characters.
 */
function restore_backup_sample(
    string $formattedName,
    string $formattedDestinationSecretParent,
    string $destinationSecretId
): void {
    // Create a client.
    $secretOperationsServiceClient = new SecretOperationsServiceClient();

    // Prepare the request message.
    $request = (new RestoreBackupRequest())
        ->setName($formattedName)
        ->setDestinationSecretParent($formattedDestinationSecretParent)
        ->setDestinationSecretId($destinationSecretId);

    // Call the API and handle any network failures.
    try {
        /** @var OperationResponse $response */
        $response = $secretOperationsServiceClient->restoreBackup($request);
        $response->pollUntilComplete();

        if ($response->operationSucceeded()) {
            /** @var Secret $result */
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
    $formattedName = SecretOperationsServiceClient::backupName('[PROJECT]', '[LOCATION]', '[BACKUP]');
    $formattedDestinationSecretParent = SecretOperationsServiceClient::projectName('[PROJECT]');
    $destinationSecretId = '[DESTINATION_SECRET_ID]';

    restore_backup_sample($formattedName, $formattedDestinationSecretParent, $destinationSecretId);
}
// [END secretmanager_v1_generated_SecretOperationsService_RestoreBackup_sync]
