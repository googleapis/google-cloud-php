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

// [START universalledger_v1_generated_UniversalLedger_SubmitTransaction_sync]
use Google\ApiCore\ApiException;
use Google\Cloud\UniversalLedger\V1\Client\UniversalLedgerClient;
use Google\Cloud\UniversalLedger\V1\SubmitTransactionRequest;
use Google\Cloud\UniversalLedger\V1\SubmitTransactionResponse;

/**
 * Submits a transaction to the network.
 * The request is first validated for basic correctness. If validation fails,
 * the request will fail immediately.
 * If validation succeeds, this method returns only after the transaction has
 * been replicated across a majority of validators in the network, or until
 * the request fails.
 *
 * @param string $endpoint                    The endpoint to submit the transaction to.
 *                                            Format: `projects/{project}/locations/{location}/endpoints/{endpoint}`
 *                                            The location is a region.
 * @param string $serializedSignedTransaction A protobuf serialized
 *                                            [SignedTransaction][google.cloud.universalledger.v1.SignedTransaction] to
 *                                            submit to the ledger. Using a serialized format ensures that all validators
 *                                            compute the same transaction ID as the SHA-256 digest of the serialized
 *                                            bytes.
 */
function submit_transaction_sample(string $endpoint, string $serializedSignedTransaction): void
{
    // Create a client.
    $universalLedgerClient = new UniversalLedgerClient();

    // Prepare the request message.
    $request = (new SubmitTransactionRequest())
        ->setEndpoint($endpoint)
        ->setSerializedSignedTransaction($serializedSignedTransaction);

    // Call the API and handle any network failures.
    try {
        /** @var SubmitTransactionResponse $response */
        $response = $universalLedgerClient->submitTransaction($request);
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
    $serializedSignedTransaction = '...';

    submit_transaction_sample($endpoint, $serializedSignedTransaction);
}
// [END universalledger_v1_generated_UniversalLedger_SubmitTransaction_sync]
