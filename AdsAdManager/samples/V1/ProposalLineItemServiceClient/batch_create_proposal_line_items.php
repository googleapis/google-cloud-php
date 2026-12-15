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

// [START admanager_v1_generated_ProposalLineItemService_BatchCreateProposalLineItems_sync]
use Google\Ads\AdManager\V1\BatchCreateProposalLineItemsRequest;
use Google\Ads\AdManager\V1\BatchCreateProposalLineItemsResponse;
use Google\Ads\AdManager\V1\Client\ProposalLineItemServiceClient;
use Google\Ads\AdManager\V1\CreateProposalLineItemRequest;
use Google\Ads\AdManager\V1\CreativePlaceholder;
use Google\Ads\AdManager\V1\DealBuyerPermissionTypeEnum\DealBuyerPermissionType;
use Google\Ads\AdManager\V1\LineItemCostTypeEnum\LineItemCostType;
use Google\Ads\AdManager\V1\LineItemTypeEnum\LineItemType;
use Google\Ads\AdManager\V1\ProposalLineItem;
use Google\Ads\AdManager\V1\Size;
use Google\Ads\AdManager\V1\SizeTypeEnum\SizeType;
use Google\ApiCore\ApiException;
use Google\Protobuf\Timestamp;

/**
 * Creates `ProposalLineItem` objects.
 *
 * @param string $formattedParent                                          The parent resource where `ProposalLineItems` will be created.
 *                                                                         Format: `networks/{network_code}`
 *                                                                         The parent field in the CreateProposalLineItemRequest must match this
 *                                                                         field. Please see
 *                                                                         {@see ProposalLineItemServiceClient::networkName()} for help formatting this field.
 * @param string $formattedRequestsParent                                  The parent resource where this `ProposalLineItem` will be
 *                                                                         created. Format: `networks/{network_code}`
 *                                                                         Please see {@see ProposalLineItemServiceClient::networkName()} for help formatting this field.
 * @param string $formattedRequestsProposalLineItemProposal                Immutable. The resource name of the Proposal to which the
 *                                                                         ProposalLineItem belongs.
 *
 *                                                                         Format: `networks/{network_code}/proposals/{proposal_id}`
 *                                                                         Please see {@see ProposalLineItemServiceClient::proposalName()} for help formatting this field.
 * @param string $requestsProposalLineItemDisplayName                      The display name of the ProposalLineItem which should be unique
 *                                                                         under the same Proposal. This attribute has a maximum length of 255
 *                                                                         characters.
 * @param int    $requestsProposalLineItemBuyerPermissionType              The options for allowing buyers to transact on the deal.
 *                                                                         -
 *                                                                         [DealBuyerPermissionTypeEnum.DealBuyerPermissionType.NEGOTIATOR_ONLY][google.ads.admanager.v1.DealBuyerPermissionTypeEnum.DealBuyerPermissionType.NEGOTIATOR_ONLY]
 *                                                                         means that only the buyer listed on the deal can bid on the deal.
 *                                                                         -
 *                                                                         [DealBuyerPermissionTypeEnum.DealBuyerPermissionType.BIDDER][google.ads.admanager.v1.DealBuyerPermissionTypeEnum.DealBuyerPermissionType.BIDDER]
 *                                                                         means that
 *                                                                         all buyers under the listed buyer's bidder can bid on the deal.
 * @param int    $requestsProposalLineItemLineItemType                     The corresponding LineItemType of the ProposalLineItem. The
 *                                                                         supported values are:
 *                                                                         -
 *                                                                         [LineItemTypeEnum.LineItemType.SPONSORSHIP][google.ads.admanager.v1.LineItemTypeEnum.LineItemType.SPONSORSHIP]
 *                                                                         -
 *                                                                         [LineItemTypeEnum.LineItemType.STANDARD][google.ads.admanager.v1.LineItemTypeEnum.LineItemType.STANDARD]
 *                                                                         -
 *                                                                         [LineItemTypeEnum.LineItemType.PREFERRED_DEAL][google.ads.admanager.v1.LineItemTypeEnum.LineItemType.PREFERRED_DEAL]
 * @param int    $requestsProposalLineItemCostType                         The method used for billing the ProposalLineItem.
 * @param int    $requestsProposalLineItemCreativePlaceholdersSizeWidth    The width of the Creative,
 *                                                                         [AdUnit][google.ads.admanager.v1.AdUnit], or LineItem.
 * @param int    $requestsProposalLineItemCreativePlaceholdersSizeHeight   The height of the Creative,
 *                                                                         [AdUnit][google.ads.admanager.v1.AdUnit], or LineItem.
 * @param int    $requestsProposalLineItemCreativePlaceholdersSizeSizeType The SizeType of the Creative,
 *                                                                         [AdUnit][google.ads.admanager.v1.AdUnit], or LineItem.
 */
