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

    /**
     * @dataProvider sessionStartContentTypes
     */
    public function testGetResumeUri($uri, array $options, array $expectedContentType)
    {
        $resumeUri = 'http://www.example.com/resume';
        $response = new Response(200, ['Location' => $resumeUri]);

        $this->requestWrapper->send(
            Argument::that(function ($arg) use ($expectedContentType) {
                if (!($arg instanceof RequestInterface)) {
                    return false;
                }

                if ($arg->getHeader('Content-Type') !== $expectedContentType) {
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
                Argument::withEntry('disableRedirects', true)
            )
        )->willReturn($response)->shouldBeCalledOnce();

        $uploader = new SignedUrlUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            $uri,
            $options
        );

        $this->assertSame($resumeUri, $uploader->getResumeUri());
    }

    public function sessionStartContentTypes()
    {
        $v2Uri = 'http://www.example.com/bucket/object?GoogleAccessId=a&Expires=1&Signature=s';
        $v4Uri = 'http://www.example.com/bucket/object?X-Goog-SignedHeaders=host&X-Goog-Signature=s';

        return [
            // A V2 signature covers Content-Type, so the default is not sent.
            'V2 URL without contentType' => [$v2Uri, [], []],
            'V2 URL with contentType' => [$v2Uri, ['contentType' => 'text/plain'], ['text/plain']],
            'V2 URL with null contentType' => [$v2Uri, ['contentType' => null], []],
            'V2 URL with Content-Type only in headers' => [
                $v2Uri,
                ['headers' => ['Content-Type' => 'text/plain']],
                ['text/plain'],
            ],
            // V4 URLs list their signed headers, so the default is safe to send.
            'V4 URL without contentType' => [$v4Uri, [], ['application/octet-stream']],
            'V4 URL with contentType' => [$v4Uri, ['contentType' => 'text/plain'], ['text/plain']],
            'V4 UriInterface with lower-case signedheaders key' => [
                new Uri('http://www.example.com/bucket/object?x-goog-signedheaders=host&x-goog-signature=s'),
                [],
                ['application/octet-stream'],
            ],
        ];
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
            $signedUri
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
                    'x-goog-test' => ' hi ',
                    'x-goog-meta-multi' => [' one ', 'two'],
                    'Content-MD5' => '1B2M2Y8AsgTpgAmY7PhCfg==',
                    'Content-Type' => 'text/html',
                    'Host' => 'spoofed.example',
                    'Origin' => 'https://signed.example',
                    'X-Goog-Resumable' => 'override-ignored',
                    'Content-Length' => '999',
                ],
            ]
        );

        $this->assertSame($this->successBody, (string) $uploader->upload());
        $this->assertCount(2, $sentRequests);

        // Signed start headers are sent (values trimmed, arrays joined) and win
        // over the contentType and origin options; only transport headers stay
        // under SDK control.
        $postRequest = $sentRequests[0];
        $this->assertSame('POST', $postRequest->getMethod());
        $this->assertSame('storage.googleapis.com', $postRequest->getHeaderLine('Host'));
        $this->assertSame('text/html', $postRequest->getHeaderLine('Content-Type'));
        $this->assertSame(['0'], $postRequest->getHeader('Content-Length'));
        $this->assertSame('start', $postRequest->getHeaderLine('x-goog-resumable'));
        $this->assertSame('https://signed.example', $postRequest->getHeaderLine('Origin'));
        $this->assertSame('hi', $postRequest->getHeaderLine('x-goog-test'));
        $this->assertSame(['one, two'], $postRequest->getHeader('x-goog-meta-multi'));
        $this->assertSame('1B2M2Y8AsgTpgAmY7PhCfg==', $postRequest->getHeaderLine('Content-MD5'));

        // The options still drive the upload (PUT) requests.
        $putRequest = $sentRequests[1];
        $this->assertSame('PUT', $putRequest->getMethod());
        $this->assertSame('text/plain', $putRequest->getHeaderLine('Content-Type'));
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
            $this->assertStringContainsString('redirect', $e->getMessage());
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

    public function testCreateResumeUriAcceptsUriInterface()
    {
        $sessionUri = 'https://storage.googleapis.com/my-bucket/obj.bin?upload_id=123';
        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) {
                return $request->getMethod() === 'POST'
                    && (string) $request->getUri() === 'https://storage.googleapis.com/my-bucket/obj.bin?sig=1';
            }),
            Argument::allOf(
                Argument::withEntry('shouldSignRequest', false),
                Argument::withEntry('disableRedirects', true)
            )
        )->willReturn(new Response(200, ['Location' => $sessionUri]))->shouldBeCalledOnce();

        $uploader = new SignedUrlUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            new Uri('https://storage.googleapis.com/my-bucket/obj.bin?sig=1')
        );

        $this->assertSame($sessionUri, $uploader->getResumeUri());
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
