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

// [START admanager_v1_generated_PricingRuleService_CreatePricingRule_sync]
use Google\Ads\AdManager\V1\Client\PricingRuleServiceClient;
use Google\Ads\AdManager\V1\CreatePricingRuleRequest;
use Google\Ads\AdManager\V1\PricingRule;
use Google\Ads\AdManager\V1\PricingRuleCpmThresholdTypeEnum\PricingRuleCpmThresholdType;
use Google\Ads\AdManager\V1\PricingSubrule;
use Google\ApiCore\ApiException;

/**
 * API to create a `PricingRule` object.
 *
 * @param string $formattedParent                            The parent resource where this `PricingRule` will be created.
 *                                                           Format: `networks/{network_code}`
 *                                                           Please see {@see PricingRuleServiceClient::networkName()} for help formatting this field.
 * @param string $pricingRuleDisplayName                     User-specified display name of this PricingRule.
 * @param int    $pricingRulePricingSubrulesCpmThresholdType Whether the threshold is floor, target, or optimized.
 */
function create_pricing_rule_sample(
    string $formattedParent,
    string $pricingRuleDisplayName,
    int $pricingRulePricingSubrulesCpmThresholdType
): void {
    // Create a client.
    $pricingRuleServiceClient = new PricingRuleServiceClient();

    // Prepare the request message.
    $pricingSubrule = (new PricingSubrule())
        ->setCpmThresholdType($pricingRulePricingSubrulesCpmThresholdType);
    $pricingRulePricingSubrules = [$pricingSubrule];
    $pricingRule = (new PricingRule())
        ->setDisplayName($pricingRuleDisplayName)
        ->setPricingSubrules($pricingRulePricingSubrules);
    $request = (new CreatePricingRuleRequest())
        ->setParent($formattedParent)
        ->setPricingRule($pricingRule);

    // Call the API and handle any network failures.
    try {
        /** @var PricingRule $response */
        $response = $pricingRuleServiceClient->createPricingRule($request);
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
    $formattedParent = PricingRuleServiceClient::networkName('[NETWORK_CODE]');
    $pricingRuleDisplayName = '[DISPLAY_NAME]';
    $pricingRulePricingSubrulesCpmThresholdType = PricingRuleCpmThresholdType::PRICING_RULE_CPM_THRESHOLD_TYPE_UNSPECIFIED;

    create_pricing_rule_sample(
        $formattedParent,
        $pricingRuleDisplayName,
        $pricingRulePricingSubrulesCpmThresholdType
    );
}
// [END admanager_v1_generated_PricingRuleService_CreatePricingRule_sync]
