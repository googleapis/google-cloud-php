<?php
/**
 * Copyright 2015 Google Inc.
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

namespace Google\Cloud\Storage\Tests\Unit;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\SignBlobInterface;
use Google\Cloud\Core\Exception\NotFoundException;
use Google\Cloud\Core\RequestWrapper;
use Google\Cloud\Core\Retry;
use Google\Cloud\Core\Testing\KeyPairGenerateTrait;
use Google\Cloud\Core\Testing\TestHelpers;
use Google\Cloud\Core\Upload\SignedUrlUploader;
use Google\Cloud\Storage\Acl;
use Google\Cloud\Storage\Bucket;
use Google\Cloud\Storage\Connection\ConnectionInterface;
use Google\Cloud\Storage\Connection\Rest;
use Google\Cloud\Storage\Connection\StorageRequestWrapper;
use Google\Cloud\Storage\SigningHelper;
use Google\Cloud\Storage\StorageObject;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Utils;
use GuzzleHttp\Exception\RequestException;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamInterface;

/**
 * @group storage
 * @group storage-object
 */
class StorageObjectTest extends TestCase
{
    use KeyPairGenerateTrait;
    use ProphecyTrait;

    const TIMESTAMP = '2025-01-01';
    const BUCKET = 'bucket';
    const OBJECT = 'object.txt';

    /** @var Rest|ObjectProphecy */
    public $connection;

    private $key;
    private $kf;

    public function setUp(): void
    {
        $this->connection = $this->prophesize(Rest::class);
        $this->key = $this->getKeyPair();
        $this->kf = $kf = [
            'private_key' => $this->key[0],
            'client_email' => 'test@example.com'
        ];
    }

    public function testGetAcl()
    {
        $object = new StorageObject($this->connection->reveal(), self::OBJECT, self::BUCKET);

        $this->assertInstanceOf(Acl::class, $object->acl());
    }

    public function testDoesExistTrue()
    {
        $this->connection->headObject(Argument::any())->willReturn([]);
        $object = new StorageObject($this->connection->reveal(), self::OBJECT, self::BUCKET);

        $this->assertTrue($object->exists());
    }

    public function testDoesExistFalse()
    {
        $this->connection->headObject(Argument::any())->willThrow(new NotFoundException(null));
        $object = new StorageObject($this->connection->reveal(), self::OBJECT, self::BUCKET);

        $this->assertFalse($object->exists());
    }

    public function testDelete()
    {
        $object = new StorageObject($this->connection->reveal(), self::OBJECT, self::BUCKET);

        $this->assertNull($object->delete());
    }

    public function testUpdatesData()
    {
        $object = self::OBJECT;
        $data = ['contentType' => 'image/jpg'];
        $this->connection->patchObject(Argument::any())->willReturn(['name' => $object] + $data);
        $object = new StorageObject(
            $this->connection->reveal(),
            $object,
            'bucket',
            null,
            ['contentType' => 'image/png']
        );

        $object->update($data);

        $this->assertEquals($data['contentType'], $object->info()['contentType']);
    }

    public function testUpdatesDataAndUnsetsAclWithPredefinedAclApplied()
    {
        $object = self::OBJECT;
        $bucket = 'bucket';
        $predefinedAcl = ['predefinedAcl' => 'private'];
        $this->connection->patchObject($predefinedAcl + [
            'bucket' => $bucket,
            'object' => $object,
            'acl' => null
        ])->willReturn([])->shouldBeCalled();
        $object = new StorageObject(
            $this->connection->reveal(),
            $object,
            $bucket,
            null,
            ['acl' => 'test']
        );

        $object->update([], $predefinedAcl);
    }

    public function testCopyObjectWithDefaultName()
    {
        $sourceBucket = 'bucket';
        $destinationBucket = 'bucket2';
        $objectName = self::OBJECT;
        $acl = 'private';
        $key = base64_encode('abcd');
        $hash = base64_encode('1234');
        $this->connection->copyObject([
                'sourceBucket' => $sourceBucket,
                'sourceObject' => $objectName,
                'destinationBucket' => $destinationBucket,
                'destinationObject' => $objectName,
                'destinationPredefinedAcl' => $acl,
                'restOptions' => [
                    'headers' => [
                        'x-goog-encryption-algorithm' => 'AES256',
                        'x-goog-encryption-key' => $key,
                        'x-goog-encryption-key-sha256' => $hash,
                    ]
                ]
            ])
            ->willReturn([
                'bucket' => $destinationBucket,
                'name' => $objectName,
                'generation' => 1
            ])
            ->shouldBeCalledTimes(1);
        $object = new StorageObject($this->connection->reveal(), $objectName, $sourceBucket);
        $copiedObject = $object->copy($destinationBucket, [
            'predefinedAcl' => $acl,
            'encryptionKey' => $key,
            'encryptionKeySHA256' => $hash
        ]);

        $this->assertEquals($destinationBucket, $copiedObject->info()['bucket']);
        $this->assertEquals($objectName, $copiedObject->info()['name']);
    }

    public function testCopyObjectWithNewName()
    {
        $sourceBucket = 'bucket';
        $sourceObject = self::OBJECT;
        $bucketConnection = $this->prophesize(Rest::class)->reveal();
        $destinationBucketName = 'bucket2';
        $destinationBucket = new Bucket($bucketConnection, $destinationBucketName, []);
        $destinationObject = 'object2.txt';
        $acl = 'private';
        $this->connection->copyObject([
                'sourceBucket' => $sourceBucket,
                'sourceObject' => $sourceObject,
                'destinationBucket' => $destinationBucketName,
                'destinationObject' => $destinationObject,
                'destinationPredefinedAcl' => $acl
            ])
            ->willReturn([
                'bucket' => $destinationBucketName,
                'name' => $destinationObject,
                'generation' => 1
            ])
            ->shouldBeCalledTimes(1);
        $object = new StorageObject($this->connection->reveal(), $sourceObject, $sourceBucket);
        $copiedObject = $object->copy($destinationBucket, [
            'predefinedAcl' => $acl,
            'name' => $destinationObject
        ]);

        $this->assertEquals($destinationBucketName, $copiedObject->info()['bucket']);
        $this->assertEquals($destinationObject, $copiedObject->info()['name']);
    }

    public function testCopyObjectThrowsExceptionWithInvalidType()
    {
        $this->expectException(InvalidArgumentException::class);

        $object = new StorageObject($this->connection->reveal(), 'object.txt.', self::BUCKET);
        $copiedObject = $object->copy($object);
    }

