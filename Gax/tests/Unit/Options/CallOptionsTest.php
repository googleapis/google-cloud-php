<?php
/*
 * Copyright 2026 Google LLC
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

namespace Google\ApiCore\Tests\Unit\Options;

use Google\ApiCore\Options\CallOptions;
use PHPUnit\Framework\TestCase;

class CallOptionsTest extends TestCase
{
    public function testCallOptionsInstantiation()
    {
        $callback = function (array $headers) {
            return;
        };
        $options = new CallOptions([
            'headers' => ['foo' => ['bar']],
            'timeoutMillis' => 100,
            'metadataCallback' => $callback,
            'transportOptions' => ['baz' => 'qux'],
            'retrySettings' => ['retriesEnabled' => false],
        ]);

        $optionsArray = $options->toArray();
        $this->assertEquals(['foo' => ['bar']], $optionsArray['headers']);
        $this->assertEquals(100, $optionsArray['timeoutMillis']);
        $this->assertEquals(['baz' => 'qux'], $optionsArray['transportOptions']);
        $this->assertSame($callback, $optionsArray['metadataCallback']);
        $this->assertEquals(['foo' => ['bar']], $options->getHeaders());
        $this->assertEquals(100, $options->getTimeoutMillis());
        $this->assertEquals(['baz' => 'qux'], $options->getTransportOptions());
        $this->assertEquals(['retriesEnabled' => false], $options->getRetrySettings());
        $this->assertSame($callback, $options->getMetadataCallback());
        $this->assertNull($options->getMiddlewareOptions());
    }

    public function testMiddlewareOptions()
    {
        $middlewareOptions = ['metricsContext' => 'testValue'];
        $options = new CallOptions([
            'middlewareOptions' => $middlewareOptions,
        ]);

        $optionsArray = $options->toArray();
        $this->assertArrayHasKey('middlewareOptions', $optionsArray);
        $this->assertEquals($middlewareOptions, $optionsArray['middlewareOptions']);
        $this->assertEquals($middlewareOptions, $options->getMiddlewareOptions());
    }

    public function testUnrecognizedOptionsAreIgnored()
    {
        $options = new CallOptions([
            'unrecognizedOption' => 'value',
        ]);

        $this->assertArrayNotHasKey('unrecognizedOption', $options->toArray());
    }
}