function batch_create_proposal_line_items_sample(
    string $formattedParent,
    string $formattedRequestsParent,
    string $formattedRequestsProposalLineItemProposal,
    string $requestsProposalLineItemDisplayName,
    int $requestsProposalLineItemBuyerPermissionType,
    int $requestsProposalLineItemLineItemType,
    int $requestsProposalLineItemCostType,
    int $requestsProposalLineItemCreativePlaceholdersSizeWidth,
    int $requestsProposalLineItemCreativePlaceholdersSizeHeight,
    int $requestsProposalLineItemCreativePlaceholdersSizeSizeType
): void {
    // Create a client.
    $proposalLineItemServiceClient = new ProposalLineItemServiceClient();

    // Prepare the request message.
    $requestsProposalLineItemStartTime = new Timestamp();
    $requestsProposalLineItemCreativePlaceholdersSize = (new Size())
        ->setWidth($requestsProposalLineItemCreativePlaceholdersSizeWidth)
        ->setHeight($requestsProposalLineItemCreativePlaceholdersSizeHeight)
        ->setSizeType($requestsProposalLineItemCreativePlaceholdersSizeSizeType);
    $creativePlaceholder = (new CreativePlaceholder())
        ->setSize($requestsProposalLineItemCreativePlaceholdersSize);
    $requestsProposalLineItemCreativePlaceholders = [$creativePlaceholder];
    $requestsProposalLineItem = (new ProposalLineItem())
        ->setProposal($formattedRequestsProposalLineItemProposal)
        ->setDisplayName($requestsProposalLineItemDisplayName)
        ->setStartTime($requestsProposalLineItemStartTime)
        ->setBuyerPermissionType($requestsProposalLineItemBuyerPermissionType)
        ->setLineItemType($requestsProposalLineItemLineItemType)
        ->setCostType($requestsProposalLineItemCostType)
        ->setCreativePlaceholders($requestsProposalLineItemCreativePlaceholders);
    $createProposalLineItemRequest = (new CreateProposalLineItemRequest())
        ->setParent($formattedRequestsParent)
        ->setProposalLineItem($requestsProposalLineItem);
    $requests = [$createProposalLineItemRequest];
    $request = (new BatchCreateProposalLineItemsRequest())
        ->setParent($formattedParent)
        ->setRequests($requests);

    // Call the API and handle any network failures.
    try {
        /** @var BatchCreateProposalLineItemsResponse $response */
        $response = $proposalLineItemServiceClient->batchCreateProposalLineItems($request);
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
    $formattedRequestsParent = ProposalLineItemServiceClient::networkName('[NETWORK_CODE]');
    $formattedRequestsProposalLineItemProposal = ProposalLineItemServiceClient::proposalName(
        '[NETWORK_CODE]',
        '[PROPOSAL]'
    );
    $requestsProposalLineItemDisplayName = '[DISPLAY_NAME]';
    $requestsProposalLineItemBuyerPermissionType = DealBuyerPermissionType::DEAL_BUYER_PERMISSION_TYPE_UNSPECIFIED;
    $requestsProposalLineItemLineItemType = LineItemType::LINE_ITEM_TYPE_UNSPECIFIED;
    $requestsProposalLineItemCostType = LineItemCostType::LINE_ITEM_COST_TYPE_UNSPECIFIED;
    $requestsProposalLineItemCreativePlaceholdersSizeWidth = 0;
    $requestsProposalLineItemCreativePlaceholdersSizeHeight = 0;
    $requestsProposalLineItemCreativePlaceholdersSizeSizeType = SizeType::SIZE_TYPE_UNSPECIFIED;

    batch_create_proposal_line_items_sample(
        $formattedParent,
        $formattedRequestsParent,
        $formattedRequestsProposalLineItemProposal,
        $requestsProposalLineItemDisplayName,
        $requestsProposalLineItemBuyerPermissionType,
        $requestsProposalLineItemLineItemType,
        $requestsProposalLineItemCostType,
        $requestsProposalLineItemCreativePlaceholdersSizeWidth,
        $requestsProposalLineItemCreativePlaceholdersSizeHeight,
        $requestsProposalLineItemCreativePlaceholdersSizeSizeType
    );
}
// [END admanager_v1_generated_ProposalLineItemService_BatchCreateProposalLineItems_sync]
