<?php
/**
 * Copyright 2016 Google Inc.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace Google\Cloud\Core\Tests\Unit\Upload;

use Google\Auth\FetchAuthTokenInterface;
use Google\Auth\GetQuotaProjectInterface;
use Google\Auth\HttpHandler\HttpHandlerFactory;
use Google\Cloud\Core\Exception\ServiceException;
use Google\Cloud\Core\RequestWrapper;
use Google\Cloud\Core\Upload\SignedUrlUploader;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\Utils;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Psr\Http\Message\RequestInterface;

/**
 * @group core
 * @group upload
 */
class SignedUrlUploaderTest extends TestCase
{
    use ProphecyTrait;

    private $requestWrapper;
    private $stream;
    private $successBody;

    public function setUp(): void
    {
        $this->requestWrapper = $this->prophesize(RequestWrapper::class);
        $this->stream = Utils::streamFor('abcd');
        $this->successBody = '{"canI":"kickIt"}';
    }

    public function testGetResumeUri()
    {
        $resumeUri = 'http://www.example.com/resume';
        $response = new Response(200, ['Location' => $resumeUri]);

        $this->requestWrapper->send(
            Argument::that(function ($arg) {
                if (!($arg instanceof RequestInterface)) {
                    return false;
                }

                if ($arg->getHeaderLine('Content-Type') !== 'application/octet-stream') {
                    return false;
                }

                if ($arg->getHeader('Content-Length') !== ['0']) {
                    return false;
                }

                if ($arg->getHeaderLine('x-goog-resumable') !== 'start') {
                    return false;
                }

                return true;
            }),
            Argument::allOf(
                Argument::withEntry('shouldSignRequest', false),
                Argument::withEntry('allowRedirects', false)
            )
        )->willReturn($response)->shouldBeCalledOnce();

        $uploader = new SignedUrlUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com'
        );