    public function testMoveObject()
    {
        $destinationObject = 'new-object';
        $apiResponse = [
            'name' => $destinationObject,
            'bucket' => self::BUCKET,
            'generation' => 1,
        ];

        $this->connection->moveObject(Argument::any())->willReturn($apiResponse);
        $object = new StorageObject($this->connection->reveal(), self::OBJECT, self::BUCKET);
        $movedObject = $object->move($destinationObject);

        $this->assertInstanceOf(StorageObject::class, $movedObject);
        $this->assertEquals($destinationObject, $movedObject->name());
        $this->assertEquals(self::BUCKET, $movedObject->info()['bucket']);
        $this->assertEquals(1, $movedObject->info()['generation']);
    }

    public function testMoveObjectThrowsExceptionWithInvalidType()
    {
        $object = new StorageObject($this->connection->reveal(), self::OBJECT, self::BUCKET);
        $this->expectException(\InvalidArgumentException::class);
        $object->move(123);
    }

    public function testMoveObjectFailureWithPreCondition()
    {
        $destinationObject = 'new-object';
        $options = ['ifGenerationMatch' => 123];

        $this->connection->moveObject(Argument::any())->willThrow(\Exception::class);
        $object = new StorageObject($this->connection->reveal(), self::OBJECT, self::BUCKET);
        $this->expectException(\Exception::class);
        $object->move($destinationObject, $options);
    }

    public function testMoveObjectSuccessWithPreCondition()
    {
        $destinationObject = 'new-object';
        $options = ['ifGenerationMatch' => 123];
        $apiResponse = [
            'name' => $destinationObject,
            'bucket' => self::BUCKET,
            'generation' => 1,
        ];

        $this->connection->moveObject(Argument::any())->willReturn($apiResponse);
        $object = new StorageObject($this->connection->reveal(), self::OBJECT, self::BUCKET);
        $movedObject = $object->move($destinationObject, $options);

        $this->assertInstanceOf(StorageObject::class, $movedObject);
        $this->assertEquals($destinationObject, $movedObject->name());
        $this->assertEquals(self::BUCKET, $movedObject->info()['bucket']);
        $this->assertEquals(1, $movedObject->info()['generation']);
    }

    public function testMoveObjectThrowsExceptionWithInvalidBucket()
    {
        $destinationObject = 'new-object';

        $this->connection->moveObject(Argument::any())->willThrow(\Exception::class);
        $object = new StorageObject($this->connection->reveal(), self::OBJECT, self::BUCKET);
        $this->expectException(\Exception::class);
        $object->move($destinationObject, ['bucket' => 'invalid-bucket']);
    }

    public function testRewriteObjectWithDefaultName()
    {
        $sourceBucket = 'bucket';
        $destinationBucket = 'bucket2';
        $objectName = self::OBJECT;
        $acl = 'private';
        $key = base64_encode('abcd');
        $hash = base64_encode('1234');
        $destinationKey = base64_encode('efgh');
        $destinationHash = base64_encode('5678');
        $this->connection->rewriteObject([
                'sourceBucket' => $sourceBucket,
                'sourceObject' => $objectName,
                'destinationBucket' => $destinationBucket,
                'destinationObject' => $objectName,
                'destinationPredefinedAcl' => $acl,
                'restOptions' => [
                    'headers' => [
                        'x-goog-copy-source-encryption-algorithm' => 'AES256',
                        'x-goog-copy-source-encryption-key' => $key,
                        'x-goog-copy-source-encryption-key-sha256' => $hash,
                        'x-goog-encryption-algorithm' => 'AES256',
                        'x-goog-encryption-key' => $destinationKey,
                        'x-goog-encryption-key-sha256' => $destinationHash,
                    ]
                ]
            ])
            ->willReturn([
                'resource' => [
                    'bucket' => $destinationBucket,
                    'name' => $objectName,
                    'generation' => 1
                ]
            ])
            ->shouldBeCalledTimes(1);
        $object = new StorageObject($this->connection->reveal(), $objectName, $sourceBucket);
        $copiedObject = $object->rewrite($destinationBucket, [
            'predefinedAcl' => $acl,
            'encryptionKey' => $key,
            'encryptionKeySHA256' => $hash,
            'destinationEncryptionKey' => $destinationKey,
            'destinationEncryptionKeySHA256' => $destinationHash
        ]);

        $this->assertEquals($destinationBucket, $copiedObject->info()['bucket']);
        $this->assertEquals($objectName, $copiedObject->info()['name']);
    }

    public function testRewriteObjectWithNewName()
    {
        $sourceBucket = 'bucket';
        $sourceObject = self::OBJECT;
        $bucketConnection = $this->prophesize(Rest::class)->reveal();
        $destinationBucketName = 'bucket2';
        $destinationBucket = new Bucket($bucketConnection, $destinationBucketName, []);
        $destinationObject = 'object2.txt';
        $acl = 'private';
        $rewriteToken = 'abc';
        $this->connection->rewriteObject([
                'sourceBucket' => $sourceBucket,
                'sourceObject' => $sourceObject,
                'destinationBucket' => $destinationBucketName,
                'destinationObject' => $destinationObject,
                'destinationPredefinedAcl' => $acl
            ])
            ->willReturn([
                'rewriteToken' => $rewriteToken
            ])
            ->shouldBeCalledTimes(1);
        $this->connection->rewriteObject([
                'sourceBucket' => $sourceBucket,
                'sourceObject' => $sourceObject,
                'destinationBucket' => $destinationBucketName,
                'destinationObject' => $destinationObject,
                'destinationPredefinedAcl' => $acl,
                'rewriteToken' => $rewriteToken
            ])
            ->willReturn(
                [
                    'resource' => [
                        'bucket' => $destinationBucketName,
                        'name' => $destinationObject,
                        'generation' => 1
                    ]
                ]
            )
            ->shouldBeCalledTimes(1);
        $object = new StorageObject($this->connection->reveal(), $sourceObject, $sourceBucket);
        $rewrittenObject = $object->rewrite($destinationBucket, [
            'predefinedAcl' => $acl,
            'name' => $destinationObject
        ]);

        $this->assertEquals($destinationBucketName, $rewrittenObject->info()['bucket']);
        $this->assertEquals($destinationObject, $rewrittenObject->info()['name']);
    }

    public function testRewriteObjectThrowsExceptionWithInvalidType()
    {
        $this->expectException(InvalidArgumentException::class);

        $object = new StorageObject($this->connection->reveal(), 'object.txt.', self::BUCKET);
        $copiedObject = $object->rewrite($object);
    }

