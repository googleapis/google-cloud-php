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

// [START universalledger_v1_generated_UniversalLedger_QueryAccount_sync]
use Google\ApiCore\ApiException;
use Google\Cloud\UniversalLedger\V1\Client\UniversalLedgerClient;
use Google\Cloud\UniversalLedger\V1\QueryAccountRequest;
use Google\Cloud\UniversalLedger\V1\QueryAccountResponse;

/**
 * Deprecated: Use the
 * [QueryData][google.cloud.universalledger.v1.UniversalLedger.QueryData]
 * method instead. Queries all the information stored about an account in the
 * network. The returned account details may vary between calls, because an
 * endpoint may route requests to different validators within the network and
 * region, and the validators may not be at the same round ID at any given
 * time.
 *
 * @param string $endpoint  The endpoint to serve the request.
 *                          Format: `projects/{project}/locations/{location}/endpoints/{endpoint}`
 *                          The location is a region.
 * @param string $accountId The account ID to get information about. The value is limited to
 *                          60 characters.
 */
function query_account_sample(string $endpoint, string $accountId): void
{
    // Create a client.
    $universalLedgerClient = new UniversalLedgerClient();

    // Prepare the request message.
    $request = (new QueryAccountRequest())
        ->setEndpoint($endpoint)
        ->setAccountId($accountId);

    // Call the API and handle any network failures.
    try {
        /** @var QueryAccountResponse $response */
        $response = $universalLedgerClient->queryAccount($request);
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
    $accountId = '[ACCOUNT_ID]';

    query_account_sample($endpoint, $accountId);
}
// [END universalledger_v1_generated_UniversalLedger_QueryAccount_sync]
