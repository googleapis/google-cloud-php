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

namespace Google\Cloud\Storage\Tests\Unit\Connection;

use Google\Auth\HttpHandler\HttpHandlerFactory;
use Google\Cloud\Core\RequestBuilder;
use Google\Cloud\Core\RequestWrapper;
use Google\Cloud\Core\Retry;
use Google\Cloud\Core\Upload\MultipartUploader;
use Google\Cloud\Core\Upload\ResumableUploader;
use Google\Cloud\Core\Upload\StreamableUploader;
use Google\Cloud\Storage\Connection\Rest;
use Google\Cloud\Storage\Connection\RetryTrait;
use Google\Cloud\Storage\Connection\StorageRequestWrapper;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamInterface;
use UnexpectedValueException;

/**
 * @group storage
 */
class RestTest extends TestCase
{
    use ProphecyTrait;

    private $requestWrapper;
    private $successBody;
    private static $downloadOptions = [
        'bucket' => 'bigbucket',
        'object' => 'myfile.txt',
        'generation' => 100,
        'restOptions' => ['debug' => true],
        'retries' => 0,
        'userProject' => 'myProject'
    ];

    public function setUp(): void
    {
        $this->requestWrapper = $this->prophesize(RequestWrapper::class);
        $this->successBody = '{"canI":"kickIt"}';
    }

    /**
     * @dataProvider provideApiEndpointForUniverseDomain
     */
    public function testApiEndpointForUniverseDomain(
        array $config,
        string $expectedEndpoint,
        ?string $envUniverse = null
    ) {
        if ($envUniverse) {
            putenv('GOOGLE_CLOUD_UNIVERSE_DOMAIN=' . $envUniverse);
        }
        $rest = new Rest($config);

        $r = new \ReflectionClass($rest);
        $p = $r->getProperty('apiEndpoint');

        if ($envUniverse) {
            // We have to do this instead of using "@runInSeparateProcess" because in the case of
            // an error, PHPUnit throws a "Serialization of 'ReflectionClass' is not allowed" error.
            // @TODO: Remove this once we've updated to PHPUnit 10.
            putenv('GOOGLE_CLOUD_UNIVERSE_DOMAIN');
        }

        $this->assertEquals($expectedEndpoint, $p->getValue($rest));
    }

    public function provideApiEndpointForUniverseDomain()
    {
        return [
            [[], 'https://storage.googleapis.com/'], // default
            [['apiEndpoint' => 'https://foobar.com'], 'https://foobar.com/'],
            [['universeDomain' => 'googleapis.com'], 'https://storage.googleapis.com/'],
            [['universeDomain' => 'abc.def.ghi'], 'https://storage.abc.def.ghi/'],
            [[], 'https://storage.abc.def.ghi/', 'abc.def.ghi'],
            [['universeDomain' => 'googleapis.com'], 'https://storage.googleapis.com/', 'abc.def.ghi'],
        ];
    }

    public function testApiEndpointForUniverseDomainThrowsException()
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage(
            'The "universeDomain" config value must be set to use the default API endpoint template.'
        );

