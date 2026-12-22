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

// [START universalledger_v1_generated_UniversalLedger_SubmitOperationalTransaction_sync]
use Google\ApiCore\ApiException;
use Google\Cloud\UniversalLedger\V1\Client\UniversalLedgerClient;
use Google\Cloud\UniversalLedger\V1\SubmitOperationalTransactionRequest;
use Google\Cloud\UniversalLedger\V1\SubmitOperationalTransactionResponse;

/**
 * Submits an operational transaction to the network.
 * This method returns only after the transaction has been replicated across a
 * majority of validators in the network, or if the transaction fails.
 *
 * @param string $endpoint                               The endpoint to serve the request.
 *                                                       Format: `projects/{project}/locations/{location}/endpoints/{endpoint}`
 *                                                       The location is a region.
 * @param string $serializedSignedOperationalTransaction A protobuf serialized
 *                                                       [SignedTransaction][google.cloud.universalledger.v1.SignedTransaction] to
 *                                                       submit to the ledger. The enclosed client transaction must be an
 *                                                       operational transaction, and the sender must be the platform operator.
 *                                                       Using a serialized format ensures that all validators compute the same
 *                                                       transaction ID as the SHA-256 digest of the serialized bytes.
 */
function submit_operational_transaction_sample(
    string $endpoint,
    string $serializedSignedOperationalTransaction
): void {
    // Create a client.
    $universalLedgerClient = new UniversalLedgerClient();

    // Prepare the request message.
    $request = (new SubmitOperationalTransactionRequest())
        ->setEndpoint($endpoint)
        ->setSerializedSignedOperationalTransaction($serializedSignedOperationalTransaction);

    // Call the API and handle any network failures.
    try {
        /** @var SubmitOperationalTransactionResponse $response */
        $response = $universalLedgerClient->submitOperationalTransaction($request);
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
    $endpoint = '[ENDPOINT]';
    $serializedSignedOperationalTransaction = '...';

    submit_operational_transaction_sample($endpoint, $serializedSignedOperationalTransaction);
}
// [END universalledger_v1_generated_UniversalLedger_SubmitOperationalTransaction_sync]
