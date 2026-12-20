<?php
/*
 * Copyright 2018 Google LLC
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

namespace Google\ApiCore\Tests\Unit;

use Google\ApiCore\UriTrait;
use GuzzleHttp\Psr7\Uri;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class UriTraitTest extends TestCase
{
    private $implementation;

    public function setUp(): void
    {
        $this->implementation = new class {
            use UriTrait;

            public function validate(
                mixed $expectedUri,
                mixed $candidateUri,
                string $label = 'URI',
                string $expectedLabel = 'Configured endpoint',
                bool $upgradeHttpToHttps = false
            ): string {
                return $this->validateSameOriginUri(
                    $expectedUri,
                    $candidateUri,
                    $label,
                    $expectedLabel,
                    $upgradeHttpToHttps
                );
            }
        };
    }

    /**
     * @dataProvider queryProvider
     */
    public function testBuildsUriWithQuery($expectedQuery, $query)
    {
        $baseUri = 'http://www.example.com';
        $uri = $this->implementation->buildUriWithQuery($baseUri, $query);

        $this->assertEquals($baseUri . $expectedQuery, (string) $uri);
    }

    public function queryProvider()
    {
        return [
            ['?narf=yes', ['narf' => 'yes']],
            ['?narf=true', ['narf' => true]],
            ['?narf=false', ['narf' => false]],
            ['?narf=0', ['narf' => '0']]
        ];
    }

    /**
     * @dataProvider validSameOriginUriProvider
     */
    public function testValidateSameOriginUriAllowsMatchingOrigin(
        mixed $expectedUri,
        mixed $candidateUri,
        string $expectedResult,
        bool $upgradeHttpToHttps = false
    ) {
        $this->assertSame(
            $expectedResult,
            $this->implementation->validate(
                $expectedUri,
                $candidateUri,
                'URI',
                'Configured endpoint',
                $upgradeHttpToHttps
            )
        );
    }

    public function validSameOriginUriProvider(): array
    {
        return [
            'same https origin' => [
                'https://storage.googleapis.com/upload/v1',
                'https://storage.googleapis.com/upload/v1?upload_id=abc',
                'https://storage.googleapis.com/upload/v1?upload_id=abc',
            ],
            'canonical default port' => [
                new Uri('https://storage.googleapis.com:443/upload'),
                'https://STORAGE.GOOGLEAPIS.COM/upload?upload_id=abc',
                'https://storage.googleapis.com/upload?upload_id=abc',
            ],
            'upgrades http to https when enabled' => [
                'https://localhost:7469/v1/files:upload',
                'http://localhost:7469/resumable/upload?sid=abc',
                'https://localhost:7469/resumable/upload?sid=abc',
                true,
            ],
        ];
    }

    /**
     * @dataProvider invalidSameOriginUriProvider
     */
    public function testValidateSameOriginUriRejectsInvalidOrMismatchedUri(
        mixed $expectedUri,
        mixed $candidateUri,
        string $expectedMessage,
        bool $upgradeHttpToHttps = false
    ) {
        try {
            $this->implementation->validate(
                $expectedUri,
                $candidateUri,
                'Upload URL',
                'Configured endpoint',
                $upgradeHttpToHttps
            );
            $this->fail('Expected InvalidArgumentException.');
        } catch (InvalidArgumentException $e) {
            $this->assertSame($expectedMessage, $e->getMessage());
            $this->assertNull($e->getPrevious());
        }
    }

    public function invalidSameOriginUriProvider(): array
    {
        $originMsg = 'Upload URL origin does not match the configured endpoint origin '
            . '(https://storage.googleapis.com).';

        return [
            'different host' => [
                'https://storage.googleapis.com/upload',
                'https://evil.example.net/upload?secret=123',
                $originMsg,
            ],
            'http scheme rejected by default' => [
                'https://storage.googleapis.com/upload',
                'http://storage.googleapis.com/upload?secret=123',
                $originMsg,
            ],
            'explicit port 80 rejected even when upgrading' => [
                'https://storage.googleapis.com/upload',
                'http://storage.googleapis.com:80/upload?secret=123',
                $originMsg,
                true,
            ],
            'different port' => [
                'https://storage.googleapis.com/upload',
                'https://storage.googleapis.com:8443/upload',
                $originMsg,
            ],
            'unexpected userinfo' => [
                'https://storage.googleapis.com/upload',
                'https://user:pass@storage.googleapis.com/upload',
                $originMsg,
            ],
            'non-http scheme' => [
                'https://storage.googleapis.com/upload',
                'file://storage.googleapis.com/etc/passwd',
                'Upload URL must be a valid HTTP(S) URI.',
            ],
            'control characters' => [
                'https://storage.googleapis.com/upload',
                "https://storage.googleapis.com/upload\r\nX-Injected: 1",
                'Upload URL must be a valid HTTP(S) URI.',
            ],
            'malformed uri drops previous exception' => [
                'https://storage.googleapis.com/upload',
                'https://user:secret@:443/upload?token=secret',
                'Upload URL must be a valid HTTP(S) URI.',
            ],
            'invalid expected uri' => [
                '/relative/upload',
                'https://storage.googleapis.com/upload',
                'Configured endpoint must be a valid HTTP(S) URI.',
            ],
        ];
    }
}