    public function testRenamesObject()
    {
        $sourceBucket = 'bucket';
        $objectName = self::OBJECT;
        $newObjectName = 'new-name.txt';
        $acl = 'private';
        $key = base64_encode('abcd');
        $hash = base64_encode('1234');
        $this->connection->copyObject([
                'sourceBucket' => $sourceBucket,
                'sourceObject' => $objectName,
                'destinationBucket' => $sourceBucket,
                'destinationObject' => $newObjectName,
                'destinationPredefinedAcl' => $acl,
                'restOptions' => [
                    'headers' => [
                        'x-goog-encryption-algorithm' => 'AES256',
                        'x-goog-encryption-key' => $key,
                        'x-goog-encryption-key-sha256' => $hash,
                    ]
                ]
            ])
            ->willReturn([
                'bucket' => $sourceBucket,
                'name' => $newObjectName,
                'generation' => 1
            ])
            ->shouldBeCalledTimes(1);
        $this->connection->deleteObject(Argument::any())
            ->willReturn([])
            ->shouldBeCalledTimes(1);
        $object = new StorageObject($this->connection->reveal(), $objectName, $sourceBucket);
        $copiedObject = $object->rename($newObjectName, [
            'predefinedAcl' => $acl,
            'encryptionKey' => $key,
            'encryptionKeySHA256' => $hash
        ]);

        $this->assertEquals($sourceBucket, $copiedObject->info()['bucket']);
        $this->assertEquals($newObjectName, $copiedObject->info()['name']);
    }

    public function testRenamesObjectWithDestinationBucket()
    {
        $sourceBucket = 'bucket';
        $destinationBucket = 'bucket2';
        $objectName = self::OBJECT;
        $newObjectName = 'new-name.txt';
        $acl = 'private';
        $key = base64_encode('abcd');
        $hash = base64_encode('1234');
        $this->connection->copyObject([
                'sourceBucket' => $sourceBucket,
                'sourceObject' => $objectName,
                'destinationBucket' => $destinationBucket,
                'destinationObject' => $newObjectName,
                'destinationPredefinedAcl' => $acl,
                'restOptions' => [
                    'headers' => [
                        'x-goog-encryption-algorithm' => 'AES256',
                        'x-goog-encryption-key' => $key,
                        'x-goog-encryption-key-sha256' => $hash,
                    ]
                ]
            ])
            ->willReturn([
                'bucket' => $sourceBucket,
                'name' => $newObjectName,
                'generation' => 1
            ])
            ->shouldBeCalledTimes(1);
        $this->connection->deleteObject(Argument::any())
            ->willReturn([])
            ->shouldBeCalledTimes(1);
        $object = new StorageObject($this->connection->reveal(), $objectName, $sourceBucket);
        $copiedObject = $object->rename($newObjectName, [
            'predefinedAcl' => $acl,
            'encryptionKey' => $key,
            'encryptionKeySHA256' => $hash,
            'destinationBucket' => $destinationBucket
        ]);

        $this->assertEquals($sourceBucket, $copiedObject->info()['bucket']);
        $this->assertEquals($newObjectName, $copiedObject->info()['name']);
    }

    public function testDownloadsAsString()
    {
        $key = base64_encode('abcd');
        $hash = base64_encode('1234');
        $bucket = 'bucket';
        $object = self::OBJECT;
        $stream = Utils::streamFor($string = 'abcdefg');
        $this->connection->downloadObject(Argument::allOf(
            Argument::withEntry('bucket', $bucket),
            Argument::withEntry('object', $object),
            Argument::withEntry('restOptions', Argument::allOf(
                Argument::withEntry('headers', Argument::allOf(
                    Argument::withEntry('x-goog-encryption-algorithm', 'AES256'),
                    Argument::withEntry('x-goog-encryption-key', $key),
                    Argument::withEntry('x-goog-encryption-key-sha256', $hash)
                ))
            ))
        ))->willReturn($stream)->shouldBeCalledTimes(1);

        $object = new StorageObject($this->connection->reveal(), $object, $bucket);

        $this->assertEquals($string, $object->downloadAsString([
            'encryptionKey' => $key,
            'encryptionKeySHA256' => $hash
        ]));
    }

    public function testDownloadsToFile()
    {
        $key = base64_encode('abcd');
        $hash = base64_encode('1234');
        $bucket = 'bucket';
        $object = self::OBJECT;
        $stream = Utils::streamFor($string = 'abcdefg');
        $this->connection->downloadObject(Argument::allOf(
            Argument::withEntry('bucket', $bucket),
            Argument::withEntry('object', $object),
            Argument::withEntry('restOptions', Argument::allOf(
                Argument::withEntry('headers', Argument::allOf(
                    Argument::withEntry('x-goog-encryption-algorithm', 'AES256'),
                    Argument::withEntry('x-goog-encryption-key', $key),
                    Argument::withEntry('x-goog-encryption-key-sha256', $hash)
                ))
            ))
        ))->willReturn($stream);

        $object = new StorageObject($this->connection->reveal(), $object, $bucket);

        $contents = $object->downloadToFile('php://temp', [
            'encryptionKey' => $key,
            'encryptionKeySHA256' => $hash
        ])->getContents();
        $this->assertEquals($string, $contents);
    }

    public function testDownloadsToFileShouldNotCreateFileWhenObjectNotFound()
    {
        $exceptionString = 'object does not exist';
        $this->connection->downloadObject(Argument::any())
            ->willThrow(new NotFoundException($exceptionString));
        $object = 'non_existent_object.txt';
        $downloadFilePath = __DIR__ . '/storage_test_downloads_to_file.txt';
        $object = new StorageObject($this->connection->reveal(), $object, self::BUCKET);
        $throws = false;
        try {
            $object->downloadToFile($downloadFilePath);
        } catch (NotFoundException $e) {
            $this->assertStringContainsString($e->getMessage(), $exceptionString);
            $throws = true;
        }

        $this->assertTrue($throws);
        $this->assertFileDoesNotExist($downloadFilePath);
    }

    public function testDownloadAsStreamWithoutExtraOptions()
    {
        $bucket = 'bucket';
        $object = self::OBJECT;
        $stream = Utils::streamFor($string = 'abcdefg');
        $this->connection->downloadObject(Argument::allOf(
            Argument::withEntry('bucket', $bucket),
            Argument::withEntry('object', $object)
        ))->willReturn($stream);

        $object = new StorageObject($this->connection->reveal(), $object, $bucket);

        $body = $object->downloadAsStream();

        $this->assertInstanceOf(StreamInterface::class, $body);
        $this->assertEquals($string, $body);
    }

