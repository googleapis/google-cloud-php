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

return [
    'interfaces' => [
        'google.ads.admanager.v1.ProposalLineItemService' => [
            'BatchArchiveProposalLineItems' => [
                'method' => 'post',
                'uriTemplate' => '/v1/{parent=networks/*}/proposalLineItems:batchArchive',
                'body' => '*',
                'placeholders' => [
                    'parent' => [
                        'getters' => [
                            'getParent',
                        ],
                    ],
                ],
            ],
            'BatchCreateProposalLineItems' => [
                'method' => 'post',
                'uriTemplate' => '/v1/{parent=networks/*}/proposalLineItems:batchCreate',
                'body' => '*',
                'placeholders' => [
                    'parent' => [
                        'getters' => [
                            'getParent',
                        ],
                    ],
                ],
            ],
            'BatchPauseProposalLineItems' => [
                'method' => 'post',
                'uriTemplate' => '/v1/{parent=networks/*}/proposalLineItems:batchPause',
                'body' => '*',
                'placeholders' => [
                    'parent' => [
                        'getters' => [
                            'getParent',
                        ],
                    ],
                ],
            ],
            'BatchReleaseProposalLineItems' => [
                'method' => 'post',
                'uriTemplate' => '/v1/{parent=networks/*}/proposalLineItems:batchRelease',
                'body' => '*',
                'placeholders' => [
                    'parent' => [
                        'getters' => [
                            'getParent',
                        ],
                    ],
                ],
            ],
            'BatchReserveProposalLineItems' => [
                'method' => 'post',
                'uriTemplate' => '/v1/{parent=networks/*}/proposalLineItems:batchReserve',
                'body' => '*',
                'placeholders' => [
                    'parent' => [
                        'getters' => [
                            'getParent',
                        ],
                    ],
                ],
            ],
            'BatchResumeProposalLineItems' => [
                'method' => 'post',
                'uriTemplate' => '/v1/{parent=networks/*}/proposalLineItems:batchResume',
                'body' => '*',
                'placeholders' => [
                    'parent' => [
                        'getters' => [
                            'getParent',
                        ],
                    ],
                ],
            ],
            'BatchUnarchiveProposalLineItems' => [
                'method' => 'post',
                'uriTemplate' => '/v1/{parent=networks/*}/proposalLineItems:batchUnarchive',
                'body' => '*',
                'placeholders' => [
                    'parent' => [
                        'getters' => [
                            'getParent',
                        ],
                    ],
                ],
            ],
            'BatchUpdateProposalLineItems' => [
                'method' => 'post',
                'uriTemplate' => '/v1/{parent=networks/*}/proposalLineItems:batchUpdate',
                'body' => '*',
                'placeholders' => [
                    'parent' => [
                        'getters' => [
                            'getParent',
                        ],
                    ],
                ],
            ],
            'CreateProposalLineItem' => [
                'method' => 'post',
                'uriTemplate' => '/v1/{parent=networks/*}/proposalLineItems',
                'body' => 'proposal_line_item',
                'placeholders' => [
                    'parent' => [
                        'getters' => [
                            'getParent',
                        ],
                    ],
                ],
            ],
            'GetProposalLineItem' => [
                'method' => 'get',
                'uriTemplate' => '/v1/{name=networks/*/proposalLineItems/*}',
                'placeholders' => [
                    'name' => [
                        'getters' => [
                            'getName',
                        ],
                    ],
                ],
            ],
            'ListProposalLineItems' => [
                'method' => 'get',
                'uriTemplate' => '/v1/{parent=networks/*}/proposalLineItems',
                'placeholders' => [
                    'parent' => [
                        'getters' => [
                            'getParent',
                        ],
                    ],
                ],
            ],
            'UpdateProposalLineItem' => [
                'method' => 'patch',
                'uriTemplate' => '/v1/{proposal_line_item.name=networks/*/proposalLineItems/*}',
                'body' => 'proposal_line_item',
                'placeholders' => [
                    'proposal_line_item.name' => [
                        'getters' => [
                            'getProposalLineItem',
                            'getName',
                        ],
                    ],
                ],
            ],
        ],
        'google.longrunning.Operations' => [
            'CancelOperation' => [
                'method' => 'post',
                'uriTemplate' => '/v1/{name=networks/*/operations/reports/runs/*}:cancel',
                'placeholders' => [
                    'name' => [
                        'getters' => [
                            'getName',
                        ],
                    ],
                ],
            ],
            'GetOperation' => [
                'method' => 'get',
                'uriTemplate' => '/v1/{name=networks/*/operations/reports/runs/*}',
                'placeholders' => [
                    'name' => [
                        'getters' => [
                            'getName',
                        ],
                    ],
                ],
            ],
        ],
    ],
    'numericEnums' => true,
];