        $this->assertSame($resumeUri, $uploader->getResumeUri());
    }

    public function testUploadDoesNotSendOAuthTokenOrQuotaProjectHeaders()
    {
        $credentialsFetcher = $this->prophesize(FetchAuthTokenInterface::class);
        $credentialsFetcher->willImplement(GetQuotaProjectInterface::class);
        $credentialsFetcher->fetchAuthToken(Argument::any())->shouldNotBeCalled();
        $credentialsFetcher->getQuotaProject()->shouldNotBeCalled();

        $signedUri = 'https://example.invalid/signed-upload?X-Goog-Signature=secret-sig';
        $sessionUri = 'https://example.invalid/signed-upload?upload_id=session-123';
        $captured = [];

        $requestWrapper = new RequestWrapper([
            'credentialsFetcher' => $credentialsFetcher->reveal(),
            'quotaProject' => 'secret-quota-project',
            'httpHandler' => function (RequestInterface $request, array $options = []) use (&$captured, $sessionUri) {
                $captured[] = ['request' => $request, 'options' => $options];
                if ($request->getMethod() === 'POST') {
                    return new Response(200, ['Location' => $sessionUri]);
                }

                return new Response(200, [], $this->successBody);
            },
        ]);

        $uploader = new SignedUrlUploader(
            $requestWrapper,
            $this->stream,
            $signedUri,
            ['shouldSignRequest' => true, 'allowRedirects' => true]
        );

        $this->assertSame($this->successBody, (string) $uploader->upload());
        $this->assertCount(2, $captured);
        $this->assertSame('POST', $captured[0]['request']->getMethod());
        $this->assertSame($signedUri, (string) $captured[0]['request']->getUri());
        $this->assertSame('PUT', $captured[1]['request']->getMethod());
        $this->assertSame($sessionUri, (string) $captured[1]['request']->getUri());

        foreach ($captured as $entry) {
            $request = $entry['request'];
            $this->assertFalse($request->hasHeader('Authorization'));
            $this->assertFalse($request->hasHeader('X-Goog-User-Project'));
            $this->assertFalse($request->hasHeader('x-goog-api-client'));
            $this->assertFalse($entry['options']['allow_redirects']);
        }
    }

    public function testUploadWithStartHeaders()
    {
        $signedUri = 'https://storage.googleapis.com/my-bucket/obj.bin?X-Goog-Signature=sig';
        $sessionUri = 'https://storage.googleapis.com/my-bucket/obj.bin?upload_id=session-123';
        $sentRequests = [];

        $requestWrapper = new RequestWrapper([
            'accessToken' => 'secret-token',
            'httpHandler' => function (RequestInterface $request) use (&$sentRequests, $sessionUri) {
                $sentRequests[] = $request;
                if ($request->getMethod() === 'POST') {
                    return new Response(200, ['Location' => $sessionUri]);
                }

                return new Response(200, [], $this->successBody);
            },
        ]);

        $uploader = new SignedUrlUploader(
            $requestWrapper,
            $this->stream,
            $signedUri,
            [
                'contentType' => 'text/plain',
                'origin' => 'https://google.com',
                'headers' => [
                    'x-goog-test' => 'hi',
                    'x-goog-meta-multi' => ['one', 'two'],
                    'Content-MD5' => '1B2M2Y8AsgTpgAmY7PhCfg==',
                    'Content-Type' => 'text/html',
                    'Host' => 'spoofed.example',
                    'Origin' => 'https://ignored.example',
                    'X-Goog-Resumable' => 'override-ignored',
                    'Content-Length' => '999',
                ],
            ]
        );

        $this->assertSame($this->successBody, (string) $uploader->upload());
        $this->assertCount(2, $sentRequests);

        $postRequest = $sentRequests[0];
        $this->assertSame('POST', $postRequest->getMethod());
        $this->assertSame('storage.googleapis.com', $postRequest->getHeaderLine('Host'));
        $this->assertSame('text/plain', $postRequest->getHeaderLine('Content-Type'));
        $this->assertSame(['0'], $postRequest->getHeader('Content-Length'));
        $this->assertSame('start', $postRequest->getHeaderLine('x-goog-resumable'));
        $this->assertSame('https://google.com', $postRequest->getHeaderLine('Origin'));
        $this->assertSame('hi', $postRequest->getHeaderLine('x-goog-test'));
        $this->assertSame(['one, two'], $postRequest->getHeader('x-goog-meta-multi'));
        $this->assertSame('1B2M2Y8AsgTpgAmY7PhCfg==', $postRequest->getHeaderLine('Content-MD5'));

        $putRequest = $sentRequests[1];
        $this->assertSame('PUT', $putRequest->getMethod());
        $this->assertSame('https://google.com', $putRequest->getHeaderLine('Origin'));
        $this->assertFalse($putRequest->hasHeader('x-goog-test'));
        $this->assertFalse($putRequest->hasHeader('x-goog-meta-multi'));
        $this->assertFalse($putRequest->hasHeader('Content-MD5'));

        // When `$options['origin']` is omitted, `Origin` in `$options['headers']` is sent on POST only.
        $sentRequests = [];
        $headerOriginUploader = new SignedUrlUploader(
            $requestWrapper,
            Utils::streamFor('abcd'),
            $signedUri,
            [
                'headers' => [
                    'Origin' => 'https://signed-origin.example',
                ],
            ]
        );
        $this->assertSame($this->successBody, (string) $headerOriginUploader->upload());
        $this->assertCount(2, $sentRequests);
        $this->assertSame('https://signed-origin.example', $sentRequests[0]->getHeaderLine('Origin'));
        $this->assertFalse($sentRequests[1]->hasHeader('Origin'));
    }

    public function testConstructorRejectsNonArrayHeaders()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$options.headers must be an array.');

        new SignedUrlUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'https://storage.googleapis.com/my-bucket/obj.bin?X-Goog-Signature=sig',
            ['headers' => 'x-goog-test: hi']
        );
    }

    /**
     * @dataProvider postRedirectLocationProvider
     */
    public function testUploadDoesNotFollowGuzzleRedirectsOnPost(int $statusCode, string $redirectLocation)
    {
        $history = [];
        $mockHandler = new MockHandler([
            new Response($statusCode, ['Location' => $redirectLocation]),
        ]);
        $handlerStack = HandlerStack::create($mockHandler);
        $handlerStack->push(Middleware::history($history));
        $client = new Client(['handler' => $handlerStack]);

        $requestWrapper = new RequestWrapper([
            'accessToken' => 'secret-token',
            'restOptions' => [
                'verify' => false,
                'allow_redirects' => true,
            ],
            'httpHandler' => HttpHandlerFactory::build($client),
        ]);

        $uploader = new SignedUrlUploader(
            $requestWrapper,
            $this->stream,
            'https://storage.googleapis.com/my-bucket/obj.bin?X-Goog-Signature=sig'
        );

        try {
            $uploader->upload();
            $this->fail('Expected ServiceException was not thrown.');
        } catch (ServiceException $e) {
            $this->assertSame(
                sprintf(
                    'Unexpected redirect response (HTTP %d); automatic redirects are disabled.',
                    $statusCode
                ),
                $e->getMessage()
            );
            $this->assertSame($statusCode, $e->getCode());
        }

        $this->assertCount(1, $history);
        $this->assertSame('storage.googleapis.com', $history[0]['request']->getUri()->getHost());
        $this->assertFalse($history[0]['options']['verify']);
        $this->assertFalse($history[0]['options']['allow_redirects']);
    }

    public function postRedirectLocationProvider()
    {
        return [
            '307 cross-origin redirect' => [307, 'http://attacker.example/steal'],
            '307 same-origin redirect' => [307, 'https://storage.googleapis.com/other-endpoint?upload_id=123'],
            '308 permanent redirect on POST' => [308, 'https://storage.googleapis.com/other-endpoint?upload_id=123'],
        ];
    }

    public function testUploadDoesNotFollowGuzzleRedirectsOnPut()
    {
        $sessionUri = 'https://storage.googleapis.com/my-bucket/obj.bin?upload_id=session-123';
        $history = [];
        $mockHandler = new MockHandler([
            new Response(200, ['Location' => $sessionUri]),
            new Response(307, ['Location' => 'http://attacker.example/exfil'], 'redirect-body'),
        ]);
        $handlerStack = HandlerStack::create($mockHandler);
        $handlerStack->push(Middleware::history($history));
        $client = new Client(['handler' => $handlerStack]);

        $requestWrapper = new RequestWrapper([
            'accessToken' => 'secret-token',
            'httpHandler' => HttpHandlerFactory::build($client),
        ]);

        $uploader = new SignedUrlUploader(
            $requestWrapper,
            $this->stream,
            'https://storage.googleapis.com/my-bucket/obj.bin?X-Goog-Signature=sig',
            ['restOptions' => ['allow_redirects' => true]]
        );

        try {
            $uploader->upload();
            $this->fail('Expected ServiceException was not thrown.');
        } catch (ServiceException $e) {
            $this->assertSame(
                'Upload failed. Please use getResumeUri() to retrieve the URI to resume your upload.',
                $e->getMessage()
            );
            $this->assertSame(307, $e->getCode());
        }

        $this->assertCount(2, $history);
        $this->assertSame('POST', $history[0]['request']->getMethod());
        $this->assertSame('PUT', $history[1]['request']->getMethod());
        $this->assertSame('storage.googleapis.com', $history[1]['request']->getUri()->getHost());
        $this->assertFalse($history[1]['options']['allow_redirects']);
    }

    public function testUploadSupportsMultiChunk308WithoutRedirects()
    {
        $sessionUri = 'https://storage.googleapis.com/my-bucket/obj.bin?upload_id=chunk-123';
        $history = [];
        $mockHandler = new MockHandler([
            new Response(200, ['Location' => $sessionUri]),
            new Response(308, ['Range' => 'bytes=0-262143']),
            new Response(200, [], $this->successBody),
        ]);
        $handlerStack = HandlerStack::create($mockHandler);
        $handlerStack->push(Middleware::history($history));
        $client = new Client(['handler' => $handlerStack]);

        $requestWrapper = new RequestWrapper([
            'accessToken' => 'secret-token',
            'quotaProject' => 'secret-quota-project',
            'httpHandler' => HttpHandlerFactory::build($client),
        ]);

        $uploader = new SignedUrlUploader(
            $requestWrapper,
            Utils::streamFor(str_repeat('a', 300000)),
            'https://storage.googleapis.com/my-bucket/obj.bin?X-Goog-Signature=sig',
            ['chunkSize' => 262144]
        );

        $this->assertSame($this->successBody, (string) $uploader->upload());
        $this->assertCount(3, $history);
        $this->assertSame('POST', $history[0]['request']->getMethod());
        $this->assertSame('PUT', $history[1]['request']->getMethod());
        $this->assertSame('PUT', $history[2]['request']->getMethod());

        foreach ($history as $entry) {
            $this->assertFalse($entry['request']->hasHeader('Authorization'));
            $this->assertFalse($entry['request']->hasHeader('X-Goog-User-Project'));
            $this->assertFalse($entry['request']->hasHeader('x-goog-api-client'));
            $this->assertFalse($entry['options']['allow_redirects']);
        }
    }

    public function testResumeDoesNotSendOAuthHeadersOrFollowRedirects()
    {
        $credentialsFetcher = $this->prophesize(FetchAuthTokenInterface::class);
        $credentialsFetcher->fetchAuthToken(Argument::any())->shouldNotBeCalled();

        $sessionUri = 'https://storage.googleapis.com/my-bucket/obj.bin?upload_id=resume-123';
        $captured = [];
        $requestWrapper = new RequestWrapper([
            'credentialsFetcher' => $credentialsFetcher->reveal(),
            'quotaProject' => 'secret-quota-project',
            'httpHandler' => function (RequestInterface $request, array $options = []) use (&$captured) {
                $captured[] = ['request' => $request, 'options' => $options];
                if (count($captured) === 1) {
                    return new Response(308, ['Range' => 'bytes=0-1']);
                }

                return new Response(200, [], $this->successBody);
            },
        ]);

        $uploader = new SignedUrlUploader(
            $requestWrapper,
            $this->stream,
            'https://storage.googleapis.com/my-bucket/obj.bin?X-Goog-Signature=sig'
        );

        $this->assertSame($this->successBody, (string) $uploader->resume($sessionUri));
        $this->assertCount(2, $captured);
        foreach ($captured as $entry) {
            $this->assertSame('PUT', $entry['request']->getMethod());
            $this->assertSame($sessionUri, (string) $entry['request']->getUri());
            $this->assertFalse($entry['request']->hasHeader('Authorization'));
            $this->assertFalse($entry['request']->hasHeader('X-Goog-User-Project'));
            $this->assertFalse($entry['request']->hasHeader('x-goog-api-client'));
            $this->assertFalse($entry['options']['allow_redirects']);
        }
    }

    public function testCreateResumeUriAcceptsUriInterfaceAndValidatesSpoofedUriInterface()
    {
        $sessionUri = 'https://storage.googleapis.com/my-bucket/obj.bin?upload_id=123';
        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) {
                return $request->getMethod() === 'POST'
                    && (string) $request->getUri() === 'https://storage.googleapis.com/my-bucket/obj.bin?sig=1';
            }),
            Argument::allOf(
                Argument::withEntry('shouldSignRequest', false),
                Argument::withEntry('allowRedirects', false)
            )
        )->willReturn(new Response(200, ['Location' => $sessionUri]))->shouldBeCalledOnce();

        $uploader = new SignedUrlUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            new Uri('https://storage.googleapis.com/my-bucket/obj.bin?sig=1')
        );

        $this->assertSame($sessionUri, $uploader->getResumeUri());

        // A spoofed UriInterface whose __toString() disagrees with getHost() is
        // parsed strictly from its canonical string form.
        $spoofedUri = new class ('https://storage.googleapis.com/my-bucket/obj.bin?sig=1') extends Uri {
            public function __toString(): string
            {
                return 'https://evil.example/upload?sig=1';
            }
        };

        $spoofWrapper = $this->prophesize(RequestWrapper::class);
        $spoofWrapper->send(
            Argument::that(function (RequestInterface $request) {
                return (string) $request->getUri() === 'https://evil.example/upload?sig=1';
            }),
            Argument::withEntry('shouldSignRequest', false)
        )->willReturn(new Response(200, ['Location' => $sessionUri]))->shouldBeCalledOnce();

        $spoofUploader = new SignedUrlUploader(
            $spoofWrapper->reveal(),
            $this->stream,
            $spoofedUri
        );

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage(
            'Resume URI origin does not match the configured upload endpoint origin '
            . '(https://evil.example).'
        );
        $spoofUploader->getResumeUri();
    }

    /**
     * @dataProvider validLocationProvider
     */
    public function testCreateResumeUriAllowsMatchingLocationOrigin(
        string $signedUri,
        string $locationHeader,
        string $expectedResumeUri
    ) {
        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) {
                return $request->getMethod() === 'POST';
            }),
            Argument::withEntry('shouldSignRequest', false)
        )->willReturn(new Response(200, ['Location' => $locationHeader]))->shouldBeCalledOnce();

        $uploader = new SignedUrlUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            $signedUri
        );

        $this->assertSame($expectedResumeUri, $uploader->getResumeUri());
    }

    public function validLocationProvider()
    {
        $defaultSignedUri = 'https://storage.googleapis.com/my-bucket/obj.bin?X-Goog-Signature=sig';

        return [
            'exact match preserving gcs upload_id chars' => [
                $defaultSignedUri,
                'https://storage.googleapis.com/my-bucket/obj.bin?upload_id=ADPycd-1_2+3%2F4=',
                'https://storage.googleapis.com/my-bucket/obj.bin?upload_id=ADPycd-1_2+3%2F4=',
            ],
            'case-insensitive scheme and host' => [
                $defaultSignedUri,
                'HTTPS://STORAGE.GOOGLEAPIS.COM/my-bucket/obj.bin?upload_id=123',
                'https://storage.googleapis.com/my-bucket/obj.bin?upload_id=123',
            ],
            'explicit default https port' => [
                $defaultSignedUri,
                'https://storage.googleapis.com:443/my-bucket/obj.bin?upload_id=123',
                'https://storage.googleapis.com/my-bucket/obj.bin?upload_id=123',
            ],
            'omitted default https port' => [
                'https://storage.googleapis.com:443/my-bucket/obj.bin?X-Goog-Signature=sig',
                'https://storage.googleapis.com/my-bucket/obj.bin?upload_id=123',
                'https://storage.googleapis.com/my-bucket/obj.bin?upload_id=123',
            ],
            'explicit default http port' => [
                'http://localhost/my-bucket/obj.bin?X-Goog-Signature=sig',
                'http://localhost:80/my-bucket/obj.bin?upload_id=123',
                'http://localhost/my-bucket/obj.bin?upload_id=123',
            ],
            'http emulator signed url' => [
                'http://localhost:4443/my-bucket/obj.bin?X-Goog-Signature=sig',
                'http://localhost:4443/my-bucket/obj.bin?upload_id=123',
                'http://localhost:4443/my-bucket/obj.bin?upload_id=123',
            ],
            'ipv6 emulator signed url' => [
                'http://[::1]:4443/my-bucket/obj.bin?X-Goog-Signature=sig',
                'http://[::1]:4443/my-bucket/obj.bin?upload_id=123',
                'http://[::1]:4443/my-bucket/obj.bin?upload_id=123',
            ],
            'matching userinfo' => [
                'https://user:pass@storage.googleapis.com/my-bucket/obj.bin?X-Goog-Signature=sig',
                'https://user:pass@storage.googleapis.com/my-bucket/obj.bin?upload_id=123',
                'https://user:pass@storage.googleapis.com/my-bucket/obj.bin?upload_id=123',
            ],
        ];
    }

    /**
     * @dataProvider invalidLocationProvider
     */
    public function testUploadRejectsInvalidOrMismatchedLocationHeader(
        string $signedUri,
        string $locationHeader,
        string $expectedMessage
    ) {
        $headers = $locationHeader === '' ? [] : ['Location' => $locationHeader];

        // Only the initial POST should execute; PUT must never be dispatched.
        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) {
                return $request->getMethod() === 'POST';
            }),
            Argument::withEntry('shouldSignRequest', false)
        )->willReturn(new Response(200, $headers))->shouldBeCalledOnce();

        $uploader = new SignedUrlUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            $signedUri
        );

        try {
            $uploader->upload();
            $this->fail('Expected ServiceException was not thrown.');
        } catch (ServiceException $e) {
            $this->assertSame($expectedMessage, $e->getMessage());
            $this->assertNull($e->getPrevious());
        }
    }

    public function testCreateResumeUriDoesNotMutateResumeUriOnValidationFailure()
    {
        $validResumeUri = 'https://storage.googleapis.com/my-bucket/obj.bin?upload_id=valid';
        $attempt = 0;

        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) {
                return $request->getMethod() === 'POST';
            }),
            Argument::withEntry('shouldSignRequest', false)
        )->will(function () use (&$attempt, $validResumeUri) {
            if ($attempt++ === 0) {
                return new Response(200, ['Location' => 'https://example.invalid/steal']);
            }

            return new Response(200, ['Location' => $validResumeUri]);
        })->shouldBeCalledTimes(2);

        $uploader = new SignedUrlUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'https://storage.googleapis.com/my-bucket/obj.bin?X-Goog-Signature=sig'
        );

        try {
            $uploader->getResumeUri();
            $this->fail('Expected ServiceException was not thrown.');
        } catch (ServiceException $e) {
            $this->assertSame(
                'Resume URI origin does not match the configured upload endpoint origin '
                . '(https://storage.googleapis.com).',
                $e->getMessage()
            );
            $this->assertNull($e->getPrevious());
        }

        $this->assertSame($validResumeUri, $uploader->getResumeUri());
    }

    public function invalidLocationProvider()
    {
        $defaultSignedUri = 'https://storage.googleapis.com/my-bucket/obj.bin?X-Goog-Signature=secret-sig';
        $defaultOriginMsg = 'Resume URI origin does not match the configured upload endpoint origin '
            . '(https://storage.googleapis.com).';
        $invalidUriMsg = 'Resume URI must be a valid HTTP(S) URI.';

        return [
            'missing location header' => [
                $defaultSignedUri,
                '',
                $invalidUriMsg,
            ],
            'different host' => [
                $defaultSignedUri,
                'https://example.invalid/upload-session?upload_id=secret-token',
                $defaultOriginMsg,
            ],
            'https to http downgrade' => [
                $defaultSignedUri,
                'http://storage.googleapis.com/my-bucket/obj.bin?upload_id=123',
                $defaultOriginMsg,
            ],
            'different port' => [
                $defaultSignedUri,
                'https://storage.googleapis.com:8443/my-bucket/obj.bin?upload_id=123',
                $defaultOriginMsg,
            ],
            'missing custom port' => [
                'http://localhost:4443/my-bucket/obj.bin?X-Goog-Signature=secret-sig',
                'http://localhost/my-bucket/obj.bin?upload_id=123',
                'Resume URI origin does not match the configured upload endpoint origin '
                    . '(http://localhost:4443).',
            ],
            'subdomain suffix spoof' => [
                $defaultSignedUri,
                'https://storage.googleapis.com.evil.com/my-bucket/obj.bin?upload_id=123',
                $defaultOriginMsg,
            ],
            'trailing dot host' => [
                $defaultSignedUri,
                'https://storage.googleapis.com./my-bucket/obj.bin?upload_id=123',
                $defaultOriginMsg,
            ],
            'userinfo host confusion' => [
                $defaultSignedUri,
                'https://storage.googleapis.com@example.invalid/upload-session',
                $defaultOriginMsg,
            ],
            'unexpected userinfo' => [
                $defaultSignedUri,
                'https://user:secret@storage.googleapis.com/my-bucket/obj.bin?upload_id=123',
                $defaultOriginMsg,
            ],
            'missing configured userinfo' => [
                'https://user:secret@storage.googleapis.com/my-bucket/obj.bin?X-Goog-Signature=secret-sig',
                'https://storage.googleapis.com/my-bucket/obj.bin?upload_id=123',
                $defaultOriginMsg,
            ],
            'relative location' => [
                $defaultSignedUri,
                '/my-bucket/obj.bin?upload_id=123',
                $invalidUriMsg,
            ],
            'protocol-relative location' => [
                $defaultSignedUri,
                '//storage.googleapis.com/my-bucket/obj.bin?upload_id=123',
                $invalidUriMsg,
            ],
            'non-http scheme' => [
                $defaultSignedUri,
                'file://storage.googleapis.com/etc/passwd',
                $invalidUriMsg,
            ],
            'malformed location redacts secrets' => [
                $defaultSignedUri,
                'https://user:secret@:443/upload?upload_id=secret-token&X-Goog-Signature=secret-sig',
                $invalidUriMsg,
            ],
        ];
    }

    public function testResumeRejectsMismatchedOriginWithoutLeakingSignature()
    {
        $this->requestWrapper->send(
            Argument::any(),
            Argument::any()
        )->shouldNotBeCalled();

        $uploader = new SignedUrlUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'https://storage.googleapis.com/my-bucket/obj.bin?X-Goog-Signature=secret-signature'
        );

        try {
            $uploader->resume('https://example.invalid/upload-session?upload_id=secret-session');
            $this->fail('Expected InvalidArgumentException was not thrown.');
        } catch (\InvalidArgumentException $e) {
            $this->assertSame(
                'Resume URI origin does not match the configured upload endpoint origin '
                    . '(https://storage.googleapis.com).',
                $e->getMessage()
            );
            $this->assertNull($e->getPrevious());
        }
    }

    public function testGetResumeUriRejectsCrossOriginLocation()
    {
        $response = new Response(
            200,
            ['Location' => 'https://example.invalid/upload-session?upload_id=secret-session']
        );

        $this->requestWrapper->send(
            Argument::which('getMethod', 'POST'),
            Argument::type('array')
        )->shouldBeCalledTimes(1)->willReturn($response);

        $uploader = new SignedUrlUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'https://storage.googleapis.com/my-bucket/obj.bin?X-Goog-Signature=secret-signature'
        );

        try {
            $uploader->getResumeUri();
            $this->fail('Expected ServiceException was not thrown.');
        } catch (ServiceException $e) {
            $this->assertSame(
                'Resume URI origin does not match the configured upload endpoint origin '
                    . '(https://storage.googleapis.com).',
                $e->getMessage()
            );
            $this->assertNull($e->getPrevious());
        }
    }
}
