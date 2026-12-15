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

// [START secretmanager_v1_generated_SecretOperationsService_CreateBackup_sync]
use Google\ApiCore\ApiException;
use Google\ApiCore\OperationResponse;
use Google\Cloud\SecretManager\V1\Backup;
use Google\Cloud\SecretManager\V1\Client\SecretOperationsServiceClient;
use Google\Cloud\SecretManager\V1\CreateBackupRequest;
use Google\Rpc\Status;

/**
 * Creates a new Backup in a given project and location.
 *
 * @param string $formattedParent             The resource name of the location where the
 *                                            [Backup][google.cloud.secretmanager.v1.Backup] will be created, in the
 *                                            format `projects/{project}/locations/{location}`. Please see
 *                                            {@see SecretOperationsServiceClient::locationName()} for help formatting this field.
 * @param string $backupId                    The ID to use for the backup, which will become the final
 *                                            component of the backup's resource name.
 * @param string $formattedBackupSourceSecret Immutable. Resource name of the
 *                                            [Secret][google.cloud.secretmanager.v1.Secret] that this backup is for. The
 *                                            source [Secret][google.cloud.secretmanager.v1.Secret] can be in a different
 *                                            region than the [Backup][google.cloud.secretmanager.v1.Backup]. This field
 *                                            is immutable after creation. Formats:
 *                                            - `projects/{project}/locations/{location}/secrets/{secret}` (for regional
 *                                            secrets)
 *                                            - `projects/{project}/secrets/{secret}` (for global secrets)
 *                                            Please see {@see SecretOperationsServiceClient::secretName()} for help formatting this field.
 */
function create_backup_sample(
    string $formattedParent,
    string $backupId,
    string $formattedBackupSourceSecret
): void {
    // Create a client.
    $secretOperationsServiceClient = new SecretOperationsServiceClient();

    // Prepare the request message.
    $backup = (new Backup())
        ->setSourceSecret($formattedBackupSourceSecret);
    $request = (new CreateBackupRequest())
        ->setParent($formattedParent)
        ->setBackupId($backupId)
        ->setBackup($backup);

    // Call the API and handle any network failures.
    try {
        /** @var OperationResponse $response */
        $response = $secretOperationsServiceClient->createBackup($request);
        $response->pollUntilComplete();

        if ($response->operationSucceeded()) {
            /** @var Backup $result */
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
    $formattedParent = SecretOperationsServiceClient::locationName('[PROJECT]', '[LOCATION]');
    $backupId = '[BACKUP_ID]';
    $formattedBackupSourceSecret = SecretOperationsServiceClient::secretName('[PROJECT]', '[SECRET]');

    create_backup_sample($formattedParent, $backupId, $formattedBackupSourceSecret);
}
// [END secretmanager_v1_generated_SecretOperationsService_CreateBackup_sync]
