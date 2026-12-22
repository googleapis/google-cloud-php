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

// [START admanager_v1_generated_ProposalLineItemService_BatchPauseProposalLineItems_sync]
use Google\Ads\AdManager\V1\BatchPauseProposalLineItemsRequest;
use Google\Ads\AdManager\V1\BatchPauseProposalLineItemsResponse;
use Google\Ads\AdManager\V1\Client\ProposalLineItemServiceClient;
use Google\ApiCore\ApiException;

/**
 * Batch pauses `ProposalLineItem` objects.
 *
 * @param string $formattedParent       The parent resource where `ProposalLineItems` will be updated.
 *                                      Format: `networks/{network_code}`
 *                                      Please see {@see ProposalLineItemServiceClient::networkName()} for help formatting this field.
 * @param string $formattedNamesElement The names of the `ProposalLineItem` objects to pause.
 *                                      Format: `networks/{network_code}/proposalLineItems/{proposal_line_item}`
 *                                      Please see {@see ProposalLineItemServiceClient::proposalLineItemName()} for help formatting this field.
 * @param string $reason                The reason the deal was paused, communicated to the buyer.
 */
function batch_pause_proposal_line_items_sample(
    string $formattedParent,
    string $formattedNamesElement,
    string $reason
): void {
    // Create a client.
    $proposalLineItemServiceClient = new ProposalLineItemServiceClient();

    // Prepare the request message.
    $formattedNames = [$formattedNamesElement];
    $request = (new BatchPauseProposalLineItemsRequest())
        ->setParent($formattedParent)
        ->setNames($formattedNames)
        ->setReason($reason);

    // Call the API and handle any network failures.
    try {
        /** @var BatchPauseProposalLineItemsResponse $response */
        $response = $proposalLineItemServiceClient->batchPauseProposalLineItems($request);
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
    $formattedParent = ProposalLineItemServiceClient::networkName('[NETWORK_CODE]');
    $formattedNamesElement = ProposalLineItemServiceClient::proposalLineItemName(
        '[NETWORK_CODE]',
        '[PROPOSAL_LINE_ITEM]'
    );
    $reason = '[REASON]';

    batch_pause_proposal_line_items_sample($formattedParent, $formattedNamesElement, $reason);
}
// [END admanager_v1_generated_ProposalLineItemService_BatchPauseProposalLineItems_sync]
