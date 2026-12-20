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

// [START universalledger_v1_generated_UniversalLedger_QueryTransactionState_sync]
use Google\ApiCore\ApiException;
use Google\Cloud\UniversalLedger\V1\Client\UniversalLedgerClient;
use Google\Cloud\UniversalLedger\V1\QueryTransactionStateRequest;
use Google\Cloud\UniversalLedger\V1\QueryTransactionStateResponse;

/**
 * Deprecated: Use the
 * [QueryData][google.cloud.universalledger.v1.UniversalLedger.QueryData]
 * method instead. Queries the state of a transaction. This method can be
 * called for any transaction submitted to the network. The returned
 * transaction details may vary between calls, because an endpoint may route
 * requests to different validators within the network and region, and the
 * validators may not be at the same round ID at any given time.
 *
 * @param string $endpoint             The endpoint to serve the request.
 *                                     Format: `projects/{project}/locations/{location}/endpoints/{endpoint}`
 *                                     The location is a region.
 * @param string $transactionDigestHex The transaction ID to get the state of.
 */
function query_transaction_state_sample(string $endpoint, string $transactionDigestHex): void
{
    // Create a client.
    $universalLedgerClient = new UniversalLedgerClient();

    // Prepare the request message.
    $request = (new QueryTransactionStateRequest())
        ->setEndpoint($endpoint)
        ->setTransactionDigestHex($transactionDigestHex);

    // Call the API and handle any network failures.
    try {
        /** @var QueryTransactionStateResponse $response */
        $response = $universalLedgerClient->queryTransactionState($request);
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
    $transactionDigestHex = '[TRANSACTION_DIGEST_HEX]';

    query_transaction_state_sample($endpoint, $transactionDigestHex);
}
// [END universalledger_v1_generated_UniversalLedger_QueryTransactionState_sync]