    public function testDownloadAsStreamWithExtraOptions()
    {
        $key = base64_encode('abcd');
        $hash = base64_encode('1234');
        $bucket = 'bucket';
        $object = self::OBJECT;
        $stream = Utils::streamFor($string = 'abcdefg');
        $this->connection->downloadObject(Argument::allOf(
            Argument::withEntry('bucket', $bucket),
            Argument::withEntry('object', $object),
            Argument::withEntry('restOptions', Argument::allOf(
                Argument::withEntry('headers', Argument::allOf(
                    Argument::withEntry('x-goog-encryption-algorithm', 'AES256'),
                    Argument::withEntry('x-goog-encryption-key', $key),
                    Argument::withEntry('x-goog-encryption-key-sha256', $hash)
                ))
            ))
        ))->willReturn($stream);

        $object = new StorageObject($this->connection->reveal(), $object, $bucket);

        $body = $object->downloadAsStream([
            'encryptionKey' => $key,
            'encryptionKeySHA256' => $hash
        ]);

        $this->assertInstanceOf(StreamInterface::class, $body);
        $this->assertEquals($string, $body);
    }

    public function testDownloadAsStreamAsync()
    {
        $key = base64_encode('abcd');
        $hash = base64_encode('1234');
        $bucket = 'bucket';
        $object = self::OBJECT;
        $stream = Utils::streamFor($string = 'abcdefg');
        $this->connection->downloadObjectAsync([
            'bucket' => $bucket,
            'object' => $object,
            'restOptions' => [
                'headers' => [
                    'x-goog-encryption-algorithm' => 'AES256',
                    'x-goog-encryption-key' => $key,
                    'x-goog-encryption-key-sha256' => $hash
                ]
            ]
        ])
            ->willReturn(Create::promiseFor($stream));

        $object = new StorageObject($this->connection->reveal(), $object, $bucket);

        $promise = $object->downloadAsStreamAsync([
            'encryptionKey' => $key,
            'encryptionKeySHA256' => $hash
        ]);

        $this->assertInstanceOf(PromiseInterface::class, $promise);

        $result = $promise->wait();

        $this->assertInstanceOf(StreamInterface::class, $result);
        $this->assertEquals($string, $result);
    }

