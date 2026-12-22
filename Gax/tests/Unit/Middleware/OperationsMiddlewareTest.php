<?php
/*
 * Copyright 2021 Google LLC
 * All rights reserved.
 *
 * Redistribution and use in source and binary forms, with or without
 * modification, are permitted provided that the following conditions are
 * met:
 *
 *     * Redistributions of source code must retain the above copyright
 * notice, this list of conditions and the following disclaimer.
 *     * Redistributions in binary form must reproduce the above
 * copyright notice, this list of conditions and the following disclaimer
 * in the documentation and/or other materials provided with the
 * distribution.
 *     * Neither the name of Google Inc. nor the names of its
 * contributors may be used to endorse or promote products derived from
 * this software without specific prior written permission.
 *
 * THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS
 * "AS IS" AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT
 * LIMITED TO, THE IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS FOR
 * A PARTICULAR PURPOSE ARE DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT
 * OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT, INDIRECT, INCIDENTAL,
 * SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING, BUT NOT
 * LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
 * DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY
 * THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT
 * (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE
 * OF THIS SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
 */

namespace Google\ApiCore\Tests\Unit\Middleware;

use Google\ApiCore\Call;
use Google\LongRunning\Client\OperationsClient;
use Google\ApiCore\Middleware\OperationsMiddleware;
use Google\ApiCore\Testing\MockRequest;
use Google\Protobuf\Internal\Message;
use GuzzleHttp\Promise\Promise;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;

class OperationsMiddlewareTest extends TestCase
{
    use ProphecyTrait;

    public function testOperationNameMethodDescriptor()
    {
        $call = $this->prophesize(Call::class);
        $operationsClient = $this->prophesize(OperationsClient::class);

        $descriptor = [
            'operationNameMethod' => 'getPageToken'
        ];
        $handler = function (Call $call, $options) use (&$callCount) {
            return $promise = new Promise(function () use (&$promise) {
                $response = new MockRequest(['page_token' => 'abc']);
                $promise->resolve($response);
            });
        };
        $middleware = new OperationsMiddleware($handler, $operationsClient->reveal(), $descriptor);
        $response = $middleware(
            $call->reveal(),
            []
        )->wait();

        $this->assertEquals('abc', $response->getName());
    }

    public function testOperationNameMethodMagicCall()
    {
        $call = $this->prophesize(Call::class);
        $operationsClient = $this->prophesize(OperationsClient::class);

        $handler = function (Call $call, $options) {
            return $promise = new Promise(function () use (&$promise) {
                $response = new class() extends Message {
                    public function __construct()
                    {
                    }

                    public function __call(string $name, array $arguments): mixed
                    {
                        return $name === 'getName' ? 'operations/magic-123' : null;
                    }
                };
                $promise->resolve($response);
            });
        };
        $middleware = new OperationsMiddleware($handler, $operationsClient->reveal(), []);
        $response = $middleware(
            $call->reveal(),
            []
        )->wait();

        $this->assertEquals('operations/magic-123', $response->getName());
    }
}
