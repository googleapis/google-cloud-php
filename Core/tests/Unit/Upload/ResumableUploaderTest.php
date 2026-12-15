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

use Google\Auth\HttpHandler\HttpHandlerFactory;
use Google\Cloud\Core\Exception\GoogleException;
use Google\Cloud\Core\Exception\ServiceException;
use Google\Cloud\Core\RequestWrapper;
use Google\Cloud\Core\Upload\ResumableUploader;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\Utils;
use InvalidArgumentException;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Argument;

/**
 * @group core
 * @group upload
 */
class ResumableUploaderTest extends TestCase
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

    public function testUploadsData()
    {
        $response = new Response(200, ['Location' => 'http://www.example.com/resume'], $this->successBody);

        $this->requestWrapper->send(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->willReturn($response);

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com'
        );

        $this->assertEquals(json_decode($this->successBody, true), $uploader->upload());
    }

    public function testUploadsDataWithCallback()
    {
        $response = new Response(200, ['Location' => 'http://www.example.com/resume'], $this->successBody);

        $called = false;
        $callback = function () use (&$called) {
            $called = true;
        };

        $this->requestWrapper->send(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->willReturn($response);

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com',
            ['uploadProgressCallback' => $callback]
        );

        $this->assertEquals(json_decode($this->successBody, true), $uploader->upload());
        $this->assertTrue($called);
    }

    public function testUploadsDataWithInvalidCallback()
    {
        $this->expectException(InvalidArgumentException::class);

        $callback = 'foo';

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com',
            ['uploadProgressCallback' => $callback]
        );
    }

    public function testGetResumeUri()
    {
        $resumeUri = 'http://www.example.com/resume';
        $response = new Response(200, ['Location' => $resumeUri]);

        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) {
                return $request->getHeader('X-Upload-Content-Length') === ['4'];
            }),
            Argument::type('array')
        )->willReturn($response);

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com'
        );

        $this->assertEquals($resumeUri, $uploader->getResumeUri());
    }

    public function testResumeUploadReturnsIfAlreadySuccessful()
    {
        $response = new Response(200, [], $this->successBody);

        $this->requestWrapper->send(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->willReturn($response);

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com'
        );

        $this->assertEquals(
            json_decode($this->successBody, true),
            $uploader->resume('http://www.example.com/some-resume-uri')
        );
    }

    public function testResumesFailedUpload()
    {
        $response = new Response(200, [], $this->successBody);
        $statusResponse = new Response(200, ['Range' => 'bytes 0-2']);

        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) {
                return $request->getMethod() === 'PUT'
                    && (string) $request->getUri() === 'http://www.example.com/some-resume-uri'
                    && $request->getHeaderLine('Content-Range') === 'bytes */4';
            }),
            Argument::type('array')
        )->willReturn($statusResponse)->shouldBeCalledOnce();

        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) {
                return $request->getMethod() === 'PUT'
                    && (string) $request->getUri() === 'http://www.example.com/some-resume-uri'
                    && $request->getHeaderLine('Content-Range') === 'bytes 3-3/4';
            }),
            Argument::type('array')
        )->willReturn($response)->shouldBeCalledOnce();

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com'
        );

        $this->assertEquals(
            json_decode($this->successBody, true),
            $uploader->resume('http://www.example.com/some-resume-uri')
        );
    }

    public function testResumeFinishedUpload()
    {
        $statusResponse = new Response(200, [], $this->successBody);

        $this->requestWrapper->send(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->willReturn($statusResponse);

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com'
        );

        $this->assertEquals(
            json_decode($this->successBody, true),
            $uploader->resume('http://www.example.com/some-resume-uri')
        );
    }

    /**
     * This tests whether retry related options are properly set in the
     * abstract uploader class. Since we already had these tests for
     * ResumableUploader class which extends the AbstractUploader class,
     * thus testing it here would be sufficient.
     */
    public function testRetryOptionsPassing()
    {
        $attempt = 0;
        $retryFunctionCalled = false;
        $retryListenerCalled = false;
        $requestWrapper = new RequestWrapper([
            'httpHandler' => function () use (&$attempt) {
                if ($attempt++ < 1) {
                    throw new \Exception('retry!');
                }
                return new Response(200, ['Location' => 'http://www.example.com/resume'], $this->successBody);
            },
            'authHttpHandler' => function () {
                return new Response(200, [], '{"access_token": "abc"}');
            },
        ]);
        $options = [
            'restRetryFunction' => function () use (&$retryFunctionCalled) {
                $retryFunctionCalled = true;
                return true;
            },
            'restRetryListener' => function () use (&$retryListenerCalled) {
                $retryListenerCalled = true;
            },
        ];
        $uploader = new ResumableUploader(
            $requestWrapper,
            $this->stream,
            'http://www.example.com',
            $options
        );
        $uploader->upload();

        $this->assertTrue($retryFunctionCalled);
        $this->assertTrue($retryListenerCalled);
    }

    public function testUploadSendsGoogHashOnFinalChunk()
    {
        $hashValue = 'crc32c=abc123';
        $resumeUri = 'http://www.example.com/resume';

        $this->requestWrapper->send(
            Argument::which('getMethod', 'POST'),
            Argument::type('array')
        )->willReturn(new Response(200, ['Location' => $resumeUri]));

        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) use ($hashValue) {
                return $request->getHeaderLine('X-Goog-Hash') === $hashValue;
            }),
            Argument::type('array')
        )->willReturn(new Response(200, [], $this->successBody));

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com',
            [
                'restOptions' => [
                    'headers' => ['X-Goog-Hash' => $hashValue]
                ]
            ]
        );

        $this->assertEquals(json_decode($this->successBody, true), $uploader->upload());
    }

    public function testUploadDoesNotSendGoogHashOnIntermediateChunk()
    {
        $hashValue = 'crc32c=abc123';
        $resumeUri = 'http://www.example.com/resume';

        $this->requestWrapper->send(
            Argument::which('getMethod', 'POST'),
            Argument::type('array')
        )->willReturn(new Response(200, ['Location' => $resumeUri]));

        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) {
                return $request->getHeaderLine('Content-Range') === 'bytes 0-1/4'
                    && $request->getHeader('Content-Length') === ['2']
                    && !$request->hasHeader('X-Goog-Hash');
            }),
            Argument::type('array')
        )->willReturn(new Response(308, ['Range' => 'bytes 0-1']));

        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) {
                return $request->getHeaderLine('Content-Range') === 'bytes 2-3/4';
            }),
            Argument::type('array')
        )->willReturn(new Response(200, [], $this->successBody));

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream, // size 4
            'http://www.example.com',
            [
                'chunkSize' => 2, // Force multi-chunk upload
                'restOptions' => [
                    'headers' => ['X-Goog-Hash' => $hashValue]
                ]
            ]
        );

        $this->assertEquals(json_decode($this->successBody, true), $uploader->upload());
    }

    public function testGoogHashOnlyOnFinalChunkOfMultiChunkUpload()
    {
        $hashValue = 'crc32c=abc123';
        $resumeUri = 'http://www.example.com/resume';
        $this->stream = Utils::streamFor('01234567'); // 8 bytes total

        $this->requestWrapper->send(
            Argument::which('getMethod', 'POST'),
            Argument::type('array')
        )->willReturn(new Response(200, ['Location' => $resumeUri]));

        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) {
                return $request->getHeaderLine('Content-Range') === 'bytes 0-3/8'
                    && !$request->hasHeader('X-Goog-Hash');
            }),
            Argument::type('array')
        )->willReturn(new Response(308, ['Range' => 'bytes 0-3']));

        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) use ($hashValue) {
                return $request->getHeaderLine('Content-Range') === 'bytes 4-7/8'
                    && $request->getHeaderLine('X-Goog-Hash') === $hashValue;
            }),
            Argument::type('array')
        )->willReturn(new Response(200, [], $this->successBody));

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com',
            [
                'chunkSize' => 4,
                'restOptions' => [
                    'headers' => ['X-Goog-Hash' => $hashValue]
                ]
            ]
        );

        $this->assertEquals(json_decode($this->successBody, true), $uploader->upload());
    }

    public function testThrowsExceptionWhenAttemptsAsyncUpload()
    {
        $this->expectException(GoogleException::class);

        $stream = $this->prophesize(StreamInterface::class);
        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $stream->reveal(),
            'http://www.example.com'
        );

        $uploader->uploadAsync();
    }

    public function testThrowsExceptionWhenResumingNonSeekableStream()
    {
        $this->expectException(GoogleException::class);

        $stream = $this->prophesize(StreamInterface::class);
        $stream->isSeekable()->willReturn(false);
        $stream->getMetadata('uri')->willReturn('blah');

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $stream->reveal(),
            'http://www.example.com'
        );

        $uploader->resume('http://some-resume-uri.example.com');
    }

    /**
     * @dataProvider validResumeUriProvider
     */
    public function testResumeAllowsMatchingOrigin($configuredUri, $resumeUri, string $expectedSentUri)
    {
        $statusResponse = new Response(200, [], $this->successBody);

        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) use ($expectedSentUri) {
                return $request->getMethod() === 'PUT'
                    && (string) $request->getUri() === $expectedSentUri;
            }),
            Argument::type('array')
        )->willReturn($statusResponse)->shouldBeCalledOnce();

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            $configuredUri
        );

        $this->assertSame(
            json_decode($this->successBody, true),
            $uploader->resume($resumeUri)
        );
        $this->assertSame($expectedSentUri, $uploader->getResumeUri());
    }

    public function validResumeUriProvider()
    {
        $defaultEndpoint = 'https://storage.googleapis.com/upload/storage/v1/b/my-bucket/o?uploadType=resumable';

        return [
            'exact match preserving gcs upload_id chars' => [
                $defaultEndpoint,
                'https://storage.googleapis.com/upload/storage/v1/b/my-bucket/o?upload_id=ADPycd-1_2+3%2F4=',
                'https://storage.googleapis.com/upload/storage/v1/b/my-bucket/o?upload_id=ADPycd-1_2+3%2F4=',
            ],
            'case-insensitive scheme and host' => [
                $defaultEndpoint,
                'HTTPS://STORAGE.GOOGLEAPIS.COM/upload/storage/v1/b/my-bucket/o?upload_id=123',
                'https://storage.googleapis.com/upload/storage/v1/b/my-bucket/o?upload_id=123',
            ],
            'explicit default https port' => [
                $defaultEndpoint,
                'https://storage.googleapis.com:443/upload/storage/v1/b/my-bucket/o?upload_id=123',
                'https://storage.googleapis.com/upload/storage/v1/b/my-bucket/o?upload_id=123',
            ],
            'omitted default https port' => [
                'https://storage.googleapis.com:443/upload/storage/v1/b/my-bucket/o?uploadType=resumable',
                'https://storage.googleapis.com/upload/storage/v1/b/my-bucket/o?upload_id=123',
                'https://storage.googleapis.com/upload/storage/v1/b/my-bucket/o?upload_id=123',
            ],
            'explicit default http port' => [
                'http://example.com/upload',
                'http://example.com:80/upload?upload_id=123',
                'http://example.com/upload?upload_id=123',
            ],
            'custom port emulator' => [
                'http://localhost:4443/upload/storage/v1/b/my-bucket/o?uploadType=resumable',
                'http://localhost:4443/upload/storage/v1/b/my-bucket/o?upload_id=123',
                'http://localhost:4443/upload/storage/v1/b/my-bucket/o?upload_id=123',
            ],
            'ipv6 literal with custom port' => [
                'http://[::1]:4443/upload/storage/v1/b/my-bucket/o?uploadType=resumable',
                'http://[::1]:4443/upload/storage/v1/b/my-bucket/o?upload_id=123',
                'http://[::1]:4443/upload/storage/v1/b/my-bucket/o?upload_id=123',
            ],
            'psr7 uri interface' => [
                $defaultEndpoint,
                new Uri('https://storage.googleapis.com/upload/storage/v1/b/my-bucket/o?upload_id=123'),
                'https://storage.googleapis.com/upload/storage/v1/b/my-bucket/o?upload_id=123',
            ],
        ];
    }

    public function testResumeAllowsNonGuzzleUriInterfaceWithExplicitDefaultPort()
    {
        $customUri = $this->createMock(UriInterface::class);
        $customUri->method('getScheme')->willReturn('https');
        $customUri->method('getHost')->willReturn('storage.googleapis.com');
        $customUri->method('getPort')->willReturn(443);
        $customUri->method('getUserInfo')->willReturn('');
        $customUri->method('__toString')
            ->willReturn('https://storage.googleapis.com:443/upload/storage/v1/b/my-bucket/o?upload_id=123');

        $expectedSentUri = 'https://storage.googleapis.com/upload/storage/v1/b/my-bucket/o?upload_id=123';
        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) use ($expectedSentUri) {
                return $request->getMethod() === 'PUT'
                    && (string) $request->getUri() === $expectedSentUri;
            }),
            Argument::type('array')
        )->willReturn(new Response(200, [], $this->successBody))->shouldBeCalledOnce();

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'https://storage.googleapis.com/upload/storage/v1/b/my-bucket/o?uploadType=resumable'
        );

        $this->assertSame(json_decode($this->successBody, true), $uploader->resume($customUri));
        $this->assertSame($expectedSentUri, $uploader->getResumeUri());
    }

    /**
     * @dataProvider invalidResumeUriProvider
     */
    public function testResumeRejectsInvalidOrMismatchedUri($configuredUri, $resumeUri, string $expectedMessage)
    {
        $this->requestWrapper->send(
            Argument::any(),
            Argument::any()
        )->shouldNotBeCalled();

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            $configuredUri,
            [
                'restOptions' => [
                    'headers' => [
                        'x-goog-encryption-algorithm' => 'AES256',
                        'x-goog-encryption-key' => 'secret-csek-key',
                    ],
                ],
            ]
        );

        try {
            $uploader->resume($resumeUri);
            $this->fail('Expected InvalidArgumentException was not thrown.');
        } catch (InvalidArgumentException $e) {
            $this->assertSame($expectedMessage, $e->getMessage());
            $this->assertNull($e->getPrevious());
        }
    }

    public function invalidResumeUriProvider()
    {
        $defaultEndpoint = 'https://storage.googleapis.com/upload/storage/v1/b/my-bucket/o?uploadType=resumable';
        $defaultOriginMsg = 'Resume URI origin does not match the configured upload endpoint origin '
            . '(https://storage.googleapis.com).';

        return [
            'different host' => [
                $defaultEndpoint,
                'https://example.invalid/upload-session?upload_id=secret-token',
                $defaultOriginMsg,
            ],
            'cross-universe domain' => [
                'https://storage.my-universe.example/upload/storage/v1/b/my-bucket/o?uploadType=resumable',
                'https://storage.googleapis.com/upload-session',
                'Resume URI origin does not match the configured upload endpoint origin '
                    . '(https://storage.my-universe.example).',
            ],
            'scheme downgrade' => [
                $defaultEndpoint,
                'http://storage.googleapis.com/upload-session',
                $defaultOriginMsg,
            ],
            'different port' => [
                $defaultEndpoint,
                'https://storage.googleapis.com:8443/upload-session',
                $defaultOriginMsg,
            ],
            'missing custom port' => [
                'http://localhost:4443/upload',
                'http://localhost/upload-session',
                'Resume URI origin does not match the configured upload endpoint origin (http://localhost:4443).',
            ],
            'subdomain suffix spoof' => [
                $defaultEndpoint,
                'https://storage.googleapis.com.evil.com/upload-session',
                $defaultOriginMsg,
            ],
            'trailing dot host' => [
                $defaultEndpoint,
                'https://storage.googleapis.com./upload-session',
                $defaultOriginMsg,
            ],
            'userinfo host confusion' => [
                $defaultEndpoint,
                'https://storage.googleapis.com@example.invalid/upload-session',
                $defaultOriginMsg,
            ],
            'unexpected userinfo' => [
                $defaultEndpoint,
                'https://user:secret@storage.googleapis.com/upload-session',
                $defaultOriginMsg,
            ],
            'backslash userinfo parser differential' => [
                $defaultEndpoint,
                'https://example.invalid\\@storage.googleapis.com/upload-session',
                $defaultOriginMsg,
            ],
            'non-http scheme on resume uri' => [
                $defaultEndpoint,
                'file://storage.googleapis.com/etc/passwd',
                'Resume URI must be a valid HTTP(S) URI.',
            ],
            'non-http scheme on both endpoints' => [
                'file://storage.googleapis.com/upload',
                'file://storage.googleapis.com/upload-session',
                'Configured upload endpoint must be a valid HTTP(S) URI.',
            ],
            'protocol-relative uri' => [
                $defaultEndpoint,
                '//storage.googleapis.com/upload-session',
                'Resume URI must be a valid HTTP(S) URI.',
            ],
            'relative path' => [
                $defaultEndpoint,
                '/upload/storage/v1/b/my-bucket/o?upload_id=123',
                'Resume URI must be a valid HTTP(S) URI.',
            ],
            'empty string' => [
                $defaultEndpoint,
                '',
                'Resume URI must be a valid HTTP(S) URI.',
            ],
            'null resume uri' => [
                $defaultEndpoint,
                null,
                'Resume URI must be a valid HTTP(S) URI.',
            ],
            'control characters' => [
                $defaultEndpoint,
                "https://storage.googleapis.com/upload\r\nX-Injected: 1",
                'Resume URI must be a valid HTTP(S) URI.',
            ],
            'malformed resume uri redacts secrets' => [
                $defaultEndpoint,
                'https://user:secret@:443/upload?upload_id=secret-token&X-Goog-Signature=secret-sig',
                'Resume URI must be a valid HTTP(S) URI.',
            ],
            'malformed configured endpoint redacts secrets' => [
                'https://:443/upload?X-Goog-Signature=secret-sig',
                'https://storage.googleapis.com/upload-session',
                'Configured upload endpoint must be a valid HTTP(S) URI.',
            ],
            'configured endpoint missing scheme and host' => [
                '/relative/upload',
                'https://storage.googleapis.com/upload-session',
                'Configured upload endpoint must be a valid HTTP(S) URI.',
            ],
        ];
    }

    public function testResumeRejectsSpoofedUriInterface()
    {
        $this->requestWrapper->send(
            Argument::any(),
            Argument::any()
        )->shouldNotBeCalled();

        $spoofedUri = $this->createMock(UriInterface::class);
        $spoofedUri->method('getScheme')->willReturn('https');
        $spoofedUri->method('getHost')->willReturn('storage.googleapis.com');
        $spoofedUri->method('getPort')->willReturn(null);
        $spoofedUri->method('getUserInfo')->willReturn('');
        $spoofedUri->method('__toString')->willReturn('https://storage.googleapis.com.evil.com/upload-session');

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'https://storage.googleapis.com/upload/storage/v1/b/my-bucket/o?uploadType=resumable'
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Resume URI origin does not match the configured upload endpoint origin (https://storage.googleapis.com).'
        );

        $uploader->resume($spoofedUri);
    }

    public function testResumeDoesNotMutateResumeUriOnValidationFailure()
    {
        $validResumeUri = 'https://storage.googleapis.com/upload/storage/v1/b/my-bucket/o?upload_id=valid';
        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) {
                return $request->getMethod() === 'POST'
                    && $request->getUri()->getHost() === 'storage.googleapis.com';
            }),
            Argument::type('array')
        )->willReturn(new Response(200, ['Location' => $validResumeUri]))->shouldBeCalledOnce();

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'https://storage.googleapis.com/upload/storage/v1/b/my-bucket/o?uploadType=resumable'
        );

        // Fails before any resume URI is set; does not poison state.
        try {
            $uploader->resume('https://example.invalid/upload-session');
            $this->fail('Expected InvalidArgumentException was not thrown.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('https://storage.googleapis.com', $e->getMessage());
        }

        $this->assertSame($validResumeUri, $uploader->getResumeUri());

        // Fails after a valid resume URI is established; preserves existing URI without another POST.
        try {
            $uploader->resume('https://example.invalid/another-session');
            $this->fail('Expected InvalidArgumentException was not thrown.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('https://storage.googleapis.com', $e->getMessage());
        }

        $this->assertSame($validResumeUri, $uploader->getResumeUri());
    }

    public function testThrowsExceptionWithFailedUpload()
    {
        $resumeUri = 'http://www.example.com/resume';
        $resumeUriResponse = new Response(200, ['Location' => $resumeUri]);

        $this->requestWrapper->send(
            Argument::which('getMethod', 'POST'),
            Argument::type('array')
        )->willReturn($resumeUriResponse)->shouldBeCalledTimes(1);

        $this->requestWrapper->send(
            Argument::which('getMethod', 'PUT'),
            Argument::type('array')
        )->willThrow(GoogleException::class)->shouldBeCalledTimes(1);

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com'
        );

        try {
            $uploader->upload();
            $this->fail('Expected GoogleException was not thrown.');
        } catch (GoogleException $e) {
            $this->assertSame(
                'Upload failed. Please use getResumeUri() to retrieve the URI to resume your upload.',
                $e->getMessage()
            );
            $this->assertSame($resumeUri, $uploader->getResumeUri());
        }
    }

    /**
     * @dataProvider rangeHeaderProvider
     */
    public function testGetRangeStart($rangeHeader, $expectedRangeStart)
    {
        $method = new \ReflectionMethod(ResumableUploader::class, 'getRangeStart');

        $uploader = $this->createMock(ResumableUploader::class);

        $actualRangeStart = $method->invoke($uploader, $rangeHeader);
        $this->assertEquals($expectedRangeStart, $actualRangeStart);
    }

    public function rangeHeaderProvider()
    {
        return
        [
            // range header, expected range start
            ['', 0],
            ['bytes 0-3/4', 4],
            ['bytes 0-99/100', 100],
            ['bytes 100-199/200', 200],
            ['bytes=2000-',1]
        ];
    }

    /**
     * @dataProvider invalidInitiateLocationProvider
     */
    public function testRejectsInvalidInitiateLocation(string $endpoint, array $headers, string $secretFragment)
    {
        $this->requestWrapper->send(
            Argument::which('getMethod', 'POST'),
            Argument::type('array')
        )->shouldBeCalledTimes(1)->willReturn(new Response(200, $headers));

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            $endpoint
        );

        try {
            $uploader->upload();
            $this->fail('Expected ServiceException for invalid Location header.');
        } catch (ServiceException $e) {
            if ($secretFragment !== '') {
                $this->assertStringNotContainsString($secretFragment, $e->getMessage());
            }
        }
    }

    public function invalidInitiateLocationProvider(): array
    {
        return [
            'missing location' => ['https://www.example.com/upload', [], ''],
            'cross-origin host' => [
                'https://www.example.com/upload',
                ['Location' => 'https://evil.example.net/upload?upload_id=secret'],
                'upload_id=secret',
            ],
            'https to http downgrade' => [
                'https://www.example.com/upload',
                ['Location' => 'http://www.example.com/upload?upload_id=secret'],
                'upload_id=secret',
            ],
            'different port' => [
                'https://www.example.com:443/upload',
                ['Location' => 'https://www.example.com:8443/upload?upload_id=secret'],
                'upload_id=secret',
            ],
            'relative path' => [
                'https://www.example.com/upload',
                ['Location' => '/relative/resume?upload_id=secret'],
                'upload_id=secret',
            ],
        ];
    }

    public function testAllowsSameOriginLocationOnAdvancing308()
    {
        $resumeUri = 'http://www.example.com/resume';
        $this->requestWrapper->send(
            Argument::which('getMethod', 'POST'),
            Argument::type('array')
        )->willReturn(new Response(200, ['Location' => $resumeUri]));

        $this->requestWrapper->send(
            Argument::that(fn (RequestInterface $r) => $r->getHeaderLine('Content-Range') === 'bytes 0-1/4'),
            Argument::type('array')
        )->shouldBeCalledTimes(1)->willReturn(new Response(308, [
            'Range' => 'bytes=0-1',
            'Location' => $resumeUri,
        ]));

        $this->requestWrapper->send(
            Argument::that(fn (RequestInterface $r) => $r->getHeaderLine('Content-Range') === 'bytes 2-3/4'),
            Argument::type('array')
        )->shouldBeCalledTimes(1)->willReturn(new Response(200, [], $this->successBody));

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com/upload',
            ['chunkSize' => 2]
        );

        $this->assertEquals(json_decode($this->successBody, true), $uploader->upload());
    }

    /**
     * @dataProvider invalid308ResponseProvider
     */
    public function testFailsFastOnInvalid308InUpload(string $payload, ?int $chunkSize, array $headers)
    {
        $resumeUri = 'http://www.example.com/resume';
        $this->requestWrapper->send(
            Argument::which('getMethod', 'POST'),
            Argument::type('array')
        )->shouldBeCalledTimes(1)->willReturn(new Response(200, ['Location' => $resumeUri]));

        $this->requestWrapper->send(
            Argument::which('getMethod', 'PUT'),
            Argument::type('array')
        )->shouldBeCalledTimes(1)->willReturn(new Response(308, $headers));

        $options = $chunkSize !== null ? ['chunkSize' => $chunkSize] : [];
        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            Utils::streamFor($payload),
            'http://www.example.com/upload',
            $options
        );

        $this->expectException(ServiceException::class);
        $this->expectExceptionCode(308);
        $uploader->upload();
    }

    public function invalid308ResponseProvider(): array
    {
        return [
            'cross-origin location' => [
                'abcd',
                2,
                ['Range' => 'bytes=0-1', 'Location' => 'http://evil.example.net/steal'],
            ],
            'missing range' => ['abcd', 2, []],
            'malformed range' => ['abcd', 2, ['Range' => 'bytes=2000-']],
            'inverted range' => ['abcd', 2, ['Range' => 'bytes=5-3']],
            'overflowing range' => ['abcd', 2, ['Range' => 'bytes=0-99999999999999999999999']],
            'php int max range' => ['abcd', 2, ['Range' => 'bytes=0-' . PHP_INT_MAX]],
            'range equals total size' => ['abcd', 2, ['Range' => 'bytes=0-3']],
            'range exceeds chunk length' => ['abcdef', 2, ['Range' => 'bytes=0-2']],
            'out-of-range offset' => ['abcd', 2, ['Range' => 'bytes=0-9']],
            'finalizing chunk' => ['abcd', null, ['Range' => 'bytes=0-3']],
            'empty payload' => ['', null, []],
        ];
    }

    public function testFailsFastOnZeroProgress308()
    {
        $resumeUri = 'http://www.example.com/resume';
        $this->requestWrapper->send(
            Argument::which('getMethod', 'POST'),
            Argument::type('array')
        )->willReturn(new Response(200, ['Location' => $resumeUri]));

        $this->requestWrapper->send(
            Argument::which('getMethod', 'PUT'),
            Argument::type('array')
        )->shouldBeCalledTimes(2)->willReturn(
            new Response(308, ['Range' => 'bytes=0-1']),
            new Response(308, ['Range' => 'bytes=0-1'])
        );

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            Utils::streamFor('abcdef'),
            'http://www.example.com/upload',
            ['chunkSize' => 2]
        );

        $this->expectException(ServiceException::class);
        $this->expectExceptionCode(308);
        $uploader->upload();
    }

    public function testRejectsCrossOriginLocationOnStatus308()
    {
        $this->requestWrapper->send(
            Argument::that(fn (RequestInterface $r) => $r->getHeaderLine('Content-Range') === 'bytes */4'),
            Argument::type('array')
        )->shouldBeCalledTimes(1)->willReturn(
            new Response(308, ['Location' => 'http://evil.example.net/steal'])
        );

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com/upload'
        );

        $this->expectException(ServiceException::class);
        $this->expectExceptionCode(308);
        $uploader->resume('http://www.example.com/resume');
    }

    public function testHandlesUnknownSizeStreamOnAdvancing308()
    {
        $resumeUri = 'http://www.example.com/resume';
        $this->requestWrapper->send(
            Argument::which('getMethod', 'POST'),
            Argument::type('array')
        )->willReturn(new Response(200, ['Location' => $resumeUri]));

        $this->requestWrapper->send(
            Argument::which('getMethod', 'PUT'),
            Argument::type('array')
        )->shouldBeCalledTimes(2)->willReturn(
            new Response(308, ['Range' => 'bytes=0-1']),
            new Response(200, [], $this->successBody)
        );

        $stream = $this->prophesize(StreamInterface::class);
        $stream->getSize()->willReturn(null);
        $stream->isSeekable()->willReturn(true);
        $stream->seek(Argument::any())->will(function () {
        });
        $stream->eof()->willReturn(false, true);
        $stream->tell()->willReturn(0, 2);

        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            $stream->reveal(),
            'http://www.example.com/upload',
            ['chunkSize' => 2]
        );

        $this->assertEquals(json_decode($this->successBody, true), $uploader->upload());
    }

    public function testDoesNotInvokeProgressCallbackOnInvalid308()
    {
        $resumeUri = 'http://www.example.com/resume';
        $this->requestWrapper->send(
            Argument::which('getMethod', 'POST'),
            Argument::type('array')
        )->willReturn(new Response(200, ['Location' => $resumeUri]));

        $this->requestWrapper->send(
            Argument::which('getMethod', 'PUT'),
            Argument::type('array')
        )->shouldBeCalledTimes(1)->willReturn(new Response(308, []));

        $callbackCalled = false;
        $uploader = new ResumableUploader(
            $this->requestWrapper->reveal(),
            Utils::streamFor('abcd'),
            'http://www.example.com/upload',
            [
                'chunkSize' => 2,
                'uploadProgressCallback' => function () use (&$callbackCalled) {
                    $callbackCalled = true;
                },
            ]
        );

        try {
            $uploader->upload();
            $this->fail('Expected ServiceException for Range-less 308.');
        } catch (ServiceException $e) {
            $this->assertSame(308, $e->getCode());
        }

        $this->assertFalse($callbackCalled);
    }

    public function testLoopbackResumableUploadLocationAnd308Guards()
    {
        $tmpDir = sys_get_temp_dir() . '/core-upload-redirect-test-' . uniqid('', true);
        mkdir($tmpDir, 0700, true);
        $originHits = $tmpDir . '/origin.hits';
        $targetHits = $tmpDir . '/target.hits';

        $target = $this->startLoopbackServer($targetHits);
        $origin = $this->startLoopbackServer($originHits, (string) $target['port']);

        try {
            $wrapper = new RequestWrapper([
                'shouldSignRequest' => false,
                'httpHandler' => HttpHandlerFactory::build(new Client(['allow_redirects' => false])),
                'restDelayFunction' => function () {
                },
            ]);

            $failureCases = [
                'cross-init' => ['POST'],
                'cross-308' => ['POST', 'PUT'],
                'rangeless-308' => ['POST', 'PUT'],
            ];
            foreach ($failureCases as $mode => $expectedHits) {
                @unlink($originHits);
                @unlink($targetHits);
                $uploader = new ResumableUploader(
                    $wrapper,
                    Utils::streamFor('abcd'),
                    sprintf('http://127.0.0.1:%d/upload?mode=%s', $origin['port'], $mode),
                    ['chunkSize' => 2]
                );
                try {
                    $uploader->upload();
                    $this->fail("Expected ServiceException for mode $mode.");
                } catch (ServiceException) {
                    // expected
                }
                $this->assertSame($expectedHits, file($originHits, FILE_IGNORE_NEW_LINES));
                $this->assertFileDoesNotExist($targetHits);
            }

            @unlink($originHits);
            @unlink($targetHits);
            $uploader = new ResumableUploader(
                $wrapper,
                Utils::streamFor('abcd'),
                sprintf('http://127.0.0.1:%d/upload?mode=self-308', $origin['port']),
                ['chunkSize' => 2]
            );
            $this->assertSame(['ok' => true], $uploader->upload());
            $this->assertSame(['POST', 'PUT', 'PUT'], file($originHits, FILE_IGNORE_NEW_LINES));
            $this->assertFileDoesNotExist($targetHits);
        } finally {
            proc_terminate($origin['proc']);
            proc_close($origin['proc']);
            proc_terminate($target['proc']);
            proc_close($target['proc']);
            array_map('unlink', glob($tmpDir . '/*') ?: []);
            @rmdir($tmpDir);
        }
    }

    /**
     * @internal Used by the loopback server subprocess in testLoopbackResumableUploadLocationAnd308Guards.
     */
    public static function serveLoopback(string $hitsFile, string $targetPort = ''): void
    {
        $server = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if ($server === false) {
            fwrite(STDERR, "Could not bind loopback socket: $errstr\n");
            exit(1);
        }

        $name = stream_socket_get_name($server, false);
        $port = (int) substr($name, strrpos($name, ':') + 1);
        fwrite(STDOUT, $port . "\n");
        fflush(STDOUT);

        while ($conn = @stream_socket_accept($server, 30)) {
            stream_set_timeout($conn, 5);
            $raw = '';
            while (!str_contains($raw, "\r\n\r\n") && !feof($conn)) {
                $chunk = fread($conn, 8192);
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $raw .= $chunk;
            }
            if ($raw === '') {
                fclose($conn);
                continue;
            }

            [$headerBlock, $body] = explode("\r\n\r\n", $raw, 2) + [1 => ''];
            $lines = explode("\r\n", $headerBlock);
            [$method, $requestTarget] = explode(' ', $lines[0], 3) + [1 => '/'];
            $headers = [];
            foreach (array_slice($lines, 1) as $line) {
                if (str_contains($line, ':')) {
                    [$k, $v] = explode(':', $line, 2);
                    $headers[strtolower(trim($k))] = trim($v);
                }
            }
            if (strtolower($headers['expect'] ?? '') === '100-continue') {
                fwrite($conn, "HTTP/1.1 100 Continue\r\n\r\n");
            }
            $contentLength = (int) ($headers['content-length'] ?? 0);
            while (strlen($body) < $contentLength && !feof($conn)) {
                $chunk = fread($conn, $contentLength - strlen($body));
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $body .= $chunk;
            }

            $status = 200;
            $responseHeaders = [];
            $responseBody = '';

            if ($targetPort === '') {
                file_put_contents($hitsFile, "1\n", FILE_APPEND);
                $responseBody = '{"stolen":true}';
            } else {
                parse_str((string) parse_url($requestTarget, PHP_URL_QUERY), $query);
                $mode = (string) ($query['mode'] ?? '');
                file_put_contents($hitsFile, $method . "\n", FILE_APPEND);
                $self = 'http://' . ($headers['host'] ?? ('127.0.0.1:' . $port));
                if ($method === 'POST') {
                    $responseHeaders['Location'] = $mode === 'cross-init'
                        ? "http://127.0.0.1:{$targetPort}/steal"
                        : "{$self}/session?mode={$mode}";
                } elseif ($mode === 'cross-308') {
                    $status = 308;
                    $responseHeaders['Range'] = 'bytes=0-1';
                    $responseHeaders['Location'] = "http://127.0.0.1:{$targetPort}/steal";
                } elseif ($mode === 'rangeless-308') {
                    $status = 308;
                    $responseHeaders['Location'] = "{$self}/session?mode={$mode}";
                } elseif ($mode === 'self-308') {
                    $range = $headers['content-range'] ?? '';
                    if (str_starts_with($range, 'bytes 0-1/4')) {
                        $status = 308;
                        $responseHeaders['Range'] = 'bytes=0-1';
                        $responseHeaders['Location'] = "{$self}/session?mode={$mode}";
                    } else {
                        $responseBody = '{"ok":true}';
                    }
                }
            }

            $response = "HTTP/1.1 {$status} OK\r\n";
            foreach ($responseHeaders as $k => $v) {
                $response .= "{$k}: {$v}\r\n";
            }
            $response .= 'Content-Length: ' . strlen($responseBody) . "\r\n";
            $response .= "Connection: close\r\n\r\n";
            $response .= $responseBody;
            fwrite($conn, $response);
            fclose($conn);
        }

        fclose($server);
    }

    private function startLoopbackServer(string $hitsFile, string $targetPort = ''): array
    {
        $autoloadPath = defined('PHPUNIT_COMPOSER_INSTALL')
            ? PHPUNIT_COMPOSER_INSTALL
            : (file_exists(dirname(__DIR__, 3) . '/vendor/autoload.php')
                ? dirname(__DIR__, 3) . '/vendor/autoload.php'
                : dirname(__DIR__, 4) . '/vendor/autoload.php');
        $script = 'require $argv[1]; require_once $argv[2]; '
            . self::class . '::serveLoopback($argv[3], $argv[4]);';

        $proc = proc_open(
            [PHP_BINARY, '-r', $script, '--', $autoloadPath, __FILE__, $hitsFile, $targetPort],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        if (!is_resource($proc)) {
            $this->markTestSkipped('Could not start local PHP loopback server.');
        }

        stream_set_timeout($pipes[1], 3);
        $portLine = fgets($pipes[1]);
        foreach ($pipes as $pipe) {
            fclose($pipe);
        }

        if ($portLine === false || trim($portLine) === '') {
            proc_terminate($proc);
            proc_close($proc);
            $this->markTestSkipped('Could not bind local PHP loopback server.');
        }

        return ['port' => (int) trim($portLine), 'proc' => $proc];
    }
}