        new Rest(['universeDomain' => null]);
    }

    /**
     * @dataProvider methodProvider
     * @todo revisit this approach
     */
    public function testCallBasicMethods($method)
    {
        $options = [];
        $request = new Request('GET', '/somewhere');
        $response = new Response(200, [], $this->successBody);

        $requestBuilder = $this->prophesize(RequestBuilder::class);
        $requestBuilder->build(
            Argument::type('string'),
            Argument::type('string'),
            Argument::type('array')
        )->willReturn($request);

        $this->requestWrapper->send(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->willReturn($response);

        $rest = new Rest();
        $rest->setRequestBuilder($requestBuilder->reveal());
        $rest->setRequestWrapper($this->requestWrapper->reveal());

        if (substr($method, -3) == 'Acl') {
            $options = ['type' => 'bucketAccessControls'];
        }

        $this->assertEquals(json_decode($this->successBody, true), $rest->$method($options));
    }

    public function methodProvider()
    {
        return [
            ['deleteAcl'],
            ['getAcl'],
            ['listAcl'],
            ['insertAcl'],
            ['patchAcl'],
            ['deleteBucket'],
            ['getBucket'],
            ['listBuckets'],
            ['insertBucket'],
            ['patchBucket'],
            ['copyObject'],
            ['deleteObject'],
            ['getObject'],
            ['listObjects'],
            ['patchObject'],
            ['rewriteObject'],
            ['composeObject'],
            ['getBucketIamPolicy'],
            ['setBucketIamPolicy'],
            ['testBucketIamPermissions'],
            ['getNotification'],
            ['deleteNotification'],
            ['insertNotification'],
            ['listNotifications'],
            ['getServiceAccount'],
            ['lockRetentionPolicy'],
            ['createHmacKey'],
            ['deleteHmacKey'],
            ['getHmacKey'],
            ['updateHmacKey'],
            ['listHmacKeys'],
        ];
    }

    public function testProjectId()
    {
        $rest = new Rest(['projectId' => 'foo']);
        $this->assertEquals('foo', $rest->projectId());
    }

    public function testProjectIdNull()
    {
        $rest = new Rest();
        $this->assertNull($rest->projectId());
    }

    public function apiEndpointProvider()
    {
        return [
            [null],
            ['https://foobar.com']
        ];
    }

    /**
     * @dataProvider apiEndpointProvider
     */
    public function testDownloadObject($apiEndpoint)
    {
        $actualRequest = null;
        $response = new Response(200, [], $this->successBody);

        $this->requestWrapper->send(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->will(
            function ($args) use (&$actualRequest, $response) {
                $actualRequest = $args[0];
                return $response;
            }
        );

        $rest = $apiEndpoint ? new Rest(['apiEndpoint' => $apiEndpoint]) : new Rest();
        $rest->setRequestWrapper($this->requestWrapper->reveal());

        $actualBody = $rest->downloadObject(self::$downloadOptions);
        $actualUri = (string) $actualRequest->getUri();

        $expectedUri = sprintf(
            '%s/storage/v1/b/bigbucket/o/myfile.txt?generation=100&alt=media&userProject=myProject',
            $apiEndpoint ?: Rest::DEFAULT_API_ENDPOINT
        );

        $this->assertEquals($this->successBody, $actualBody);
        $this->assertEquals(
            $expectedUri,
            $actualUri
        );
    }

    public function testDownloadObjectWithTranscodedObjectValidationBypassed()
    {
        $body = 'test data';
        $response = new Response(200, [
            'X-Goog-Stored-Content-Encoding' => 'gzip',
            'X-Goog-Hash' => 'crc32c=invalidcrc32c='
        ], $body);

        $this->requestWrapper->send(Argument::any(), Argument::any())->willReturn($response);

        $rest = new Rest();
        $rest->setRequestWrapper($this->requestWrapper->reveal());

        // Should bypass validation entirely and succeed despite invalid hash
        $stream = $rest->downloadObject(self::$downloadOptions);
        $this->assertEquals($body, (string) $stream);
    }

    public function testDownloadObjectWithCapturedHashFailsOnMismatchEvenIfHeaderStripped()
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('CRC32C checksum mismatch');

        $body = 'test data';
        // Final response missing the X-Goog-Hash header (mocking CDN/proxy stripping)
        $response = new Response(200, [], $body);

        // Set up custom callback to trigger on_headers with X-Goog-Hash
        $this->requestWrapper->send(
            Argument::any(),
            Argument::type('array')
        )->will(function ($args) use ($response) {
            $requestOptions = $args[1];
            if (isset($requestOptions['restOptions']['on_headers'])) {
                $initialResponse = new Response(200, ['X-Goog-Hash' => 'crc32c=invalidcrc32c='], '');
                $requestOptions['restOptions']['on_headers']($initialResponse);
            }
            return $response;
        });

        $rest = new Rest();
        $rest->setRequestWrapper($this->requestWrapper->reveal());

        $stream = $rest->downloadObject(self::$downloadOptions);
        (string) $stream; // triggers validation
    }

    public function testDownloadObjectWithCrc32cValidationSuccess()
    {
        $body = 'test data';
        $crc32c = base64_encode(hash('crc32c', $body, true));
        $response = new Response(200, ['X-Goog-Hash' => 'crc32c=' . $crc32c], $body);

        $this->requestWrapper->send(Argument::any(), Argument::any())->willReturn($response);

        $rest = new Rest();
        $rest->setRequestWrapper($this->requestWrapper->reveal());

        $stream = $rest->downloadObject(self::$downloadOptions);
        $this->assertEquals($body, (string) $stream);
    }

    public function testDownloadObjectWithCrc32cValidationFailure()
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('CRC32C checksum mismatch');

        $body = 'test data';
        $response = new Response(200, ['X-Goog-Hash' => 'crc32c=invalidhash='], $body);

        $this->requestWrapper->send(Argument::any(), Argument::any())->willReturn($response);

        $rest = new Rest();
        $rest->setRequestWrapper($this->requestWrapper->reveal());

        $stream = $rest->downloadObject(self::$downloadOptions);
        (string) $stream; // Consume the stream to trigger validation
    }

    public function testDownloadObjectWithMd5ValidationSuccess()
    {
        $body = 'test data';
        $md5 = base64_encode(hash('md5', $body, true));
        $response = new Response(200, ['X-Goog-Hash' => 'md5=' . $md5], $body);

        $this->requestWrapper->send(Argument::any(), Argument::any())->willReturn($response);

        $rest = new Rest();
        $rest->setRequestWrapper($this->requestWrapper->reveal());

        // Explicitly opt-in to md5 validation
        $options = self::$downloadOptions + ['validate' => 'md5'];
        $stream = $rest->downloadObject($options);
        $this->assertEquals($body, (string) $stream);
    }

    public function testDownloadObjectValidationDisabled()
    {
        $body = 'test data';
        $response = new Response(200, ['X-Goog-Hash' => 'crc32c=invalidhash='], $body);

        $this->requestWrapper->send(Argument::any(), Argument::any())->willReturn($response);

        $rest = new Rest();
        $rest->setRequestWrapper($this->requestWrapper->reveal());

        // Explicitly opt-out of validation
        $options = self::$downloadOptions + ['validate' => false];
        $stream = $rest->downloadObject($options);
        $this->assertEquals($body, (string) $stream); // Should succeed despite invalid hash header
    }

    public function testDownloadObjectWithAutomaticCrc32cToMd5FallbackSuccess()
    {
        $body = 'test data';
        $md5 = base64_encode(hash('md5', $body, true));
        // GCS response has only md5 hash, no crc32c
        $response = new Response(200, ['X-Goog-Hash' => 'md5=' . $md5], $body);

        $this->requestWrapper->send(Argument::any(), Argument::any())->willReturn($response);

        $rest = new Rest();
        $rest->setRequestWrapper($this->requestWrapper->reveal());

        // No validate option specified - defaults to 'crc32' (which should fallback to 'md5')
        $stream = $rest->downloadObject(self::$downloadOptions);
        $this->assertEquals($body, (string) $stream);
    }

    public function testDownloadObjectWithAutomaticCrc32cToMd5FallbackFailure()
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('MD5 checksum mismatch');

        $body = 'test data';
        // GCS response has only md5 hash, no crc32c, and it is invalid
        $response = new Response(200, ['X-Goog-Hash' => 'md5=invalidmd5hash=='], $body);

        $this->requestWrapper->send(Argument::any(), Argument::any())->willReturn($response);

        $rest = new Rest();
        $rest->setRequestWrapper($this->requestWrapper->reveal());

        // No validate option specified - defaults to 'crc32' (which should fallback to 'md5')
        $stream = $rest->downloadObject(self::$downloadOptions);
        (string) $stream;
    }

    public function testDownloadObjectAsyncWithCrc32cValidationSuccess()
    {
        $body = 'test data';
        $crc32c = base64_encode(hash('crc32c', $body, true));
        $response = new Response(200, ['X-Goog-Hash' => 'crc32c=' . $crc32c], $body);

        $this->requestWrapper->sendAsync(Argument::any(), Argument::any())->willReturn(Create::promiseFor($response));

        $rest = new Rest();
        $rest->setRequestWrapper($this->requestWrapper->reveal());

        $promise = $rest->downloadObjectAsync(self::$downloadOptions);
        $this->assertInstanceOf(PromiseInterface::class, $promise);
        $stream = $promise->wait();
        $this->assertEquals($body, (string) $stream);
    }

    public function testDownloadObjectAsyncWithCrc32cValidationFailure()
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('CRC32C checksum mismatch');

        $body = 'test data';
        $response = new Response(200, ['X-Goog-Hash' => 'crc32c=invalidhash='], $body);

        $this->requestWrapper->sendAsync(Argument::any(), Argument::any())->willReturn(Create::promiseFor($response));

        $rest = new Rest();
        $rest->setRequestWrapper($this->requestWrapper->reveal());

        $promise = $rest->downloadObjectAsync(self::$downloadOptions);
        $this->assertInstanceOf(PromiseInterface::class, $promise);
        $stream = $promise->wait();
        (string) $stream; // Consume the stream to trigger validation
    }

    /**
     * @dataProvider apiEndpointProvider
     */
    public function testDownloadObjectAsync($apiEndpoint)
    {
        $actualRequest = null;
        $response = new Response(200, [], $this->successBody);

        $this->requestWrapper->sendAsync(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->will(
            function ($args) use (&$actualRequest, $response) {
                $actualRequest = $args[0];
                return Create::promiseFor($response);
            }
        );

        $rest = $apiEndpoint ? new Rest(['apiEndpoint' => $apiEndpoint]) : new Rest();
        $rest->setRequestWrapper($this->requestWrapper->reveal());

        $actualPromise = $rest->downloadObjectAsync(self::$downloadOptions);
        $actualUri = (string) $actualRequest->getUri();

        $expectedUri = sprintf(
            '%s/storage/v1/b/bigbucket/o/myfile.txt?generation=100&alt=media&userProject=myProject',
            $apiEndpoint ?: Rest::DEFAULT_API_ENDPOINT
        );

        $this->assertInstanceOf(PromiseInterface::class, $actualPromise);
        $this->assertInstanceOf(StreamInterface::class, $actualPromise->wait());
        $this->assertEquals(
            $expectedUri,
            $actualUri
        );
    }

    public function downloadObjectWithResumeProvider()
    {
        $part1 = 'first part';
        $part2 = 'second part';
        $full = $part1 . $part2;
        /** @see RetryTrait::$httpRetryCodes for list of status codes that are allowed to retry */
        return [
            [0, '', 200, $full, $full],
            [200, $part1, 200, $part2, $full, ['Range' => 'bytes=10-']],
            [408, 'Server Message', 200, $full, $full],
            [429, 'Server Message', 200, $full, $full],
            [500, 'Server Error', 200, $full, $full],
            [502, 'Server Error', 200, $full, $full],
            [503, 'Server Error', 200, $full, $full],
            [504, 'Server Error', 200, $full, $full],
        ];
    }

    /**
     * @dataProvider downloadObjectWithResumeProvider
     */
    public function testDownloadObjectWithResume(
        int $status1,
        string $body1,
        int $status2,
        string $body2,
        string $expectedResult,
        array $expectedSecondRequestHeaders = []
    ) {
        /** @var Request[] $actualRequests */
        $actualRequests = [];
        $requestHeaders = [];

        $mockClient = $this->prophesize(Client::class);
        $requestIndex = 0;
        $mockClient->send(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->will(
            function ($args) use (
                &$actualRequests,
                &$requestHeaders,
                $status1,
                $body1,
                $status2,
                $body2,
                &$requestIndex
            ) {
                $actualRequests[$requestIndex] = $args[0];
                $requestHeaders[$requestIndex] = $args[1]['headers'] ?? [];
                if ($requestIndex++ === 0) {
                    throw new BadResponseException("Server error", $args[0], new Response($status1, [], $body1));
                }
                return new Response($status2, [], $body2);
            }
        );
        $requestWrapper = new RequestWrapper([
            'httpHandler' => HttpHandlerFactory::build($mockClient->reveal()),
            'accessToken' => 'Fake token',
            'retries' => 3,
        ]);

        $rest = new Rest();
        $rest->setRequestWrapper($requestWrapper);

        $options = self::$downloadOptions;
        $options['retries'] = 3;
        // ensure the tests execute quickly (no reason to wait for the delay)
        $options['restDelayFunction'] = function () {
        };
        $actualBody = (string) $rest->downloadObject($options);
        $actualUri1 = (string) $actualRequests[0]->getUri();
        $actualUri2 = (string) $actualRequests[1]->getUri();

        $expectedUri = sprintf(
            '%s/storage/v1/b/bigbucket/o/myfile.txt?generation=100&alt=media&userProject=myProject',
            Rest::DEFAULT_API_ENDPOINT
        );

        $this->assertEquals(
            $expectedUri,
            $actualUri1
        );
        $this->assertEquals([], $requestHeaders[0]);
        $this->assertEquals(
            $expectedUri,
            $actualUri2
        );
        $this->assertEquals($expectedSecondRequestHeaders, $requestHeaders[1]);
        $this->assertEquals($expectedResult, $actualBody);
    }

    /**
     * @dataProvider insertObjectProvider
     */
    public function testInsertObject(
        array $options,
        $expectedUploaderType,
        $expectedContentType,
        array $expectedMetadata,
        array $metadataKeysWhichShouldNotBeSet = []
    ) {
        $actualRequest = null;
        $response = new Response(200, ['Location' => 'https://storage.googleapis.com/resume'], $this->successBody);

        $this->requestWrapper->send(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->will(
            function ($args) use (&$actualRequest, $response) {
                $request = $args[0];
                if ($request->getMethod() === 'POST') {
                    $actualRequest = $request;
                }

                return $response;
            }
        );

        $rest = new Rest();
        $rest->setRequestWrapper($this->requestWrapper->reveal());
        $uploader = $rest->insertObject($options);
        $uploader->upload();
        list($contentType, $metadata) = $this->getContentTypeAndMetadata($actualRequest);

        $this->assertInstanceOf($expectedUploaderType, $uploader);
        $this->assertEquals($expectedContentType, $contentType);

        foreach ($expectedMetadata as $key => $value) {
            $this->assertEquals($value, $metadata[$key]);
        }

        if ($metadataKeysWhichShouldNotBeSet) {
            $metadataKeys = array_keys($metadata);
            foreach ($metadataKeysWhichShouldNotBeSet as $key) {
                $this->assertArrayNotHasKey($key, $metadataKeys);
            }
        }
    }

    public function insertObjectProvider()
    {
        $tempFile = Utils::streamFor(fopen('php://temp', 'r+'));
        $tempFile->write(str_repeat('0', 5000001));
        $logoFile = Utils::streamFor(fopen(__DIR__ . '/../data/logo.svg', 'r'));

        $crc32c = hash('crc32c', (string) $logoFile, true);
        $crcHash = base64_encode($crc32c);

        return [
            [
                [
                    'data' => $tempFile,
                    'name' => 'file.txt',
                    'predefinedAcl' => 'private',
                    'metadata' => ['contentType' => 'text/plain'],
                    'validate' => 'md5'
                ],
                ResumableUploader::class,
                'text/plain',
                [
                    'md5Hash' => base64_encode(Utils::hash($tempFile, 'md5', true)),
                    'name' => 'file.txt'
                ],
                ['crc32c']
            ],
            [
                [
                    'data' => $logoFile,
                    'validate' => false
                ],
                MultipartUploader::class,
                'image/svg+xml',
                [
                    'name' => 'logo.svg'
                ],
                ['md5Hash', 'crc32c']
            ],
            [
                [
                    'data' => 'abcdefg',
                    'name' => 'file.ext',
                    'resumable' => true,
                    'validate' => false,
                    'metadata' => [
                        'contentType' => 'text/plain',
                        'metadata' => [
                            'here' => 'wego'
                        ]
                    ]
                ],
                ResumableUploader::class,
                'text/plain',
                [
                    'name' => 'file.ext',
                    'metadata' => [
                        'here' => 'wego'
                    ]
                ],
                ['md5Hash', 'crc32c']
            ],
            [
                [
                    'data' => 'abcdefg',
                    'name' => 'file.ext',
                    'streamable' => true,
                    'validate' => false,
                    'metadata' => [
                        'contentType' => 'text/plain',
                        'metadata' => [
                            'here' => 'wego'
                        ]
                    ]
                ],
                StreamableUploader::class,
                'text/plain',
                [
                    'name' => 'file.ext',
                    'metadata' => [
                        'here' => 'wego'
                    ]
                ],
                ['md5Hash', 'crc32c']
            ],
            [
                [
                    'data' => $logoFile,
                    'name' => 'logo.svg',
                    'validate' => 'crc32'
                ],
                MultipartUploader::class,
                'image/svg+xml',
                [
                    'name' => 'logo.svg',
                    'crc32c' => $crcHash
                ],
                ['md5Hash']
            ],
            [
                [
                    'data' => $logoFile,
                    'name' => 'logo.svg',
                    'resumable' => true,
                    'validate' => 'crc32'
                ],
                ResumableUploader::class,
                'image/svg+xml',
                [
                    'name' => 'logo.svg',
                    'crc32c' => $crcHash
                ],
                ['md5Hash']
            ]
        ];
    }

    public function testInsertObjectWithCalculatedXGoogHashHeader()
    {
        $rest = new RestCrc32cStub();
        $testData = 'some test data';
        $testStream = Utils::streamFor($testData);
        $expectedCrc32c = $rest->getCrcFromStreamForTest($testStream);
        $expectedMd5 = base64_encode(Utils::hash($testStream, 'md5', true));
        $expectedHashHeader = 'md5=' . $expectedMd5 . ',crc32c=' . $expectedCrc32c;

        $actualRequest = null;
        $response = new Response(200, ['Location' => 'https://storage.googleapis.com/resume'], $this->successBody);

        $this->requestWrapper->send(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->will(
            function ($args) use (&$actualRequest, $response) {
                $actualRequest = $args[0];
                return $response;
            }
        );

        $rest->extensionLoaded = false;
        $rest->supportsBuiltin = true;

        $rest->setRequestWrapper($this->requestWrapper->reveal());

        $uploadStream = Utils::streamFor($testData);

        $options = [
            'bucket' => 'my-test-bucket',
            'name' => 'test-calculated-hash-file.txt',
            'data' => $uploadStream,
            'validate' => 'md5'
        ];

        $uploader = $rest->insertObject($options);
        $this->assertInstanceOf(MultipartUploader::class, $uploader);
        $uploader->upload();

        $this->assertNotNull($actualRequest);
        $this->assertTrue($actualRequest->hasHeader('X-Goog-Hash'));
        $this->assertEquals([$expectedHashHeader], $actualRequest->getHeader('X-Goog-Hash'));

        list($contentType, $metadata) = $this->getContentTypeAndMetadata($actualRequest);
        $this->assertEquals($expectedMd5, $metadata['md5Hash']);
        $this->assertArrayNotHasKey('crc32c', $metadata);
    }

    public function testInsertObjectWithUserProvidedHashes()
    {
        $rest = new Rest();
        $testData = 'some test data';
        $testStream = Utils::streamFor($testData);
        $userCrc32c = 'user-crc';
        $userMd5 = 'user-md5';
        $expectedHashHeader = 'md5=' . $userMd5 . ',crc32c=' . $userCrc32c;

        $actualRequest = null;
        $response = new Response(200, ['Location' => 'https://storage.googleapis.com/resume'], $this->successBody);

        $this->requestWrapper->send(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->will(
            function ($args) use (&$actualRequest, $response) {
                $actualRequest = $args[0];
                return $response;
            }
        );

        $rest->setRequestWrapper($this->requestWrapper->reveal());

        $options = [
            'bucket' => 'my-test-bucket',
            'name' => 'test-user-hash-file.txt',
            'data' => $testStream,
            'crc32c' => $userCrc32c,
            'md5' => $userMd5,
            'validate' => true
        ];

        $uploader = $rest->insertObject($options);
        $this->assertInstanceOf(MultipartUploader::class, $uploader);
        $uploader->upload();

        $this->assertNotNull($actualRequest);
        $this->assertTrue($actualRequest->hasHeader('X-Goog-Hash'));
        $this->assertEquals([$expectedHashHeader], $actualRequest->getHeader('X-Goog-Hash'));

        list($contentType, $metadata) = $this->getContentTypeAndMetadata($actualRequest);
        $this->assertEquals($userMd5, $metadata['md5Hash']);
        $this->assertEquals($userCrc32c, $metadata['crc32c']);
    }

    public function testInsertObjectWithUserProvidedCrc32cOnly()
    {
        $rest = new Rest();
        $testData = 'some test data';
        $testStream = Utils::streamFor($testData);
        $userCrc32c = 'user-crc';
        $expectedHashHeader = 'crc32c=' . $userCrc32c;

        $actualRequest = null;
        $response = new Response(200, ['Location' => 'https://storage.googleapis.com/resume'], $this->successBody);

        $this->requestWrapper->send(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->will(
            function ($args) use (&$actualRequest, $response) {
                $actualRequest = $args[0];
                return $response;
            }
        );

        $rest->setRequestWrapper($this->requestWrapper->reveal());

        $options = [
            'bucket' => 'my-test-bucket',
            'name' => 'test-user-hash-file.txt',
            'data' => $testStream,
            'crc32c' => $userCrc32c,
            'validate' => true
        ];

        $uploader = $rest->insertObject($options);
        $this->assertInstanceOf(MultipartUploader::class, $uploader);
        $uploader->upload();

        $this->assertNotNull($actualRequest);
        $this->assertTrue($actualRequest->hasHeader('X-Goog-Hash'));
        $this->assertEquals([$expectedHashHeader], $actualRequest->getHeader('X-Goog-Hash'));

        list($contentType, $metadata) = $this->getContentTypeAndMetadata($actualRequest);
        $this->assertEquals($userCrc32c, $metadata['crc32c']);
        $this->assertArrayNotHasKey('md5Hash', $metadata);
    }

    public function testInsertObjectWithUserProvidedMd5Only()
    {
        $rest = new Rest();
        $testData = 'some test data';
        $testStream = Utils::streamFor($testData);
        $userMd5 = 'user-md5';
        $expectedHashHeader = 'md5=' . $userMd5;

        $actualRequest = null;
        $response = new Response(200, ['Location' => 'https://storage.googleapis.com/resume'], $this->successBody);

        $this->requestWrapper->send(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->will(
            function ($args) use (&$actualRequest, $response) {
                $actualRequest = $args[0];
                return $response;
            }
        );

        $rest->setRequestWrapper($this->requestWrapper->reveal());

        $options = [
            'bucket' => 'my-test-bucket',
            'name' => 'test-user-hash-file.txt',
            'data' => $testStream,
            'md5' => $userMd5,
            'validate' => true
        ];

        $uploader = $rest->insertObject($options);
        $this->assertInstanceOf(MultipartUploader::class, $uploader);
        $uploader->upload();

        $this->assertNotNull($actualRequest);
        $this->assertTrue($actualRequest->hasHeader('X-Goog-Hash'));
        $this->assertEquals([$expectedHashHeader], $actualRequest->getHeader('X-Goog-Hash'));

        list($contentType, $metadata) = $this->getContentTypeAndMetadata($actualRequest);
        $this->assertEquals($userMd5, $metadata['md5Hash']);
        $this->assertArrayNotHasKey('crc32c', $metadata);
    }

    /**
     * @dataProvider validationMethod
     */
    public function testChooseValidationMethod($args, $extensionLoaded, $supportsBuiltin, $expected)
    {
        $rest = new RestCrc32cStub();
        $rest->extensionLoaded = $extensionLoaded;
        $rest->supportsBuiltin = $supportsBuiltin;

        $this->assertEquals($expected, $rest->chooseValidationMethodProxy($args));
    }

    public function validationMethod()
    {
        return [
            [
                ['validate' => true],
                false,
                false,
                'md5'
            ], [
                ['validate' => true],
                true,
                false,
                'crc32'
            ], [
                ['validate' => true],
                false,
                true,
                'crc32'
            ], [
                ['validate' => 'md5'],
                true,
                true,
                'md5'
            ], [
                ['validate' => 'crc32'],
                false,
                false,
                'crc32'
            ], [
                ['validate' => 'crc32c'],
                false,
                false,
                'crc32'
            ], [
                ['validate' => false],
                true,
                true,
                false
            ], [
                ['validate' => 'md5', 'metadata' => ['md5Hash' => 'foo']],
                true,
                true,
                false
            ], [
                ['validate' => 'md5', 'metadata' => ['crc32c' => 'foo']],
                true,
                true,
                false
            ], [
                ['validate' => true, 'headers' => ['X-Goog-Hash' => 'crc32c=abc']],
                true,
                true,
                false
            ],[
                ['validate' => null],
                true,
                true,
                'crc32'
            ], [
                ['validate' => ''],
                true,
                true,
                'crc32'
            ]
        ];
    }

    /**
     * This tests whether the $arguments passed to the callbacks for header
     * updation is properly done when those callbacks are invoked in the
     * ExponentialBackoff::execute() method.
     *
     * @dataProvider provideRetryHeaders
     */
    public function testRetryHeaders(int $maxAttempts)
    {
        $attempt = 0;
        $response = new Response(200, [], $this->successBody);
        $actualRequest = null;

        $httpHandler = function ($request, $options) use (&$attempt, &$actualRequest, $response, $maxAttempts) {
            if (++$attempt < $maxAttempts) {
                throw new \Exception('Retrying');
            }
            $actualRequest = $request;
            return $response;
        };

        $rest = new Rest([
            'httpHandler' => $httpHandler,
            // Mock the authHttpHandler so it doesn't make a real request
            'authHttpHandler' => function () {
                return new Response(200, [], '{"access_token": "abc"}');
            },
            // Mock the delay function so the tests execute faster
            'restDelayFunction' => function () {
            },
        ]);

        // Call any method to test the retry
        $rest->listBuckets();

        $this->assertNotNull($actualRequest);
        $this->assertNotNull($agentHeader = $actualRequest->getHeaderLine(Retry::RETRY_HEADER_KEY));

        $agentHeaderParts = explode(' ', $agentHeader);
        $this->assertStringStartsWith('gccl-invocation-id/', $agentHeaderParts[2]);
        $this->assertEquals('gccl-attempt-count/' . $maxAttempts, $agentHeaderParts[3]);
    }

    public function provideRetryHeaders()
    {
        return [
            [1],
            [2],
            [3],
        ];
    }

    public function testIdempotencyTokenHeaderAdded()
    {
        $mockClient = $this->prophesize(Client::class);
        $mockClient->send(
            Argument::that(function ($request) {
                if (!$request->hasHeader('x-goog-gcs-idempotency-token')) {
                    return false;
                }
                $token = $request->getHeaderLine('x-goog-gcs-idempotency-token');
                return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $token) === 1;
            }),
            Argument::type('array')
        )->willReturn(new Response(200, [], '{}'))->shouldBeCalled();

        $rest = new Rest();
        $rest->setRequestWrapper(new StorageRequestWrapper([
            'httpHandler' => HttpHandlerFactory::build($mockClient->reveal()),
            'accessToken' => 'Fake token',
        ]));

        $rest->insertBucket();
    }

    public function testIdempotencyTokenNotOverwrittenIfProvided()
    {
        $customToken = 'my-custom-uuid-1234';

        $mockClient = $this->prophesize(Client::class);
        $mockClient->send(
            Argument::type(RequestInterface::class),
            Argument::that(function ($options) use ($customToken) {
                if (!isset($options['headers']['x-goog-gcs-idempotency-token'])) {
                    return false;
                }
                return $options['headers']['x-goog-gcs-idempotency-token'] === $customToken;
            })
        )->willReturn(new Response(200, [], '{}'))->shouldBeCalled();

        $rest = new Rest();
        $rest->setRequestWrapper(new StorageRequestWrapper([
            'httpHandler' => HttpHandlerFactory::build($mockClient->reveal()),
            'accessToken' => 'Fake token',
        ]));

        $rest->insertBucket([
            'restOptions' => [
                'headers' => [
                    'x-goog-gcs-idempotency-token' => $customToken
                ]
            ]
        ]);
    }

    public function testIdempotencyTokenNotOverwrittenIfProvidedWithMixedCase()
    {
        $customToken = 'my-custom-uuid-1234';

        $mockClient = $this->prophesize(Client::class);
        $mockClient->send(
            Argument::type(RequestInterface::class),
            Argument::that(function ($options) use ($customToken) {
                if (isset($options['headers']['x-goog-gcs-idempotency-token'])) {
                    return false;
                }
                if (!isset($options['headers']['X-Goog-Gcs-Idempotency-Token'])) {
                    return false;
                }
                return $options['headers']['X-Goog-Gcs-Idempotency-Token'] === $customToken;
            })
        )->willReturn(new Response(200, [], '{}'))->shouldBeCalled();

        $rest = new Rest();
        $rest->setRequestWrapper(new StorageRequestWrapper([
            'httpHandler' => HttpHandlerFactory::build($mockClient->reveal()),
            'accessToken' => 'Fake token',
        ]));

        $rest->insertBucket([
            'restOptions' => [
                'headers' => [
                    'X-Goog-Gcs-Idempotency-Token' => $customToken
                ]
            ]
        ]);
    }

    public function testIdempotencyTokenGeneratedIfGcclInvocationIdMalformed()
    {
        $mockClient = $this->prophesize(Client::class);
        $mockClient->send(
            Argument::that(function ($request) {
                if (!$request->hasHeader('x-goog-gcs-idempotency-token')) {
                    return false;
                }
                $token = $request->getHeaderLine('x-goog-gcs-idempotency-token');
                return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $token) === 1;
            }),
            Argument::type('array')
        )->willReturn(new Response(200, [], '{}'))->shouldBeCalled();

        $rest = new Rest();
        $rest->setRequestWrapper(new StorageRequestWrapper([
            'httpHandler' => HttpHandlerFactory::build($mockClient->reveal()),
            'accessToken' => 'Fake token',
        ]));

        $rest->insertBucket([
            'retryHeaders' => [
                'gccl-invocation-id/'
            ]
        ]);
    }


    /**
     * Test auto-generated idempotency token is preserved across retries.
     */
    public function testAutoGeneratedIdempotencyTokenReusedOnRetry()
    {
        $container = [];
        $history = Middleware::history($container);

        $mockHandler = new MockHandler([
            new Response(500, [], 'Internal Server Error'),
            new Response(200, [], '{}')
        ]);

        $handlerStack = HandlerStack::create($mockHandler);
        $handlerStack->push($history);

        $client = new Client(['handler' => $handlerStack]);

        $rest = new Rest([
            'restDelayFunction' => function () {
            },
        ]);
        $rest->setRequestWrapper(new StorageRequestWrapper([
            'httpHandler' => HttpHandlerFactory::build($client),
            'accessToken' => 'Fake token',
            'restDelayFunction' => function () {
            },
        ]));

        $rest->insertBucket();

        $this->assertCount(2, $container);

        $firstRequest = $container[0]['request'];
        $secondRequest = $container[1]['request'];

        $this->assertNotEmpty($firstRequest->getHeaderLine('x-goog-gcs-idempotency-token'));
        $this->assertEquals(
            $firstRequest->getHeaderLine('x-goog-gcs-idempotency-token'),
            $secondRequest->getHeaderLine('x-goog-gcs-idempotency-token')
        );
    }
    /**
     * Test idempotency token and custom headers are preserved across retries.
     */
    public function testIdempotencyTokenReusedOnRetry()
    {
        $container = [];
        $history = Middleware::history($container);

        $mockHandler = new MockHandler([
            new Response(500, [], 'Internal Server Error'),
            new Response(200, [], '{}')
        ]);

        $handlerStack = HandlerStack::create($mockHandler);
        $handlerStack->push($history);

        $client = new Client(['handler' => $handlerStack]);

        $customToken = 'my-custom-idempotency-token-12345';
        $contentType = 'application/json';
        $customHeader = 'my-custom-header-value';

        $rest = new Rest([
            'restDelayFunction' => function () {
            },
        ]);
        $rest->setRequestWrapper(new StorageRequestWrapper([
            'httpHandler' => HttpHandlerFactory::build($client),
            'accessToken' => 'Fake token',
            'restDelayFunction' => function () {
            },
        ]));

        $rest->insertBucket([
            'restOptions' => [
                'headers' => [
                    'x-goog-gcs-idempotency-token' => $customToken,
                    'Content-Type' => $contentType,
                    'X-Custom-Header' => $customHeader,
                ]
            ]
        ]);

        $this->assertCount(2, $container);

        $firstRequest = $container[0]['request'];
        $secondRequest = $container[1]['request'];

        $this->assertEquals(
            $customToken,
            $firstRequest->getHeaderLine('x-goog-gcs-idempotency-token')
        );
        $this->assertEquals(
            $firstRequest->getHeaderLine('x-goog-gcs-idempotency-token'),
            $secondRequest->getHeaderLine('x-goog-gcs-idempotency-token')
        );

        $this->assertEquals(
            $contentType,
            $firstRequest->getHeaderLine('Content-Type')
        );
        $this->assertEquals(
            $firstRequest->getHeaderLine('Content-Type'),
            $secondRequest->getHeaderLine('Content-Type')
        );

        $this->assertEquals(
            $customHeader,
            $firstRequest->getHeaderLine('X-Custom-Header')
        );
        $this->assertEquals(
            $firstRequest->getHeaderLine('X-Custom-Header'),
            $secondRequest->getHeaderLine('X-Custom-Header')
        );
    }

    public function testIdempotencyTokenSkippedWhenShouldSignRequestIsFalse()
    {
        $sentRequests = [];
        $wrapper = new StorageRequestWrapper([
            'accessToken' => 'Fake token',
            'httpHandler' => function (RequestInterface $request) use (&$sentRequests) {
                $sentRequests[] = $request;
                return new Response(200, [], '{}');
            },
            'asyncHttpHandler' => function (RequestInterface $request) use (&$sentRequests) {
                $sentRequests[] = $request;
                return Create::promiseFor(new Response(200, [], '{}'));
            },
        ]);

        $wrapper->send(
            new Request('POST', 'https://storage.googleapis.com/my-bucket/my-object'),
            ['shouldSignRequest' => false]
        );
        $wrapper->sendAsync(
            new Request('PUT', 'https://storage.googleapis.com/my-bucket/my-object'),
            ['shouldSignRequest' => false]
        )->wait();

        $this->assertCount(2, $sentRequests);
        foreach ($sentRequests as $request) {
            $this->assertFalse($request->hasHeader('x-goog-gcs-idempotency-token'));
            $this->assertFalse($request->hasHeader('Authorization'));
            $this->assertFalse($request->hasHeader('x-goog-api-client'));
        }

        // Contrast: wrapper-level shouldSignRequest => false (without per-request override)
        // still attaches x-goog-gcs-idempotency-token for regular Storage API calls.
        $defaultRequest = null;
        $disabledWrapper = new StorageRequestWrapper([
            'shouldSignRequest' => false,
            'httpHandler' => function (RequestInterface $request) use (&$defaultRequest) {
                $defaultRequest = $request;
                return new Response(200, [], '{}');
            },
        ]);
        $disabledWrapper->send(new Request('POST', 'https://storage.googleapis.com/storage/v1/b'));

        $this->assertNotNull($defaultRequest);
        $this->assertTrue($defaultRequest->hasHeader('x-goog-gcs-idempotency-token'));
    }

    private function getContentTypeAndMetadata(RequestInterface $request)
    {
        // Resumable upload request
        if ($request->getHeaderLine('X-Upload-Content-Type')) {
            return [
                $request->getHeaderLine('X-Upload-Content-Type'),
                json_decode($request->getBody(), true)
            ];
        }

        // Multipart upload request
        // (guzzle/psr7 2 generates per-part Content-Length headers, psr7 3
        // does not; strip them so the line offsets match on both)
        $lines = array_values(array_filter(
            explode(PHP_EOL, (string) $request->getBody()),
            function ($line) {
                return strpos($line, 'Content-Length:') !== 0;
            }
        ));
        return [
            trim(explode(':', $lines[6])[1]),
            json_decode($lines[4], true)
        ];
    }
}

//@codingStandardsIgnoreStart
class RestCrc32cStub extends Rest
{
    public $extensionLoaded = false;
    public $supportsBuiltin = false;

    protected function crc32cExtensionLoaded()
    {
        return $this->extensionLoaded;
    }

    protected function supportsBuiltinCrc32c()
    {
        return $this->supportsBuiltin;
    }

    public function chooseValidationMethodProxy(array $args)
    {
        $chooseValidationMethod = function () {
            return call_user_func_array([$this, 'chooseValidationMethod'], func_get_args());
        };

        $call = $chooseValidationMethod->bindTo($this, Rest::class);
        return $call($args);
    }

    /**
     * Helper proxy to expose crcFromStream for testing.
     * @param StreamInterface $data
     * @return string
     */
    public function getCrcFromStreamForTest(StreamInterface $data)
    {
        $data->rewind();

        $crcFromStream = function (StreamInterface $data) {
            return call_user_func_array([$this, 'crcFromStream'], func_get_args());
        };

        $call = $crcFromStream->bindTo($this, Rest::class);
        return $call($data);
    }
}
