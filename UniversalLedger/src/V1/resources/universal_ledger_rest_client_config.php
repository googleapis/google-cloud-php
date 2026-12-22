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
        'google.cloud.universalledger.v1.UniversalLedger' => [
            'GetEndpoint' => [
                'method' => 'get',
                'uriTemplate' => '/v1/{name=projects/*/locations/*/endpoints/*}',
                'placeholders' => [
                    'name' => [
                        'getters' => [
                            'getName',
                        ],
                    ],
                ],
            ],
            'ListEndpoints' => [
                'method' => 'get',
                'uriTemplate' => '/v1/{parent=projects/*/locations/*}/endpoints',
                'placeholders' => [
                    'parent' => [
                        'getters' => [
                            'getParent',
                        ],
                    ],
                ],
            ],
            'QueryAccount' => [
                'method' => 'get',
                'uriTemplate' => '/v1/{endpoint=projects/*/locations/*/endpoints/*}:queryAccount',
                'placeholders' => [
                    'endpoint' => [
                        'getters' => [
                            'getEndpoint',
                        ],
                    ],
                ],
            ],
            'QueryData' => [
                'method' => 'post',
                'uriTemplate' => '/v1/{endpoint=projects/*/locations/*/endpoints/*}:queryData',
                'body' => '*',
                'placeholders' => [
                    'endpoint' => [
                        'getters' => [
                            'getEndpoint',
                        ],
                    ],
                ],
            ],
            'QueryTransactionState' => [
                'method' => 'get',
                'uriTemplate' => '/v1/{endpoint=projects/*/locations/*/endpoints/*}:queryTransactionState',
                'placeholders' => [
                    'endpoint' => [
                        'getters' => [
                            'getEndpoint',
                        ],
                    ],
                ],
            ],
            'SubmitOperationalTransaction' => [
                'method' => 'post',
                'uriTemplate' => '/v1/{endpoint=projects/*/locations/*/endpoints/*}:submitOperationalTransaction',
                'body' => '*',
                'placeholders' => [
                    'endpoint' => [
                        'getters' => [
                            'getEndpoint',
                        ],
                    ],
                ],
            ],
            'SubmitTransaction' => [
                'method' => 'post',
                'uriTemplate' => '/v1/{endpoint=projects/*/locations/*/endpoints/*}:submitTransaction',
                'body' => '*',
                'placeholders' => [
                    'endpoint' => [
                        'getters' => [
                            'getEndpoint',
                        ],
                    ],
                ],
            ],
        ],
    ],
    'numericEnums' => true,
];