    /**
     * This tests whether the $arguments passed to the callbacks for header
     * updation is properly done when those callbacks are invoked in the
     * ExponentialBackoff::execute() method.
     *
     * @dataProvider provideDownloadAsStreamRetryHeaders
     */
    public function testDownloadAsStreamRetryHeaders($expectedRange, $options)
    {
        $attempt = 0;
        $responses = [
            1 => new Response(200, [], 'ten-bytes-'),
            2 => new Response(200, [], 'twenty-bytes--------'),
        ];
        $actualRequest = null;
        $actualOptions = null;

        $httpHandler = function ($request, $options) use (&$attempt, &$actualRequest, &$actualOptions, $responses) {
            if (++$attempt < 3) {
                throw RequestException::create($request, $responses[$attempt]);
            }
            $actualRequest = $request;
            $actualOptions = $options;
            return new Response(200, [], 'ok');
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

        $object = new StorageObject($rest, 'object', 'bucket');
        $stream = $object->downloadAsStream($options);

        $this->assertIsArray($actualOptions);
        $this->assertArrayHasKey('headers', $actualOptions);
        $this->assertArrayHasKey('Range', $actualOptions['headers']);
        $this->assertEquals($expectedRange, $actualOptions['headers']['Range']);

        $this->assertNotNull($actualRequest);
        $this->assertNotNull($agentHeader = $actualRequest->getHeaderLine(Retry::RETRY_HEADER_KEY));
        $agentHeaderParts = explode(' ', $agentHeader);
        $this->assertStringStartsWith('gccl-invocation-id/', $agentHeaderParts[2]);
        $this->assertEquals('gccl-attempt-count/3', $agentHeaderParts[3]);

        // assert the resulting stream looks like we'd expect
        $this->assertEquals('ten-bytes-twenty-bytes--------ok', (string) $stream);
    }

    public function provideDownloadAsStreamRetryHeaders()
    {
        return [
            ['bytes=30-', []],
            ['bytes=40-', ['restOptions' => ['headers' => ['Range' => 'bytes=10-']]]],
            ['bytes=80-100', ['restOptions' => ['headers' => ['Range' => 'bytes=50-100']]]],
            ['bytes=30-20', ['restOptions' => ['headers' => ['Range' => 'bytes=0-20']]]],
        ];
    }

    public function testDownloadAsStreamShouldNotReadFromStream()
    {
        $stream = $this->prophesize(StreamInterface::class);
        $stream->eof()->shouldNotBeCalled();
        $stream->read(Argument::any())->shouldNotBeCalled();

        $httpHandler = function ($request, $options) use ($stream) {
            return new Response(200, [], $stream->reveal());
        };

        $rest = new Rest([
            'httpHandler' => $httpHandler,
            // Mock the authHttpHandler so it doesn't make a real request
            'authHttpHandler' => function () {
                return new Response(200, [], '{"access_token": "abc"}');
            }
        ]);

        $object = new StorageObject($rest, 'object', 'bucket');
        $stream = $object->downloadAsStream();

        // assert the resulting stream looks like we'd expect
        $this->assertInstanceOf(StreamInterface::class, $stream);
    }

    public function testGetsInfo()
    {
        $objectInfo = [
            'name' => self::OBJECT,
            'bucket' => 'bucket',
            'etag' => 'ABC',
            'kind' => 'storage#object'
        ];
        $object = new StorageObject($this->connection->reveal(), self::OBJECT, 'bucket', null, $objectInfo);

        $this->assertEquals($objectInfo, $object->info());
    }

    public function testGetsInfoWithReload()
    {
        $key = base64_encode('abcd');
        $hash = base64_encode('1234');
        $bucket = 'bucket';
        $object = self::OBJECT;
        $objectInfo = [
            'name' => self::OBJECT,
            'bucket' => 'bucket',
            'etag' => 'ABC',
            'kind' => 'storage#object'
        ];
        $this->connection->getObject([
                'bucket' => $bucket,
                'object' => $object,
                'restOptions' => [
                    'headers' => [
                        'x-goog-encryption-algorithm' => 'AES256',
                        'x-goog-encryption-key' => $key,
                        'x-goog-encryption-key-sha256' => $hash,
                    ]
                ]
            ])
            ->willReturn($objectInfo)
            ->shouldBeCalledTimes(1);
        $object = new StorageObject($this->connection->reveal(), $object, $bucket);

        $this->assertEquals($objectInfo, $object->info([
            'encryptionKey' => $key,
            'encryptionKeySHA256' => $hash
        ]));
    }

    public function testGetsName()
    {
        $object = new StorageObject($this->connection->reveal(), self::OBJECT, self::BUCKET);

        $this->assertEquals(self::OBJECT, $object->name());
    }

    public function testGetsIdentity()
    {
        $object = new StorageObject($this->connection->reveal(), self::OBJECT, self::BUCKET);

        $this->assertEquals(self::OBJECT, $object->identity()['object']);
        $this->assertEquals(self::BUCKET, $object->identity()['bucket']);
    }

    public function testGetsGcsUri()
    {
        $object = new StorageObject($this->connection->reveal(), self::OBJECT, self::BUCKET);

        $expectedUri = sprintf('gs://%s/%s', self::BUCKET, self::OBJECT);
        $this->assertEquals($expectedUri, $object->gcsUri());
    }

    public function testRequesterPays()
    {
        $this->connection->getObject(Argument::withEntry('userProject', 'foo'))
            ->willReturn([])
            ->shouldBeCalled();

        $object = new StorageObject(
            $this->connection->reveal(),
            'object',
            'bucket',
            null,
            [
                'requesterProjectId' => 'foo'
            ]
        );

        $object->reload();
    }

    /**
     * @group storage-signed-url
     * @dataProvider urlVersion
     */
    public function testSignedUrlVersions($version, $method)
    {
        $expectedResource = sprintf('/%s/%s', self::BUCKET, self::OBJECT);
        $expectedGeneration = 11111;
        $expectedExpiration = time() + 10;
        $return = 'signedUrl';

        $object = $this->getStorageObjectForSigning(null, '', $expectedGeneration);

        $signingHelper = $this->prophesize(SigningHelper::class);

        $signingHelper->sign(
            Argument::type(ConnectionInterface::class),
            $expectedExpiration,
            $expectedResource,
            $expectedGeneration,
            $version ? Argument::withEntry('version', $version) : Argument::type('array')
        )->shouldBeCalled()->willReturn($return);

        $opts = [
            'helper' => $signingHelper->reveal()
        ];
        if ($version) {
            // test defaults to v2.
            $opts['version'] = $version;
        }

        $res = $object->signedUrl($expectedExpiration, $opts);

        $this->assertEquals($return, $res);
    }

    /**
     * @group storage-signed-url
     */
    public function testInvalidSigningVersion()
    {
        $this->expectException(InvalidArgumentException::class);
        $object = $this->getStorageObjectForSigning();
        $object->signedUrl(time()+1, [
            'version' => uniqid()
        ]);
    }

    /**
     * @group storage-signed-url
     * @dataProvider signedUrlKeyfiles
     */
    public function testSignedUrlWithKeyFile($key, $value)
    {
        $expectedScope = 'foobar';
        $object = $this->getStorageObjectForSigning(null, $expectedScope);

        $signingHelper = $this->prophesize(SigningHelper::class);
        $method = SigningHelper::DEFAULT_URL_SIGNING_VERSION . 'Sign';
        $signingHelper->sign(
            Argument::type(ConnectionInterface::class),
            Argument::any(),
            Argument::any(),
            Argument::any(),
            Argument::any()
        )->shouldBeCalled()->will(function ($args) {
            return $args;
        });

        $callArgs = $object->signedUrl(time() + 1, [
            $key => $value,
            'helper' => $signingHelper->reveal()
        ]);

        $path = \Google\Cloud\Core\Testing\Snippet\Fixtures::KEYFILE_STUB_FIXTURE();
        $json = json_decode(file_get_contents($path), true);

        $this->assertEquals('', $callArgs[0]->requestWrapper()->getCredentialsFetcher()->getClientName());
    }

    public function signedUrlKeyfiles()
    {
        $path = \Google\Cloud\Core\Testing\Snippet\Fixtures::KEYFILE_STUB_FIXTURE();
        $json = json_decode(file_get_contents($path), true);

        return [
            ['keyFilePath', $path],
            ['keyFile', $json]
        ];
    }

    /**
     * @group storage-signed-url
     */
    public function testSignedUrlInvalidKeyFilePath()
    {
        $this->expectException(InvalidArgumentException::class);
        $object = $this->getStorageObjectForSigning();
        $object->signedUrl(time(), [
            'keyFilePath' => __DIR__ . '/foo/bar/json.json'
        ]);
    }

    /**
     * @group storage-signed-url
     */
    public function testSignedUrlInvalidKeyFileData()
    {
        $this->expectException(InvalidArgumentException::class);
        $file = tmpfile();
        $path = stream_get_meta_data($file)['uri'];
        fwrite($file, '{');

        $object = $this->getStorageObjectForSigning();
        $object->signedUrl(time(), [
            'keyFilePath' => $path
        ]);

        fclose($file);
    }

    /**
     * @group storage-signed-url
     * @dataProvider urlVersion
     */
    public function testSignedUploadUrl($version, $method)
    {
        $expectedExpiration = time() + 1;
        $return = 'signedUrl';

        $signingHelper = $this->prophesize(SigningHelper::class);
        $signingHelper->sign(
            Argument::any(),
            $expectedExpiration,
            Argument::any(),
            Argument::any(),
            Argument::allOf(
                Argument::withEntry('method', 'POST'),
                Argument::withEntry('allowPost', true),
                Argument::withEntry('headers', [
                    'x-goog-resumable' => 'start'
                ]),
                $version ? Argument::withEntry('version', $version) : Argument::not(false)
            )
        )->willReturn($return);

        $object = $this->getStorageObjectForSigning();

        $opts = [
            'cname' => 'example.com',
            'saveAsName' => 'test.txt',
            'responseDisposition' => 'test',
            'responseType' => 'test',
            'helper' => $signingHelper->reveal()
        ];

        if ($version) {
            $opts['version'] = $version;
        }

        $res = $object->signedUploadUrl($expectedExpiration, $opts);

        $this->assertEquals($return, $res);
    }

    /**
     * @group storage-signed-url
     * @dataProvider urlVersion
     */
    public function testBeginSignedUploadSession($version, $method)
    {
        // do this first.
        $object = $this->getStorageObjectForSigning();

        $signedUri = 'http://example.com/a';
        $sessionUri = 'http://example.com/b';

        $res = new Response(200, ['Location' => $sessionUri]);

        $creds = $this->prophesize(SignBlobInterface::class);
        $rw = $this->prophesize(RequestWrapper::class);
        $rw->scopes()->willReturn('');
        $rw->getCredentialsFetcher()->willReturn($creds->reveal());
        $rw->send(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->will(function ($args) use ($res, $signedUri) {
            if ((string) $args[0]->getUri() !== $signedUri) {
                throw new \Exception('Incorrect Signed URI.');
            }

            return $res;
        });

        $this->connection->requestWrapper()->willReturn($rw->reveal());

        $signingHelper = $this->prophesize(SigningHelper::class);
        $signingHelper->sign(
            Argument::any(),
            Argument::any(),
            Argument::any(),
            Argument::any(),
            $version ? Argument::withEntry('version', $version) : Argument::any()
        )->willReturn($signedUri);

        $object->___setProperty('connection', $this->connection->reveal());

        $opts = [
            'helper' => $signingHelper->reveal()
        ];
        if ($version) {
            $opts['version'] = $version;
        }

        $res = $object->beginSignedUploadSession($opts);
        $this->assertEquals($sessionUri, $res);
    }

    /**
     * @group storage-signed-url
     */
    public function testBeginSignedUploadSessionDefaultsContentTypeAndForwardsHeaders()
    {
        $signedUri = 'https://storage.googleapis.com/bucket/object.txt?X-Goog-Signature=sig';
        $sessionUri = 'https://storage.googleapis.com/bucket/object.txt?upload_id=session-123';
        $contentMd5 = '1B2M2Y8AsgTpgAmY7PhCfg==';

        $object = $this->getStorageObjectForSigning();
        $sentRequest = null;

        $rw = $this->prophesize(RequestWrapper::class);
        $rw->send(
            Argument::type(RequestInterface::class),
            Argument::allOf(
                Argument::withEntry('shouldSignRequest', false),
                Argument::withEntry('disableRedirects', true)
            )
        )->will(function ($args) use (&$sentRequest, $sessionUri) {
            $sentRequest = $args[0];
            return new Response(200, ['Location' => $sessionUri]);
        })->shouldBeCalledOnce();

        $this->connection->requestWrapper()->willReturn($rw->reveal());

        // The signer receives the same normalized values that are sent on the
        // session-start request (headers, contentMd5), plus the default
        // contentType.
        $signingHelper = $this->prophesize(SigningHelper::class);
        $signingHelper->sign(
            Argument::any(),
            Argument::any(),
            Argument::any(),
            Argument::any(),
            Argument::allOf(
                Argument::withEntry('contentType', 'application/octet-stream'),
                Argument::withEntry('contentMd5', $contentMd5),
                Argument::withEntry('headers', [
                    'x-goog-test' => 'hi',
                    'x-goog-meta-note' => 'line1 line2',
                    'x-goog-resumable' => 'start',
                ])
            )
        )->willReturn($signedUri)->shouldBeCalledOnce();

        $object->___setProperty('connection', $this->connection->reveal());

        $this->assertSame($sessionUri, $object->beginSignedUploadSession([
            'helper' => $signingHelper->reveal(),
            'contentMd5' => "  $contentMd5\n",
            'origin' => 'https://google.com',
            'headers' => [
                'X-Goog-Test' => ' hi ',
                'x-goog-meta-note' => "line1\n  line2",
            ],
        ]));
        $this->assertNotNull($sentRequest);
        $this->assertSame('application/octet-stream', $sentRequest->getHeaderLine('Content-Type'));
        $this->assertSame('https://google.com', $sentRequest->getHeaderLine('Origin'));
        $this->assertSame('hi', $sentRequest->getHeaderLine('x-goog-test'));
        $this->assertSame('line1 line2', $sentRequest->getHeaderLine('x-goog-meta-note'));
        $this->assertSame($contentMd5, $sentRequest->getHeaderLine('Content-MD5'));
    }

    /**
     * @group storage-signed-url
     * @dataProvider signedUploadSessionHeaderCases
     */
    public function testBeginSignedUploadSessionSignsWhatItSends(
        array $options,
        array $expectedSigning,
        array $expectedSent,
        array $expectedAbsent
    ) {
        $signedUri = 'https://storage.googleapis.com/bucket/object.txt?X-Goog-Signature=sig';
        $sessionUri = 'https://storage.googleapis.com/bucket/object.txt?upload_id=session-123';

        $object = $this->getStorageObjectForSigning();
        $sentRequest = null;
        $rw = $this->prophesize(RequestWrapper::class);
        $rw->send(Argument::type(RequestInterface::class), Argument::type('array'))
            ->will(function ($args) use (&$sentRequest, $sessionUri) {
                $sentRequest = $args[0];
                return new Response(200, ['Location' => $sessionUri]);
            })->shouldBeCalledOnce();
        $this->connection->requestWrapper()->willReturn($rw->reveal());

        $signingOptions = null;
        $signingHelper = $this->prophesize(SigningHelper::class);
        $signingHelper->sign(
            Argument::any(),
            Argument::any(),
            Argument::any(),
            Argument::any(),
            Argument::type('array')
        )
            ->will(function ($args) use (&$signingOptions, $signedUri) {
                $signingOptions = $args[4];
                return $signedUri;
            })->shouldBeCalledOnce();

        $object->___setProperty('connection', $this->connection->reveal());
        $object->beginSignedUploadSession(['helper' => $signingHelper->reveal()] + $options);

        foreach ($expectedSigning as $key => $value) {
            $this->assertSame($value, $signingOptions[$key] ?? null, "signing option $key");
        }
        foreach ($expectedSent as $name => $value) {
            $this->assertSame($value, $sentRequest->getHeaderLine($name), "sent header $name");
        }
        foreach ($expectedAbsent as $name) {
            $this->assertFalse($sentRequest->hasHeader($name), "header $name must not be sent");
        }
    }

    public function signedUploadSessionHeaderCases()
    {
        return [
            'v2 signs only x-goog headers but sends Origin' => [
                ['headers' => ['Origin' => 'https://app.example', 'x-goog-meta-a' => 'b']],
                [
                    'headers' => ['x-goog-meta-a' => 'b', 'x-goog-resumable' => 'start'],
                    'contentType' => 'application/octet-stream',
                ],
                ['Origin' => 'https://app.example', 'x-goog-meta-a' => 'b'],
                [],
            ],
            'v2 sends Cache-Control without signing it' => [
                ['headers' => ['Cache-Control' => 'no-cache']],
                ['headers' => ['x-goog-resumable' => 'start']],
                ['Cache-Control' => 'no-cache'],
                [],
            ],
            'v4 signs and sends Origin' => [
                ['version' => 'v4', 'headers' => ['Origin' => 'https://app.example']],
                ['headers' => ['origin' => 'https://app.example', 'x-goog-resumable' => 'start']],
                ['Origin' => 'https://app.example'],
                [],
            ],
            'Content-MD5 header becomes the contentMd5 option' => [
                ['headers' => ['Content-MD5' => '1B2M2Y8AsgTpgAmY7PhCfg==']],
                ['contentMd5' => '1B2M2Y8AsgTpgAmY7PhCfg==', 'headers' => ['x-goog-resumable' => 'start']],
                ['Content-MD5' => '1B2M2Y8AsgTpgAmY7PhCfg=='],
                [],
            ],
            'contentMd5 option wins over a Content-MD5 header' => [
                ['contentMd5' => 'BBBB', 'headers' => ['Content-MD5' => 'AAAA']],
                ['contentMd5' => 'BBBB', 'headers' => ['x-goog-resumable' => 'start']],
                ['Content-MD5' => 'BBBB'],
                [],
            ],
            'Content-Length header is neither signed nor sent' => [
                ['version' => 'v4', 'headers' => ['Content-Length' => '999']],
                ['headers' => ['x-goog-resumable' => 'start']],
                ['Content-Length' => '0'],
                [],
            ],
            'contentType option is normalized before signing and sending' => [
                ['contentType' => " text/plain\n"],
                ['contentType' => 'text/plain'],
                ['Content-Type' => 'text/plain'],
                [],
            ],
            'form feed around contentType is removed before signing and sending' => [
                ['contentType' => "\ftext/plain\f"],
                ['contentType' => 'text/plain'],
                ['Content-Type' => 'text/plain'],
                [],
            ],
            'Content-Type header is used when the option is omitted; host is dropped' => [
                ['headers' => ['Content-Type' => 'image/png', 'host' => 'spoofed.example']],
                ['contentType' => 'image/png', 'headers' => ['x-goog-resumable' => 'start']],
                ['Content-Type' => 'image/png', 'Host' => 'storage.googleapis.com'],
                [],
            ],
            'contentType option wins over a Content-Type header' => [
                ['contentType' => 'text/plain', 'headers' => ['Content-Type' => 'image/png']],
                ['contentType' => 'text/plain', 'headers' => ['x-goog-resumable' => 'start']],
                ['Content-Type' => 'text/plain'],
                [],
            ],
            'blank contentMd5 option and header are neither signed nor sent' => [
                ['contentMd5' => '   ', 'headers' => ['Content-MD5' => '   ']],
                ['contentMd5' => null, 'headers' => ['x-goog-resumable' => 'start']],
                [],
                ['Content-MD5'],
            ],
            'version is matched case-insensitively' => [
                ['version' => 'V2', 'headers' => ['Origin' => 'https://app.example']],
                ['headers' => ['x-goog-resumable' => 'start']],
                ['Origin' => 'https://app.example'],
                [],
            ],
        ];
    }

    /**
     * A V2 URL from signedUploadUrl() with default options signs no content
     * type, so the Signed URL Uploader must not send one by default. Checked
     * against the Cloud Storage string-to-sign format, not the SDK's signer.
     *
     * @group storage-signed-url
     */
    public function testSignedUploadUrlV2DefaultsMatchSignedUrlUploaderDefaults()
    {
        $captured = null;
        $storageRw = new StorageRequestWrapper([
            'accessToken' => 'secret-token',
            'httpHandler' => function (RequestInterface $request) use (&$captured) {
                $captured = $request;
                return new Response(201, [
                    'Location' => 'https://storage.googleapis.com/bucket/object.txt?upload_id=session-123',
                ]);
            },
        ]);
        $this->connection->requestWrapper()->willReturn($storageRw);
        $object = new StorageObject($this->connection->reveal(), self::OBJECT, self::BUCKET);

        $stringToSign = null;
        $credentials = $this->prophesize(SignBlobInterface::class);
        $credentials->getClientName()->willReturn('test@example.com');
        $credentials->signBlob(Argument::type('string'), Argument::any())
            ->will(function ($args) use (&$stringToSign) {
                $stringToSign = $args[0];
                return base64_encode('signature');
            });

        $expires = time() + 60;
        $uri = $object->signedUploadUrl($expires, ['credentialsFetcher' => $credentials->reveal()]);
        (new SignedUrlUploader($storageRw, 'data', $uri))->getResumeUri();

        $this->assertSame(
            implode("\n", ['POST', '', '', $expires, 'x-goog-resumable:start', '/bucket/object.txt']),
            $stringToSign
        );
        $this->assertFalse($captured->hasHeader('Content-Type'));
        $this->assertFalse($captured->hasHeader('Authorization'));
        $this->assertSame('start', $captured->getHeaderLine('x-goog-resumable'));
    }

    /**
     * Checks the V2 string-to-sign against the Cloud Storage specification
     * (not against the SDK's own signer): only x-goog-* headers are
     * canonical extension headers.
     *
     * @group storage-signed-url
     */
    public function testBeginSignedUploadSessionV2StringToSignMatchesSpec()
    {
        $sessionUri = 'https://storage.googleapis.com/bucket/object.txt?upload_id=session-123';
        $captured = null;
        $storageRw = new StorageRequestWrapper([
            'accessToken' => 'secret-token',
            'httpHandler' => function (RequestInterface $request) use (&$captured, $sessionUri) {
                $captured = $request;
                return new Response(201, ['Location' => $sessionUri]);
            },
        ]);
        $this->connection->requestWrapper()->willReturn($storageRw);
        $object = new StorageObject($this->connection->reveal(), self::OBJECT, self::BUCKET);

        $stringToSign = null;
        $credentials = $this->prophesize(SignBlobInterface::class);
        $credentials->getClientName()->willReturn('test@example.com');
        $credentials->signBlob(Argument::type('string'), Argument::any())
            ->will(function ($args) use (&$stringToSign) {
                $stringToSign = $args[0];
                return base64_encode('signature');
            });

        $object->beginSignedUploadSession([
            'credentialsFetcher' => $credentials->reveal(),
            'headers' => [
                'Origin' => 'https://app.example',
                'Cache-Control' => 'no-cache',
                'x-goog-meta-a' => 'b',
            ],
        ]);

        parse_str($captured->getUri()->getQuery(), $query);
        $this->assertSame(
            implode("\n", [
                'POST',
                '',
                'application/octet-stream',
                $query['Expires'],
                'x-goog-meta-a:b',
                'x-goog-resumable:start',
                '/bucket/object.txt',
            ]),
            $stringToSign
        );
        $this->assertSame('https://app.example', $captured->getHeaderLine('Origin'));
        $this->assertSame('no-cache', $captured->getHeaderLine('Cache-Control'));
    }

    /**
     * @group storage-signed-url
     */
    public function testBeginSignedUploadSessionRejectsNonArrayHeaders()
    {
        $object = $this->getStorageObjectForSigning();
        $this->connection->requestWrapper()->shouldNotBeCalled();
        $object->___setProperty('connection', $this->connection->reveal());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$options.headers must be an array.');

        $object->beginSignedUploadSession(['headers' => 'x-goog-test: hi']);
    }

    /**
     * @group storage-signed-url
     */
    public function testBeginSignedUploadSessionWithRealStorageRequestWrapper()
    {
        $sessionUri = 'https://storage.googleapis.com/bucket/object.txt?upload_id=session-123';
        $captured = [];

        $creds = new ServiceAccountCredentials(
            ['https://www.googleapis.com/auth/devstorage.read_write'],
            $this->kf
        );

        $storageRw = new StorageRequestWrapper([
            'credentialsFetcher' => $creds,
            'quotaProject' => 'secret-quota-project',
            'httpHandler' => function (RequestInterface $request, array $options = []) use (&$captured, $sessionUri) {
                $captured[] = ['request' => $request, 'options' => $options];
                return new Response(201, ['Location' => $sessionUri]);
            },
        ]);

        $this->connection->requestWrapper()->willReturn($storageRw);
        $object = new StorageObject($this->connection->reveal(), self::OBJECT, self::BUCKET);
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');

        $this->assertSame($sessionUri, $object->beginSignedUploadSession([
            'version' => 'v2',
            'headers' => [
                'x-goog-test' => 'hi',
                'x-goog-meta-tags' => ['one', 'two'],
            ],
        ]));
        $this->assertSame($sessionUri, $object->beginSignedUploadSession([
            'version' => 'v4',
            'timestamp' => $timestamp,
            'origin' => 'https://ignored.example',
            'headers' => [
                'host' => 'spoofed.example',
                'Origin' => 'https://app.example',
                'User-Agent' => 'my-client/1.0',
                'x-goog-meta-crlf' => "line1\r\nline2",
                'x-goog-meta-lf' => "line1\nline2",
            ],
        ]));
        $this->assertSame($sessionUri, $object->beginSignedUploadSession([
            'version' => 'v4',
            'timestamp' => $timestamp,
            'contentMd5' => "1B2M2Y8AsgTpgAmY7PhCfg==\n",
            'headers' => [
                'Content-Type' => 'image/png',
            ],
        ]));

        $this->assertCount(3, $captured);
        foreach ($captured as $entry) {
            $request = $entry['request'];
            $this->assertFalse($request->hasHeader('Authorization'));
            $this->assertFalse($request->hasHeader('X-Goog-User-Project'));
            $this->assertFalse($request->hasHeader('x-goog-api-client'));
            $this->assertFalse($request->hasHeader('x-goog-gcs-idempotency-token'));
            $this->assertFalse($entry['options']['allow_redirects']);
        }

        $v2Request = $captured[0]['request'];
        $this->assertSame('hi', $v2Request->getHeaderLine('x-goog-test'));
        $this->assertSame('one, two', $v2Request->getHeaderLine('x-goog-meta-tags'));
        $this->assertSame('*', $v2Request->getHeaderLine('Origin'));
        $this->assertSame('application/octet-stream', $v2Request->getHeaderLine('Content-Type'));
        $this->assertSignatureMatches($object, $v2Request, [
            'version' => 'v2',
            'contentType' => 'application/octet-stream',
            'headers' => ['x-goog-test' => 'hi', 'x-goog-meta-tags' => 'one, two'],
        ]);

        // A lowercase `host` header must not be signed, otherwise the
        // signature can never match the Host the request actually carries.
        $v4Request = $captured[1]['request'];
        $this->assertSame('storage.googleapis.com', $v4Request->getHeaderLine('Host'));
        $this->assertSame('https://app.example', $v4Request->getHeaderLine('Origin'));
        $this->assertSame('my-client/1.0', $v4Request->getHeaderLine('User-Agent'));
        $expectedCrlf = PHP_EOL === "\r\n" ? 'line1line2' : 'line1 line2';
        $expectedLf = PHP_EOL === "\n" ? 'line1line2' : 'line1 line2';
        $this->assertSame($expectedCrlf, $v4Request->getHeaderLine('x-goog-meta-crlf'));
        $this->assertSame($expectedLf, $v4Request->getHeaderLine('x-goog-meta-lf'));
        $this->assertSignatureMatches($object, $v4Request, [
            'version' => 'v4',
            'timestamp' => $timestamp,
            'contentType' => 'application/octet-stream',
            'headers' => [
                'origin' => 'https://app.example',
                'user-agent' => 'my-client/1.0',
                'x-goog-meta-crlf' => $expectedCrlf,
                'x-goog-meta-lf' => $expectedLf,
            ],
        ]);

        parse_str($v4Request->getUri()->getQuery(), $v4Query);
        $signedHeaders = explode(';', $v4Query['X-Goog-SignedHeaders'] ?? '');
        foreach ($signedHeaders as $signedHeader) {
            $this->assertTrue(
                $v4Request->hasHeader($signedHeader),
                sprintf('Expected V4 signed header "%s" to be present on POST request.', $signedHeader)
            );
        }

        // A `Content-Type` header without the contentType option is signed and
        // sent as the content type, and contentMd5 is normalized before signing.
        $contentTypeRequest = $captured[2]['request'];
        $this->assertSame('image/png', $contentTypeRequest->getHeaderLine('Content-Type'));
        $this->assertSame('1B2M2Y8AsgTpgAmY7PhCfg==', $contentTypeRequest->getHeaderLine('Content-MD5'));
        $this->assertSignatureMatches($object, $contentTypeRequest, [
            'version' => 'v4',
            'timestamp' => $timestamp,
            'contentType' => 'image/png',
            'contentMd5' => '1B2M2Y8AsgTpgAmY7PhCfg==',
        ]);
    }

    /**
     * Asserts that the signature of a captured session-start request equals
     * the signature produced for `$signingOptions`, i.e. that the SDK signed
     * exactly the values it sent.
     */
    private function assertSignatureMatches(StorageObject $object, RequestInterface $request, array $signingOptions)
    {
        parse_str($request->getUri()->getQuery(), $query);
        $expires = isset($query['Expires'])
            ? (int) $query['Expires']
            : (new \DateTimeImmutable($signingOptions['timestamp']))->getTimestamp() + (int) $query['X-Goog-Expires'];

        parse_str((string) parse_url($object->signedUploadUrl($expires, $signingOptions), PHP_URL_QUERY), $reference);

        $expected = $reference['X-Goog-Signature'] ?? $reference['Signature'] ?? '';
        $this->assertNotSame('', $expected);
        $this->assertSame($expected, $query['X-Goog-Signature'] ?? $query['Signature'] ?? '');
    }

    public function urlVersion()
    {
        return [
            [null, SigningHelper::DEFAULT_URL_SIGNING_VERSION . 'Sign'],
            ['v2', 'v2Sign'],
            ['v4', 'v4Sign']
        ];
    }

    private function getStorageObjectForSigning(
        ?SignBlobInterface $credentials = null,
        $scopes = '',
        $generation = null
    ) {
        if ($credentials === null) {
            $credentials = $this->prophesize(SignBlobInterface::class);
            $credentials = $credentials->reveal();
        }

        $rw = $this->prophesize(RequestWrapper::class);
        $rw->scopes()->willReturn(is_array($scopes) ? $scopes : [$scopes]);
        $rw->getCredentialsFetcher()->willReturn($credentials);

        $this->connection->requestWrapper()->willReturn($rw->reveal());

        return TestHelpers::stub(StorageObject::class, [
            $this->connection->reveal(),
            self::OBJECT,
            self::BUCKET,
            $generation
        ], ['connection']);
    }
}
