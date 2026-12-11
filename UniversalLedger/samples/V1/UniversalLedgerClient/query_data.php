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

// [START universalledger_v1_generated_UniversalLedger_QueryData_sync]
use Google\ApiCore\ApiException;
use Google\Cloud\UniversalLedger\V1\Client\UniversalLedgerClient;
use Google\Cloud\UniversalLedger\V1\QueryDataRequest;
use Google\Cloud\UniversalLedger\V1\QueryDataResponse;

/**
 * Queries the network for information stored on the ledger,
 * such as accounts and transactions.
 *
 * Access to certain sensitive fields, such as account balances, may be
 * restricted based on the identity of the sender derived from the signature
 * in the request. If the sender lacks permission, sensitive fields will be
 * redacted from the response and reported in the `redacted_fields` field.
 *
 * @param string $endpoint                     The endpoint to serve the request.
 *                                             Format: `projects/{project}/locations/{location}/endpoints/{endpoint}`
 *                                             The location is a region.
 * @param string $serializedSignedQueryRequest A protobuf serialized
 *                                             [SignedQueryRequest][google.cloud.universalledger.v1.SignedQueryRequest] to
 *                                             query the Universal Ledger network.
 */
function query_data_sample(string $endpoint, string $serializedSignedQueryRequest): void
{
    // Create a client.
    $universalLedgerClient = new UniversalLedgerClient();

    // Prepare the request message.
    $request = (new QueryDataRequest())
        ->setEndpoint($endpoint)
        ->setSerializedSignedQueryRequest($serializedSignedQueryRequest);

    // Call the API and handle any network failures.
    try {
        /** @var QueryDataResponse $response */
        $response = $universalLedgerClient->queryData($request);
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
    $serializedSignedQueryRequest = '...';

    query_data_sample($endpoint, $serializedSignedQueryRequest);
}
// [END universalledger_v1_generated_UniversalLedger_QueryData_sync]
