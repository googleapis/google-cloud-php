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

// [START apihub_v1_generated_ApiHub_UpdateApiOperation_sync]
use Google\ApiCore\ApiException;
use Google\Cloud\ApiHub\V1\ApiOperation;
use Google\Cloud\ApiHub\V1\Client\ApiHubClient;
use Google\Cloud\ApiHub\V1\UpdateApiOperationRequest;
use Google\Protobuf\FieldMask;

/**
 * Update an operation in an API version. The following fields in the
 * [ApiOperation resource][google.cloud.apihub.v1.ApiOperation] can be
 * updated:
 *
 * * [details.description][ApiOperation.details.description]
 * * [details.documentation][ApiOperation.details.documentation]
 * * [details.http_operation.path][ApiOperation.details.http_operation.path.path]
 * * [details.http_operation.method][ApiOperation.details.http_operation.method]
 * * [details.deprecated][ApiOperation.details.deprecated]
 * * [attributes][google.cloud.apihub.v1.ApiOperation.attributes]
 * * [details.mcp_tool.title][ApiOperation.details.mcp_tool.title]
 * * [details.mcp_tool.description][ApiOperation.details.mcp_tool.description]
 * * [details.mcp_tool.input_schema][ApiOperation.details.mcp_tool.input_schema]
 * * [details.mcp_tool.output_schema][ApiOperation.details.mcp_tool.output_schema]
 * * [details.input_schema][ApiOperation.details.input_schema]
 * * [details.output_schema][ApiOperation.details.output_schema]
 * * [details.mcp_tool.annotations.title][ApiOperation.details.mcp_tool.annotations.title]
 * * [details.mcp_tool.annotations.read_only_hint][ApiOperation.details.mcp_tool.annotations.read_only_hint]
 * * [details.mcp_tool.annotations.destructive_hint][ApiOperation.details.mcp_tool.annotations.destructive_hint]
 * * [details.mcp_tool.annotations.idempotent_hint][ApiOperation.details.mcp_tool.annotations.idempotent_hint]
 * * [details.mcp_tool.annotations.open_world_hint][ApiOperation.details.mcp_tool.annotations.open_world_hint]
 * * [details.mcp_tool.annotations.additional_hints][ApiOperation.details.mcp_tool.annotations.additional_hints]
 *
 * The
 * [update_mask][google.cloud.apihub.v1.UpdateApiOperationRequest.update_mask]
 * should be used to specify the fields being updated.
 *
 * An operation can be updated only if the operation was created via
 * [CreateApiOperation][google.cloud.apihub.v1.ApiHub.CreateApiOperation] API.
 * If the operation was created by parsing the spec, then it can be edited by
 * updating the spec.
 *
 * This sample has been automatically generated and should be regarded as a code
 * template only. It will require modifications to work:
 *  - It may require correct/in-range values for request initialization.
 *  - It may require specifying regional endpoints when creating the service client,
 *    please see the apiEndpoint client configuration option for more details.
 */
function update_api_operation_sample(): void
{
    // Create a client.
    $apiHubClient = new ApiHubClient();

    // Prepare the request message.
    $apiOperation = new ApiOperation();
    $updateMask = new FieldMask();
    $request = (new UpdateApiOperationRequest())
        ->setApiOperation($apiOperation)
        ->setUpdateMask($updateMask);

    // Call the API and handle any network failures.
    try {
        /** @var ApiOperation $response */
        $response = $apiHubClient->updateApiOperation($request);
        printf('Response data: %s' . PHP_EOL, $response->serializeToJsonString());
    } catch (ApiException $ex) {
        printf('Call failed with message: %s' . PHP_EOL, $ex->getMessage());
    }
}
// [END apihub_v1_generated_ApiHub_UpdateApiOperation_sync]
