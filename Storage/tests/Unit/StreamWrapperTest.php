<?php
/**
 * Copyright 2017 Google Inc. All Rights Reserved.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *      http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace Google\Cloud\Storage\Tests\Unit;

use Exception;
use Google\Cloud\Core\Exception\BadRequestException;
use Google\Cloud\Core\Exception\NotFoundException;
use Google\Cloud\Core\Upload\StreamableUploader;
use Google\Cloud\Storage\Bucket;
use Google\Cloud\Storage\StorageClient;
use Google\Cloud\Storage\StorageObject;
use Google\Cloud\Storage\StreamWrapper;
use GuzzleHttp\Psr7\BufferStream;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;

/**
 * @group storage
 * @group storage-stream-wrapper
 */
class StreamWrapperTest extends TestCase
{
    use ProphecyTrait;

    public $bucket;
    public $client;

    public function setUp(): void
    {
        $this->client = $this->prophesize(StorageClient::class);
        $this->bucket = $this->prophesize(Bucket::class);
        $this->bucket->name()->willReturn('my_bucket');
        $this->client->bucket('my_bucket')->willReturn($this->bucket->reveal());

        StreamWrapper::register($this->client->reveal());
    }

    public function tearDown(): void
    {
        stream_context_set_default([
            'gs' => ['stat_permission_check' => true]
        ]);
        clearstatcache();
        StreamWrapper::unregister();
    }

    /**
     * @group storageRead
     */
    public function testOpeningExistingFile()
    {
        $this->mockObjectData("existing_file.txt", "some data to read");

        $fp = fopen('gs://my_bucket/existing_file.txt', 'r');
        $this->assertEquals("some da", fread($fp, 7));
        $this->assertEquals("ta to read", fread($fp, 1000));
        fclose($fp);
    }

    /**
     * @group storageRead
     */
    public function testOpeningNonExistentFileReturnsFalse()
    {
        $this->mockDownloadException('non-existent/file.txt', NotFoundException::class);

        $fp = @fopen('gs://my_bucket/non-existent/file.txt', 'r');
        $this->assertFalse($fp);
    }

    /**
     * @group storageRead
     */
    public function testUnknownOpenMode()
    {
        $fp = @fopen('gs://my_bucket/existing_file.txt', 'z');
        $this->assertFalse($fp);
    }

    /**
     * @group storageWrite
     */
    public function testOpeningExistingFileWithXModeReturnsFalse()
    {
        $object = $this->prophesize(StorageObject::class);
        $object->exists()->willReturn(true);
        $this->bucket->object('existing_file.txt')->willReturn($object->reveal());

        $fp = @fopen('gs://my_bucket/existing_file.txt', 'x');
        $this->assertFalse($fp);
    }

    /**
     * @group storageWrite
     */
    public function testOpeningNonExistentFileWithXModeSucceeds()
    {
        $object = $this->prophesize(StorageObject::class);
        $object->exists()->willReturn(false);
        $this->bucket->object('new_file.txt')->willReturn($object->reveal());

        $uploader = $this->prophesize(StreamableUploader::class);
        $uploader->upload()->shouldBeCalled();
        $uploader->getResumeUri()->willReturn('https://resume-uri/');
        
        $this->bucket->getStreamableUploader(Argument::any(), Argument::withEntry('ifGenerationMatch', 0))
            ->willReturn($uploader->reveal());

        $fp = fopen('gs://my_bucket/new_file.txt', 'x');
        $this->assertIsResource($fp);
        fwrite($fp, "some data");
        fclose($fp);
    }

    /**
     * @group storageWrite
     */
    public function testOpeningNonExistentFileWithXbModeSucceeds()
    {
        $object = $this->prophesize(StorageObject::class);
        $object->exists()->willReturn(false);
        $this->bucket->object('new_file.txt')->willReturn($object->reveal());

        $uploader = $this->prophesize(StreamableUploader::class);
        $uploader->upload()->shouldBeCalled();
        $uploader->getResumeUri()->willReturn('https://resume-uri/');

        $this->bucket->getStreamableUploader(Argument::any(), Argument::withEntry('ifGenerationMatch', 0))
            ->willReturn($uploader->reveal());

        $fp = fopen('gs://my_bucket/new_file.txt', 'xb');
        $this->assertIsResource($fp);
        fwrite($fp, "some data");
        fclose($fp);
    }

    /**
     * @group storageRead
     */
    public function testFileGetContents()
    {
        $this->mockObjectData("file_get_contents.txt", "some data to read");

        $this->assertEquals('some data to read', file_get_contents('gs://my_bucket/file_get_contents.txt'));
    }

    /**
     * @group storageRead
     */
    public function testReadLines()
    {
        $this->mockObjectData("some_long_file.txt", "line1.\nline2.");

        $fp = fopen('gs://my_bucket/some_long_file.txt', 'r');
        $this->assertEquals("line1.\n", fgets($fp));
        $this->assertEquals("line2.", fgets($fp));
        fclose($fp);
    }

    /**
     * @group storageWrite
     */
    public function testFileWrite()
    {
        $uploader  = $this->prophesize(StreamableUploader::class);
        $uploader->upload()->shouldBeCalled();
        $uploader->getResumeUri()->willReturn('https://resume-uri/');
        $this->bucket->getStreamableUploader("", Argument::type('array'))->willReturn($uploader->reveal());

        $fp = fopen('gs://my_bucket/output.txt', 'w');
        $this->assertEquals(6, fwrite($fp, "line1."));
        $this->assertEquals(6, fwrite($fp, "line2."));
        fclose($fp);
    }

    /**
     * @group storageWrite
     */
    public function testFilePutContents()
    {
        $uploader  = $this->prophesize(StreamableUploader::class);
        $uploader->upload()->shouldBeCalled();
        $uploader->getResumeUri()->willReturn('https://resume-uri/');
        $this->bucket->getStreamableUploader("", Argument::type('array'))->willReturn($uploader->reveal());

        file_put_contents('gs://my_bucket/file_put_contents.txt', 'Some data.');
    }

    /**
     * @group storageSeek
     */
    public function testSeekOnWritableStream()
    {
        $uploader  = $this->prophesize(StreamableUploader::class);
        $this->bucket->getStreamableUploader("", Argument::type('array'))->willReturn($uploader->reveal());

        $fp = fopen('gs://my_bucket/output.txt', 'w');
        $this->assertEquals(-1, fseek($fp, 100));
        fclose($fp);
    }

    /**
     * @group storageSeek
     */
    public function testSeekOnReadableStream()
    {
        $this->mockObjectData("some_long_file.txt", "line1.\nline2.");
        $fp = fopen('gs://my_bucket/some_long_file.txt', 'r');
        $this->assertEquals(-1, fseek($fp, 100));
        fclose($fp);
    }

    /**
     * @group storageInfo
     */
    public function testFstat()
    {
        $this->mockObjectData("some_long_file.txt", "line1.\nline2.");
        $fp = fopen('gs://my_bucket/some_long_file.txt', 'r');
        $stat = fstat($fp);
        $this->assertEquals(33206, $stat['mode']);
        fclose($fp);
    }

    /**
     * @group storageInfo
     */
    public function testStat()
    {
        $object = $this->prophesize(StorageObject::class);
        $object->info()->willReturn([
            'size' => 1234,
            'updated' => '2017-01-19T19:31:35.833Z',
            'timeCreated' => '2017-01-19T19:31:35.833Z'
        ]);
        $this->bucket->objects(Argument::allOf(
            Argument::withEntry('prefix', 'some_long_file.txt/'),
            Argument::withEntry('resultLimit', 1),
            Argument::withEntry('fields', Argument::any())
        ))->willReturn(new \ArrayIterator());

        $this->bucket->object('some_long_file.txt')
            ->shouldBeCalled()
            ->willReturn($object->reveal());

        $this->bucket->isWritable()->willReturn(true);

        $stat = stat('gs://my_bucket/some_long_file.txt');
        $this->assertEquals(33206, $stat['mode']);
    }

    /**
     * @group storageInfo
     */
    public function testStatBypassesPermissionCheck()
    {
        $object = $this->prophesize(StorageObject::class);
        $object->info()->willReturn([
            'size' => 1234,
            'updated' => '2017-01-19T19:31:35.833Z',
            'timeCreated' => '2017-01-19T19:31:35.833Z'
        ]);

        $dirObject = $this->prophesize(StorageObject::class);
        $dirObject->info()->willReturn([
            'size' => 0,
            'updated' => '2017-01-19T19:31:35.833Z',
            'timeCreated' => '2017-01-19T19:31:35.833Z'
        ]);

        $this->bucket->objects(Argument::allOf(
            Argument::withEntry('prefix', 'some_file.txt/'),
            Argument::withEntry('resultLimit', 1),
            Argument::withEntry('fields', Argument::any())
        ))->willReturn(new \ArrayIterator());

        $this->bucket->objects(Argument::allOf(
            Argument::withEntry('prefix', 'some_dir/'),
            Argument::withEntry('resultLimit', 1),
            Argument::withEntry('fields', Argument::any())
        ))->willReturn(new \ArrayIterator([$dirObject->reveal()]));

        $this->bucket->object('some_file.txt')
            ->shouldBeCalled()
            ->willReturn($object->reveal());

        // We DO NOT EXPECT isWritable to be called.
        $this->bucket->isWritable()->shouldNotBeCalled();

        stream_context_set_default([
            'gs' => ['stat_permission_check' => false]
        ]);

        $stat = stat('gs://my_bucket/some_file.txt');
        $this->assertEquals(33206, $stat['mode']);

        $statDir = stat('gs://my_bucket/some_dir/');
        $this->assertEquals(16895, $statDir['mode']);
    }

    public function testStatOnNonExistentFile()
    {
        set_error_handler(static function (int $errno, string $errstr): never {
            throw new Exception($errstr, $errno);
        }, E_WARNING);
        try {
            $this->expectException(Exception::class);

            $object = $this->prophesize(StorageObject::class);
            $object->info()->willThrow(NotFoundException::class);
            $this->bucket->object('non-existent/file.txt')
                ->shouldBeCalled()
                ->willReturn($object->reveal());
            $this->bucket->objects(Argument::allOf(
                Argument::withEntry('prefix', 'non-existent/file.txt/'),
                Argument::withEntry('resultLimit', 1),
                Argument::withEntry('fields', Argument::any())
            ))->shouldBeCalled()->willReturn(new \ArrayIterator());

            stat('gs://my_bucket/non-existent/file.txt');
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @group storageDelete
     */
    public function testUnlink()
    {
        $obj = $this->prophesize(StorageObject::class);
        $obj->delete()->willReturn(true)->shouldBeCalled();
        $this->bucket->object('some_long_file.txt')->willReturn($obj->reveal());
        $this->assertTrue(unlink('gs://my_bucket/some_long_file.txt'));
    }

    /**
     * @group storageDelete
     */
    public function testUnlinkOnNonExistentFile()
    {
        $obj = $this->prophesize(StorageObject::class);
        $obj->delete()->willThrow(NotFoundException::class);
        $this->bucket->object('some_long_file.txt')->willReturn($obj->reveal());
        $this->assertFalse(unlink('gs://my_bucket/some_long_file.txt'));
    }

    /**
     * @group storageDirectory
     */
    public function testMkdir()
    {
        $this->mockBucketInfoUbl(false);
        $this->bucket->upload('', ['name' => 'foo/bar/', 'predefinedAcl' => 'projectPrivate'])->shouldBeCalled();
        $this->assertTrue(mkdir('gs://my_bucket/foo/bar'));
    }

    /**
     * @group storageDirectory
     */
    public function testMkdirWithUbl()
    {
        $this->mockBucketInfoUbl(true);
        $this->bucket->upload('', ['name' => 'foo/bar/'])->shouldBeCalled();
        $this->assertTrue(mkdir('gs://my_bucket/foo/bar'));
    }

    /**
     * @group storageDirectory
     */
    public function testMkdirProjectPrivate()
    {
        $this->mockBucketInfoUbl(false);
        $this->bucket->upload('', ['name' => 'foo/bar/', 'predefinedAcl' => 'projectPrivate'])->shouldBeCalled();
        $this->assertTrue(mkdir('gs://my_bucket/foo/bar', 0740));
    }

    /**
     * @group storageDirectory
     */
    public function testMkdirPrivate()
    {
        $this->mockBucketInfoUbl(false);
        $this->bucket->upload('', ['name' => 'foo/bar/', 'predefinedAcl' => 'private'])->shouldBeCalled();
        $this->assertTrue(mkdir('gs://my_bucket/foo/bar', 0700));
    }

    /**
     * @group storageDirectory
     */
    public function testMkdirOnBadDirectory()
    {
        $this->mockBucketInfoUbl(false);
        $this->bucket->upload('', ['name' => 'foo/bar/', 'predefinedAcl' => 'projectPrivate'])
            ->willThrow(NotFoundException::class);
        $this->assertFalse(mkdir('gs://my_bucket/foo/bar'));
    }

    /**
     * @group storageDirectory
     */
    public function testMkDirCreatesBucket()
    {
        $this->bucket->exists()->willReturn(false);
        $this->mockBucketInfoUbl(false);
        $this->client->createBucket('my_bucket', [
            'predefinedAcl' => 'projectPrivate',
            'predefinedDefaultObjectAcl' => 'projectPrivate'
        ])->shouldBeCalledOnce()->willReturn($this->bucket->reveal());
        $this->bucket->upload('', ['name' => 'foo/bar/', 'predefinedAcl' => 'projectPrivate'])->shouldBeCalledOnce();

        $this->assertTrue(mkdir('gs://my_bucket/foo/bar', 0777, true));
    }

    /**
     * @group storageDirectory
     * @dataProvider mkdirModeAclProvider
     */
    public function testMkdirBucketModeNeverGrantsPublicRead(int $mode, string $expectedAcl)
    {
        $this->bucket->exists()->willReturn(false);
        $this->bucket->name()->willReturn('my_bucket');
        $this->client->createBucket('my_bucket', [
            'predefinedAcl' => $expectedAcl,
            'predefinedDefaultObjectAcl' => $expectedAcl,
        ])->shouldBeCalledOnce()->willReturn($this->bucket->reveal());
        $this->bucket->upload(Argument::any(), Argument::any())->shouldNotBeCalled();

        $this->assertTrue(mkdir('gs://my_bucket/', $mode));
    }

    /**
     * @group storageDirectory
     * @dataProvider mkdirModeAclProvider
     */
    public function testMkdirSubdirModeNeverGrantsPublicRead(int $mode, string $expectedAcl)
    {
        $this->mockBucketInfoUbl(false);
        $this->client->createBucket(Argument::any(), Argument::any())->shouldNotBeCalled();
        $this->bucket->upload('', [
            'name' => 'foo/bar/',
            'predefinedAcl' => $expectedAcl,
        ])->shouldBeCalledOnce();

        $this->assertTrue(mkdir('gs://my_bucket/foo/bar', $mode));
    }

    public function mkdirModeAclProvider(): array
    {
        return [
            'default 0777' => [0777, 'projectPrivate'],
            'standard 0755' => [0755, 'projectPrivate'],
            'group writable 0775' => [0775, 'projectPrivate'],
            'group readable 0740' => [0740, 'projectPrivate'],
            'owner only 0700' => [0700, 'private'],
            'world read without group read 0704' => [0704, 'private'],
            'world read only 0004' => [0004, 'private'],
            'zero mode 0000' => [0000, 'private'],
            'negative mode -1' => [-1, 'projectPrivate'],
            'negative mode -33' => [-33, 'private'],
        ];
    }

    /**
     * @group storageDirectory
     * @dataProvider mkdirContextAclProvider
     */
    public function testMkdirRespectsExplicitContextAclOptions(
        string $path,
        int $mode,
        bool $recursive,
        array $contextOptions,
        bool $bucketExists,
        ?array $expectedBucketOptions,
        ?array $expectedUploadOptions,
        ?array $bucketInfoOverride = null
    ) {
        if ($recursive || $expectedBucketOptions !== null || $bucketExists) {
            $this->bucket->exists()->shouldBeCalledOnce()->willReturn($bucketExists);
        } else {
            $this->bucket->exists()->shouldNotBeCalled();
        }

        if ($expectedBucketOptions !== null) {
            $this->bucket->name()->willReturn('my_bucket');
            $this->client->createBucket('my_bucket', $expectedBucketOptions)
                ->shouldBeCalledOnce()
                ->willReturn($this->bucket->reveal());
        } else {
            $this->client->createBucket(Argument::any(), Argument::any())->shouldNotBeCalled();
        }

        if ($expectedUploadOptions !== null) {
            if (isset($contextOptions['predefinedAcl'])) {
                // Explicit per-call predefinedAcl is forwarded directly without an extra info() RPC.
                $this->bucket->info()->shouldNotBeCalled();
            } elseif ($bucketInfoOverride !== null) {
                $this->bucket->info()->shouldBeCalledOnce()->willReturn($bucketInfoOverride);
            } else {
                $this->mockBucketInfoUbl(false);
            }
            $this->bucket->upload('', $expectedUploadOptions)->shouldBeCalledOnce();
        } else {
            $this->bucket->upload(Argument::any(), Argument::any())->shouldNotBeCalled();
        }

        $context = stream_context_create(['gs' => $contextOptions]);
        $this->assertTrue(mkdir($path, $mode, $recursive, $context));
    }

    public function mkdirContextAclProvider(): array
    {
        return [
            'bucket-only predefinedAcl does not widen default object ACL' => [
                'gs://my_bucket',
                0777,
                /* recursive= */ false,
                ['predefinedAcl' => 'publicRead'],
                /* bucketExists= */ false,
                [
                    'predefinedAcl' => 'publicRead',
                    'predefinedDefaultObjectAcl' => 'projectPrivate',
                ],
                null,
            ],
            'bucket-only publicReadWrite is allowed' => [
                'gs://my_bucket/',
                0777,
                /* recursive= */ false,
                ['predefinedAcl' => 'publicReadWrite'],
                /* bucketExists= */ false,
                [
                    'predefinedAcl' => 'publicReadWrite',
                    'predefinedDefaultObjectAcl' => 'projectPrivate',
                ],
                null,
            ],
            'bucket-only predefinedDefaultObjectAcl keeps mode bucket ACL and accepts object-only ACL' => [
                'gs://my_bucket',
                0700,
                /* recursive= */ false,
                ['predefinedDefaultObjectAcl' => 'bucketOwnerFullControl'],
                /* bucketExists= */ false,
                [
                    'predefinedAcl' => 'private',
                    'predefinedDefaultObjectAcl' => 'bucketOwnerFullControl',
                ],
                null,
            ],
            'bucket-only explicit publicRead for both bucket and default object ACLs' => [
                'gs://my_bucket',
                0700,
                /* recursive= */ false,
                [
                    'predefinedAcl' => 'publicRead',
                    'predefinedDefaultObjectAcl' => 'publicRead',
                ],
                /* bucketExists= */ false,
                [
                    'predefinedAcl' => 'publicRead',
                    'predefinedDefaultObjectAcl' => 'publicRead',
                ],
                null,
            ],
            'recursive bucket creation and subdir with explicit publicRead context' => [
                'gs://my_bucket/foo/bar',
                0777,
                /* recursive= */ true,
                [
                    'predefinedAcl' => 'publicRead',
                    'predefinedDefaultObjectAcl' => 'publicRead',
                ],
                /* bucketExists= */ false,
                [
                    'predefinedAcl' => 'publicRead',
                    'predefinedDefaultObjectAcl' => 'publicRead',
                ],
                [
                    'name' => 'foo/bar/',
                    'predefinedAcl' => 'publicRead',
                ],
            ],
            'recursive mkdir on existing bucket skips createBucket and allows object-only ACL' => [
                'gs://my_bucket/foo/bar',
                0777,
                /* recursive= */ true,
                ['predefinedAcl' => 'bucketOwnerFullControl'],
                /* bucketExists= */ true,
                null,
                [
                    'name' => 'foo/bar/',
                    'predefinedAcl' => 'bucketOwnerFullControl',
                ],
            ],
            'non-recursive subdir with explicit publicRead context skips info() and forwards ACL' => [
                'gs://my_bucket/foo/bar',
                0700,
                /* recursive= */ false,
                ['predefinedAcl' => 'publicRead'],
                /* bucketExists= */ false,
                null,
                [
                    'name' => 'foo/bar/',
                    'predefinedAcl' => 'publicRead',
                ],
            ],
            'non-recursive subdir with missing iamConfiguration applies mode-derived ACL' => [
                'gs://my_bucket/foo/bar',
                0777,
                /* recursive= */ false,
                [],
                /* bucketExists= */ false,
                null,
                [
                    'name' => 'foo/bar/',
                    'predefinedAcl' => 'projectPrivate',
                ],
                [],
            ],
            'non-recursive subdir with partial uniformBucketLevelAccess applies mode-derived ACL' => [
                'gs://my_bucket/foo/bar',
                0700,
                /* recursive= */ false,
                [],
                /* bucketExists= */ false,
                null,
                [
                    'name' => 'foo/bar/',
                    'predefinedAcl' => 'private',
                ],
                ['iamConfiguration' => ['uniformBucketLevelAccess' => []]],
            ],
            'null context ACL options fall back to mode-derived ACL' => [
                'gs://my_bucket',
                0700,
                /* recursive= */ false,
                [
                    'predefinedAcl' => null,
                    'predefinedDefaultObjectAcl' => null,
                ],
                /* bucketExists= */ false,
                [
                    'predefinedAcl' => 'private',
                    'predefinedDefaultObjectAcl' => 'private',
                ],
                null,
            ],
            'empty protocol context array falls back to mode-derived ACL' => [
                'gs://my_bucket',
                0777,
                /* recursive= */ false,
                [],
                /* bucketExists= */ false,
                [
                    'predefinedAcl' => 'projectPrivate',
                    'predefinedDefaultObjectAcl' => 'projectPrivate',
                ],
                null,
            ],
        ];
    }

    /**
     * @group storageDirectory
     */
    public function testMkdirExplicitPredefinedAclFailsClosedWhenUploadRejectsLegacyAcl()
    {
        $this->bucket->info()->shouldNotBeCalled();
        $this->bucket->upload('', [
            'name' => 'confidential/',
            'predefinedAcl' => 'private',
        ])->shouldBeCalledOnce()->willThrow(BadRequestException::class);

        $context = stream_context_create([
            'gs' => ['predefinedAcl' => 'private'],
        ]);

        $this->assertFalse(mkdir('gs://my_bucket/confidential', 0700, false, $context));
    }

    /**
     * @group storageDirectory
     */
    public function testMkdirReturnsFalseWhenCreateBucketFails()
    {
        $this->bucket->exists()->willReturn(false);
        $this->bucket->name()->willReturn('my_bucket');
        $this->client->createBucket('my_bucket', [
            'predefinedAcl' => 'projectPrivate',
            'predefinedDefaultObjectAcl' => 'projectPrivate',
        ])->shouldBeCalledOnce()->willThrow(BadRequestException::class);
        $this->bucket->upload(Argument::any(), Argument::any())->shouldNotBeCalled();

        $this->assertFalse(mkdir('gs://my_bucket/foo/bar', 0777, true));
    }

    /**
     * @group storageDirectory
     */
    public function testMkdirContextAclIsScopedToProtocol()
    {
        $customClient = $this->prophesize(StorageClient::class);
        $customBucket = $this->prophesize(Bucket::class);
        $customBucket->info()->shouldBeCalledOnce()->willReturn([
            'iamConfiguration' => ['uniformBucketLevelAccess' => ['enabled' => false]],
        ]);
        $customClient->createBucket(Argument::any(), Argument::any())->shouldNotBeCalled();
        $customBucket->upload('', [
            'name' => 'custom/',
            'predefinedAcl' => 'publicRead',
        ])->shouldBeCalledOnce();
        $customBucket->upload('', [
            'name' => 'isolated/',
            'predefinedAcl' => 'private',
        ])->shouldBeCalledOnce();
        $customClient->bucket('custom_bucket')->willReturn($customBucket->reveal());

        StreamWrapper::register($customClient->reveal(), 'mygs');
        try {
            $customContext = stream_context_create([
                'mygs' => ['predefinedAcl' => 'publicRead'],
            ]);
            $this->assertTrue(mkdir('mygs://custom_bucket/custom', 0700, false, $customContext));

            $gsOnlyContext = stream_context_create([
                'gs' => ['predefinedAcl' => 'publicRead'],
            ]);
            $this->assertTrue(mkdir('mygs://custom_bucket/isolated', 0700, false, $gsOnlyContext));
        } finally {
            StreamWrapper::unregister('mygs');
        }
    }

    /**
     * @group storageDirectory
     */
    public function testMkdirIgnoresGlobalDefaultStreamContextAclOptions()
    {
        $this->bucket->exists()->shouldBeCalledTimes(2)->willReturn(false);
        $this->bucket->name()->willReturn('my_bucket');
        $this->client->createBucket('my_bucket', [
            'predefinedAcl' => 'private',
            'predefinedDefaultObjectAcl' => 'private',
        ])->shouldBeCalledTimes(2)->willReturn($this->bucket->reveal());

        $this->mockBucketInfoUbl(false);
        $this->bucket->upload('', [
            'name' => 'private_dir/',
            'predefinedAcl' => 'private',
        ])->shouldBeCalledOnce();
        $this->bucket->upload('', [
            'name' => 'direct_null_context/',
            'predefinedAcl' => 'private',
        ])->shouldBeCalledOnce();
        $this->bucket->upload('', [
            'name' => 'direct_explicit_context/',
            'predefinedAcl' => 'publicRead',
        ])->shouldBeCalledOnce();

        stream_context_set_default([
            'gs' => [
                'predefinedAcl' => 'publicRead',
                'predefinedDefaultObjectAcl' => 'publicRead',
            ],
        ]);
        try {
            // Default context publicRead must not escalate explicit 0700 bucket or subdir calls.
            $this->assertTrue(mkdir('gs://my_bucket', 0700));
            $this->assertTrue(mkdir('gs://my_bucket/private_dir', 0700));

            // Direct invocation with null context ignores default context; explicit per-call context applies.
            $wrapper = new StreamWrapper();
            $this->assertTrue($wrapper->mkdir('gs://my_bucket/direct_null_context', 0700, 0));

            $wrapper->context = stream_context_create([
                'gs' => ['predefinedAcl' => 'publicRead'],
            ]);
            $this->assertTrue($wrapper->mkdir('gs://my_bucket/direct_explicit_context', 0700, 0));

            // Object-only default context ACL for fopen() must not break mkdir() bucket creation.
            stream_context_set_default([
                'gs' => [
                    'predefinedAcl' => 'bucketOwnerFullControl',
                ],
            ]);
            $this->assertTrue(mkdir('gs://my_bucket', 0700));
        } finally {
            stream_context_set_default([
                'gs' => [
                    'predefinedAcl' => null,
                    'predefinedDefaultObjectAcl' => null,
                ],
            ]);
        }
    }

    /**
     * @group storageWrite
     */
    public function testStreamOpenStripsBucketOnlyAndNullOrReadAclContextOptions()
    {
        $uploader = $this->prophesize(StreamableUploader::class);
        $uploader->upload()->shouldBeCalledTimes(4);
        $uploader->getResumeUri()->willReturn('https://resume-uri/');

        $this->bucket->getStreamableUploader(
            Argument::any(),
            ['predefinedAcl' => 'publicRead', 'name' => 'write_with_acl.txt']
        )->shouldBeCalledOnce()->willReturn($uploader->reveal());
        $this->bucket->getStreamableUploader(
            Argument::any(),
            ['predefinedAcl' => 'publicRead', 'name' => 'append_with_acl.txt']
        )->shouldBeCalledOnce()->willReturn($uploader->reveal());
        $this->bucket->getStreamableUploader(
            Argument::any(),
            ['predefinedAcl' => 'publicRead', 'name' => 'exclusive_with_acl.txt', 'ifGenerationMatch' => 0]
        )->shouldBeCalledOnce()->willReturn($uploader->reveal());
        $this->bucket->getStreamableUploader(
            Argument::any(),
            ['name' => 'write_after_reset.txt']
        )->shouldBeCalledOnce()->willReturn($uploader->reveal());

        $appendObj = $this->prophesize(StorageObject::class);
        $appendObj->info([])->willThrow(NotFoundException::class);
        $this->bucket->object('append_with_acl.txt')->willReturn($appendObj->reveal());

        $exclusiveObj = $this->prophesize(StorageObject::class);
        $exclusiveObj->exists()->willReturn(false);
        $this->bucket->object('exclusive_with_acl.txt')->willReturn($exclusiveObj->reveal());

        $readObj = $this->prophesize(StorageObject::class);
        $readObj->downloadAsStream(['restOptions' => ['stream' => true]])
            ->shouldBeCalledTimes(2)
            ->will(function () {
                $stream = new BufferStream(10);
                $stream->write('hello');
                return $stream;
            });
        $this->bucket->object('read_test.txt')->willReturn($readObj->reveal());

        stream_context_set_default([
            'gs' => [
                'predefinedAcl' => 'publicRead',
                'predefinedDefaultObjectAcl' => 'publicRead',
            ],
        ]);
        try {
            $fp = fopen('gs://my_bucket/write_with_acl.txt', 'w');
            $this->assertIsResource($fp);
            fwrite($fp, 'hello');
            fclose($fp);

            $appendFp = fopen('gs://my_bucket/append_with_acl.txt', 'a');
            $this->assertIsResource($appendFp);
            fwrite($appendFp, 'more');
            fclose($appendFp);

            $exclusiveFp = fopen('gs://my_bucket/exclusive_with_acl.txt', 'x');
            $this->assertIsResource($exclusiveFp);
            fwrite($exclusiveFp, 'new');
            fclose($exclusiveFp);

            foreach (['r', 'rb'] as $readMode) {
                $readFp = fopen('gs://my_bucket/read_test.txt', $readMode);
                $this->assertIsResource($readFp);
                $this->assertSame('hello', fread($readFp, 10));
                fclose($readFp);
            }

            // Clearing default context options via null must not leak `predefinedAcl => null`.
            stream_context_set_default([
                'gs' => [
                    'predefinedAcl' => null,
                    'predefinedDefaultObjectAcl' => null,
                ],
            ]);

            $resetFp = fopen('gs://my_bucket/write_after_reset.txt', 'w');
            $this->assertIsResource($resetFp);
            fwrite($resetFp, 'world');
            fclose($resetFp);
        } finally {
            stream_context_set_default([
                'gs' => [
                    'predefinedAcl' => null,
                    'predefinedDefaultObjectAcl' => null,
                ],
            ]);
        }
    }

    /**
     * @group storageDirectory
     * @dataProvider invalidMkdirContextAclProvider
     */
    public function testMkdirRejectsInvalidContextAclOptions(
        string $path,
        bool $recursive,
        string $optionKey,
        mixed $invalidValue,
        string $expectedMessage,
        bool $expectExistsCheck = false
    ) {
        if ($expectExistsCheck) {
            $this->bucket->exists()->shouldBeCalledOnce()->willReturn(false);
        } else {
            $this->bucket->exists()->shouldNotBeCalled();
        }
        $this->bucket->info()->shouldNotBeCalled();
        $this->client->createBucket(Argument::any(), Argument::any())->shouldNotBeCalled();
        $this->bucket->upload(Argument::any(), Argument::any())->shouldNotBeCalled();

        $context = stream_context_create([
            'gs' => [$optionKey => $invalidValue],
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        mkdir($path, 0777, $recursive, $context);
    }

    public function invalidMkdirContextAclProvider(): array
    {
        $bucketAllowed = 'authenticatedRead, private, projectPrivate, publicRead, publicReadWrite';
        $objectAllowed = 'authenticatedRead, bucketOwnerFullControl, bucketOwnerRead, private, projectPrivate, '
            . 'publicRead';
        $sharedAllowed = 'authenticatedRead, private, projectPrivate, publicRead';

        return [
            'empty predefinedAcl' => [
                'gs://my_bucket/foo/bar',
                false,
                'predefinedAcl',
                '',
                'Stream context option "predefinedAcl" must be a non-empty string.',
            ],
            'whitespace predefinedAcl' => [
                'gs://my_bucket/foo/bar',
                false,
                'predefinedAcl',
                '   ',
                'Invalid stream context option "predefinedAcl". Supported values are: ' . $objectAllowed . '.',
            ],
            'padded predefinedAcl' => [
                'gs://my_bucket',
                false,
                'predefinedAcl',
                ' authenticatedRead ',
                'Invalid stream context option "predefinedAcl". Supported values are: ' . $bucketAllowed . '.',
            ],
            'control chars in predefinedAcl' => [
                'gs://my_bucket',
                false,
                'predefinedAcl',
                "\0publicRead\r\n",
                'Invalid stream context option "predefinedAcl". Supported values are: ' . $bucketAllowed . '.',
            ],
            'case-mismatched predefinedAcl' => [
                'gs://my_bucket',
                false,
                'predefinedAcl',
                'PublicRead',
                'Invalid stream context option "predefinedAcl". Supported values are: ' . $bucketAllowed . '.',
            ],
            'int predefinedAcl' => [
                'gs://my_bucket/foo/bar',
                false,
                'predefinedAcl',
                123,
                'Stream context option "predefinedAcl" must be a non-empty string.',
            ],
            'bool predefinedAcl' => [
                'gs://my_bucket/foo/bar',
                false,
                'predefinedAcl',
                false,
                'Stream context option "predefinedAcl" must be a non-empty string.',
            ],
            'array predefinedAcl' => [
                'gs://my_bucket/foo/bar',
                false,
                'predefinedAcl',
                ['publicRead'],
                'Stream context option "predefinedAcl" must be a non-empty string.',
            ],
            'publicReadWrite rejected on recursive mkdir before creating bucket' => [
                'gs://my_bucket/foo/bar',
                true,
                'predefinedAcl',
                'publicReadWrite',
                'Invalid stream context option "predefinedAcl". Supported values are: ' . $objectAllowed . '.',
            ],
            'publicReadWrite rejected on subdir mkdir' => [
                'gs://my_bucket/foo/bar',
                false,
                'predefinedAcl',
                'publicReadWrite',
                'Invalid stream context option "predefinedAcl". Supported values are: ' . $objectAllowed . '.',
            ],
            'bucketOwnerFullControl rejected on bucket-only mkdir' => [
                'gs://my_bucket',
                false,
                'predefinedAcl',
                'bucketOwnerFullControl',
                'Invalid stream context option "predefinedAcl". Supported values are: ' . $bucketAllowed . '.',
            ],
            'bucketOwnerFullControl rejected on recursive mkdir creating new bucket lists intersection' => [
                'gs://my_bucket/foo/bar',
                true,
                'predefinedAcl',
                'bucketOwnerFullControl',
                'Invalid stream context option "predefinedAcl". Supported values are: ' . $sharedAllowed . '.',
                true,
            ],
            'publicReadWrite rejected for predefinedDefaultObjectAcl on bucket' => [
                'gs://my_bucket',
                false,
                'predefinedDefaultObjectAcl',
                'publicReadWrite',
                'Invalid stream context option "predefinedDefaultObjectAcl". Supported values are: '
                    . $objectAllowed . '.',
            ],
            'publicReadWrite rejected for predefinedDefaultObjectAcl on non-recursive subdir' => [
                'gs://my_bucket/foo/bar',
                false,
                'predefinedDefaultObjectAcl',
                'publicReadWrite',
                'Invalid stream context option "predefinedDefaultObjectAcl". Supported values are: '
                    . $objectAllowed . '.',
            ],
            'empty predefinedDefaultObjectAcl' => [
                'gs://my_bucket',
                false,
                'predefinedDefaultObjectAcl',
                '',
                'Stream context option "predefinedDefaultObjectAcl" must be a non-empty string.',
            ],
            'array predefinedDefaultObjectAcl' => [
                'gs://my_bucket',
                false,
                'predefinedDefaultObjectAcl',
                ['publicRead'],
                'Stream context option "predefinedDefaultObjectAcl" must be a non-empty string.',
            ],
        ];
    }

    /**
     * @group storageDirectory
     */
    public function testRmdir()
    {
        $obj = $this->prophesize(StorageObject::class);
        $obj->delete()->willReturn(true)->shouldBeCalled();
        $this->bucket->object('foo/bar/')->willReturn($obj->reveal());
        $this->assertTrue(rmdir('gs://my_bucket/foo/bar'));
    }

    /**
     * @group storageDirectory
     */
    public function testRmdirOnBadDirectory()
    {
        $obj = $this->prophesize(StorageObject::class);
        $obj->delete()->willThrow(NotFoundException::class);
        $this->bucket->object('foo/bar/')->willReturn($obj->reveal());
        $this->assertFalse(rmdir('gs://my_bucket/foo/bar'));
    }

    /**
     * @group storageDirectory
     */
    public function testDirectoryListing()
    {
        $this->mockDirectoryListing('foo', ['foo/file1.txt', 'foo/file2.txt', 'foo/file3.txt', 'foo/file4.txt']);
        $fd = opendir('gs://my_bucket/foo/');
        $this->assertEquals('file1.txt', readdir($fd));
        $this->assertEquals('file2.txt', readdir($fd));
        $this->assertEquals('file3.txt', readdir($fd));
        rewinddir($fd);
        $this->assertEquals('file1.txt', readdir($fd));
        closedir($fd);
    }

    /**
     * @group storageDirectory
     */
    public function testRootDirectoryListing()
    {
        $this->mockDirectoryListing('', ['dir/subdir/file', 'file1', 'file2', 'file2/'], false);
        $fd = opendir('gs://my_bucket/');
        $this->assertEquals('dir', readdir($fd));
        $this->assertEquals('file1', readdir($fd));
        $this->assertEquals('file2', readdir($fd));
        rewinddir($fd);
        $this->assertEquals('dir', readdir($fd));
        closedir($fd);
    }

    /**
     * @group storageDirectory
     */
    public function testDirectoryListingViaScan()
    {
        $files = ['foo/file1.txt', 'foo/file2.txt', 'foo/file3.txt', 'foo/file4.txt'];
        $expected = ['file1.txt', 'file2.txt', 'file3.txt', 'file4.txt'];
        $this->mockDirectoryListing('foo', $files);
        $this->assertEquals($expected, scandir('gs://my_bucket/foo/'));
    }

    /**
     * @group storageDirectory
     */
    public function testRootDirectoryListingViaScan()
    {
        $files = ['file1', 'file2', 'file2/', 'dir/subdir/file'];
        $expected = ['dir', 'file1', 'file2'];
        $this->mockDirectoryListing('', $files, false);
        $this->assertEquals($expected, scandir('gs://my_bucket'));
        $this->assertEquals($expected, scandir('gs://my_bucket/'));
    }

    public function testRenameFile()
    {
        $object = $this->prophesize(StorageObject::class);
        $object->name()->willReturn('foo.txt');
        $object->rename('new_location/foo.txt', ['destinationBucket' => 'my_bucket'])->shouldBeCalled();
        $this->mockDirectoryListing('foo.txt', [$object->reveal()], false);

        $this->assertTrue(rename('gs://my_bucket/foo.txt', 'gs://my_bucket/new_location/foo.txt'));
    }

    public function testRenameToDifferentBucket()
    {
        $object = $this->prophesize(StorageObject::class);
        $object->name()->willReturn('foo.txt');
        $object->rename('bar/foo.txt', ['destinationBucket' => 'another_bucket'])->shouldBeCalled();
        $this->mockDirectoryListing('foo.txt', [$object->reveal()], false);

        $this->assertTrue(rename('gs://my_bucket/foo.txt', 'gs://another_bucket/bar/foo.txt'));
    }

    public function testRenameDirectory()
    {
        $object1 = $this->prophesize(StorageObject::class);
        $object1->name()->willReturn('foo/bar1.txt');
        $object1->rename('nested/folder/bar1.txt', ['destinationBucket' => 'another_bucket'])->shouldBeCalled();

        $object2 = $this->prophesize(StorageObject::class);
        $object2->name()->willReturn('foo/bar2.txt');
        $object2->rename('nested/folder/bar2.txt', ['destinationBucket' => 'another_bucket'])->shouldBeCalled();

        $object3 = $this->prophesize(StorageObject::class);
        $object3->name()->willReturn('foo/asdf/bar.txt');
        $object3->rename('nested/folder/asdf/bar.txt', ['destinationBucket' => 'another_bucket'])->shouldBeCalled();

        $this->mockDirectoryListing('foo', [
            $object1->reveal(),
            $object2->reveal(),
            $object3->reveal()
        ], false);

        $this->assertTrue(rename('gs://my_bucket/foo', 'gs://another_bucket/nested/folder'));
    }

    /**
     * @dataProvider renamePathMatchingProvider
     */
    public function testRenamePathMatching(
        string $from,
        string $to,
        string $expectedPrefix,
        string $expectedDestinationBucket,
        array $objectRenames
    ) {
        $objects = [];
        foreach ($objectRenames as [$oldName, $newPath]) {
            $object = $this->prophesize(StorageObject::class);
            $object->name()->willReturn($oldName);
            if ($newPath === null) {
                $object->rename(Argument::any(), Argument::any())->shouldNotBeCalled();
            } else {
                $object->rename($newPath, ['destinationBucket' => $expectedDestinationBucket])
                    ->shouldBeCalledOnce();
            }
            $objects[] = $object->reveal();
        }

        $this->mockDirectoryListing($expectedPrefix, $objects, false);

        $this->assertTrue(rename($from, $to));
    }

    public function renamePathMatchingProvider()
    {
        return [
            'exact object name' => [
                'gs://my_bucket/dir/item',
                'gs://my_bucket/dir/item_renamed',
                'dir/item',
                'my_bucket',
                [
                    ['dir/item', 'dir/item_renamed'],
                    ['dir/item_extra', null],
                ],
            ],
            'directory boundary and leading prefix' => [
                'gs://my_bucket/foo',
                'gs://my_bucket/bar',
                'foo',
                'my_bucket',
                [
                    ['foo/sub/foo.txt', 'bar/sub/foo.txt'],
                    ['foo/sub/foo/file.txt', 'bar/sub/foo/file.txt'],
                    ['foo_other/file.txt', null],
                    ['foo2', null],
                ],
            ],
            'same-bucket normalized directory no-op' => [
                'gs://my_bucket/dir',
                'gs://my_bucket/dir/',
                'dir',
                'my_bucket',
                [
                    ['dir/file.txt', null],
                ],
            ],
            'same-bucket identical object path no-op' => [
                'gs://my_bucket/dir/item',
                'gs://my_bucket/dir/item',
                'dir/item',
                'my_bucket',
                [
                    ['dir/item', null],
                ],
            ],
            'cross-bucket identical object path' => [
                'gs://my_bucket/dir/item',
                'gs://another_bucket/dir/item',
                'dir/item',
                'another_bucket',
                [
                    ['dir/item', 'dir/item'],
                ],
            ],
            'multiple leading slashes on destination' => [
                'gs://my_bucket/dir/item',
                'gs://my_bucket//dir/item_renamed',
                'dir/item',
                'my_bucket',
                [
                    ['dir/item', 'dir/item_renamed'],
                ],
            ],
            'trailing slash on source directory' => [
                'gs://my_bucket/dir/',
                'gs://my_bucket/newdir',
                'dir/',
                'my_bucket',
                [
                    ['dir/', 'newdir/'],
                    ['dir/file.txt', 'newdir/file.txt'],
                ],
            ],
            'trailing slash on destination directory' => [
                'gs://my_bucket/dir',
                'gs://my_bucket/newdir/',
                'dir',
                'my_bucket',
                [
                    ['dir/file2.txt', 'newdir/file2.txt'],
                ],
            ],
            'bucket root to prefix' => [
                'gs://my_bucket',
                'gs://another_bucket/archive',
                '',
                'another_bucket',
                [
                    ['foo.txt', 'archive/foo.txt'],
                ],
            ],
        ];
    }

    public function testCanSpecifyChunkSizeViaContext()
    {

        $uploader  = $this->prophesize(StreamableUploader::class);
        $upload = $uploader->upload(5)->willReturn(array())->shouldBeCalled();
        $uploader->upload()->shouldBeCalled();
        $uploader->getResumeUri()->willReturn('https://resume-uri/');
        $this->bucket->getStreamableUploader("", Argument::type('array'))->willReturn($uploader->reveal());

        $context = stream_context_create(array(
            'gs' => array(
                'chunkSize' => 5
            )
        ));
        $fp = fopen('gs://my_bucket/existing_file.txt', 'w', false, $context);
        $this->assertEquals(9, fwrite($fp, "123456789"));
        fclose($fp);
    }

    /**
     * @group storageWrite
     * @dataProvider appendComposeOptionsProvider
     */
    public function testAppendForwardsContextOptionsToCompose(
        ?array $contextOptions,
        array $objectInfo,
        int $expectedInfoCalls,
        array $expectedInfoOptions,
        array $expectedDeleteOptions,
        array $expectedTailUploadOptions,
        array $expectedComposeOptions
    ) {
        $object = $this->prophesize(StorageObject::class);
        $object->info($expectedInfoOptions)
            ->shouldBeCalledTimes($expectedInfoCalls)
            ->willReturn($objectInfo);
        $this->bucket->object('file.txt')->willReturn($object->reveal());

        $tailObject = $this->prophesize(StorageObject::class);
        $tailObject->delete($expectedDeleteOptions)->shouldBeCalledTimes(1);
        $this->bucket->object('file.txt~')->willReturn($tailObject->reveal());

        $uploader = $this->prophesize(StreamableUploader::class);
        $uploader->getResumeUri()->willReturn('https://resume-uri/');
        $uploader->upload()->shouldBeCalledTimes(1);
        $this->bucket->getStreamableUploader(
            Argument::any(),
            $expectedTailUploadOptions + ['name' => 'file.txt~']
        )->shouldBeCalledTimes(1)->willReturn($uploader->reveal());

        $this->bucket->compose(['file.txt', 'file.txt~'], 'file.txt', $expectedComposeOptions)
            ->shouldBeCalledTimes(1);

        $fp = $contextOptions === null
            ? fopen('gs://my_bucket/file.txt', 'a')
            : fopen('gs://my_bucket/file.txt', 'a', false, stream_context_create(['gs' => $contextOptions]));
        $this->assertEquals(8, fwrite($fp, 'appended'));
        $this->assertTrue(fclose($fp));
    }

    public function appendComposeOptionsProvider()
    {
        $key = base64_encode('example-32-byte-aes256-key-value');
        $hash = base64_encode(hash('SHA256', base64_decode($key), true));

        return [
            'no context options' => [
                null,
                ['size' => 10, 'contentType' => 'text/plain'],
                2,
                [],
                [],
                [],
                ['metadata' => ['contentType' => 'text/plain']],
            ],
            'context options and metadata without contentType' => [
                [
                    'userProject' => 'example-project',
                    'metadata' => ['cacheControl' => 'no-cache'],
                ],
                ['size' => 10, 'contentType' => 'text/plain'],
                2,
                ['userProject' => 'example-project'],
                ['userProject' => 'example-project'],
                [
                    'userProject' => 'example-project',
                    'metadata' => ['cacheControl' => 'no-cache'],
                ],
                [
                    'userProject' => 'example-project',
                    'metadata' => [
                        'cacheControl' => 'no-cache',
                        'contentType' => 'text/plain',
                    ],
                ],
            ],
            'context metadata contentType takes precedence' => [
                [
                    'userProject' => 'example-project',
                    'metadata' => [
                        'contentType' => 'application/json',
                        'cacheControl' => 'no-cache',
                    ],
                ],
                ['size' => 10, 'contentType' => 'text/plain'],
                1,
                ['userProject' => 'example-project'],
                ['userProject' => 'example-project'],
                [
                    'userProject' => 'example-project',
                    'metadata' => [
                        'contentType' => 'application/json',
                        'cacheControl' => 'no-cache',
                    ],
                ],
                [
                    'userProject' => 'example-project',
                    'metadata' => [
                        'contentType' => 'application/json',
                        'cacheControl' => 'no-cache',
                    ],
                ],
            ],
            'encryption, predefinedAcl, and request options forwarded selectively' => [
                [
                    'userProject' => 'example-project',
                    'encryptionKey' => $key,
                    'encryptionKeySHA256' => $hash,
                    'predefinedAcl' => 'private',
                    'restOptions' => ['timeout' => 5],
                    'retries' => 5,
                    'retryStrategy' => 'retry_always',
                ],
                ['size' => 10, 'contentType' => 'text/plain'],
                2,
                [
                    'userProject' => 'example-project',
                    'encryptionKey' => $key,
                    'encryptionKeySHA256' => $hash,
                    'restOptions' => ['timeout' => 5],
                    'retries' => 5,
                    'retryStrategy' => 'retry_always',
                ],
                [
                    'userProject' => 'example-project',
                    'restOptions' => ['timeout' => 5],
                    'retries' => 5,
                    'retryStrategy' => 'retry_always',
                ],
                [
                    'userProject' => 'example-project',
                    'encryptionKey' => $key,
                    'encryptionKeySHA256' => $hash,
                    'predefinedAcl' => 'private',
                    'restOptions' => ['timeout' => 5],
                    'retries' => 5,
                    'retryStrategy' => 'retry_always',
                ],
                [
                    'userProject' => 'example-project',
                    'encryptionKey' => $key,
                    'encryptionKeySHA256' => $hash,
                    'predefinedAcl' => 'private',
                    'restOptions' => ['timeout' => 5],
                    'retries' => 5,
                    'retryStrategy' => 'retry_always',
                    'metadata' => ['contentType' => 'text/plain'],
                ],
            ],
            'top-level kmsKeyName ignored while metadata kmsKeyName promoted' => [
                [
                    'userProject' => 'example-project',
                    'kmsKeyName' => 'projects/p/locations/l/keyRings/kr/cryptoKeys/ignored',
                    'metadata' => [
                        'kmsKeyName' => 'projects/p/locations/l/keyRings/kr/cryptoKeys/k',
                        'cacheControl' => 'no-cache',
                    ],
                ],
                ['size' => 10, 'contentType' => 'text/plain'],
                2,
                ['userProject' => 'example-project'],
                ['userProject' => 'example-project'],
                [
                    'userProject' => 'example-project',
                    'kmsKeyName' => 'projects/p/locations/l/keyRings/kr/cryptoKeys/ignored',
                    'metadata' => [
                        'kmsKeyName' => 'projects/p/locations/l/keyRings/kr/cryptoKeys/k',
                        'cacheControl' => 'no-cache',
                    ],
                ],
                [
                    'userProject' => 'example-project',
                    'kmsKeyName' => 'projects/p/locations/l/keyRings/kr/cryptoKeys/k',
                    'metadata' => [
                        'cacheControl' => 'no-cache',
                        'contentType' => 'text/plain',
                    ],
                ],
            ],
            'top-level retention and contexts moved into metadata '
            . 'while retention and holds stripped from tail upload' => [
                [
                    'userProject' => 'example-project',
                    'retention' => [
                        'mode' => 'Unlocked',
                        'retainUntilTime' => '2030-01-01T00:00:00Z',
                    ],
                    'contexts' => [
                        'custom' => ['env' => ['value' => 'staging']],
                    ],
                    'metadata' => [
                        'temporaryHold' => true,
                        'eventBasedHold' => true,
                    ],
                ],
                ['size' => 10, 'contentType' => 'text/plain'],
                2,
                ['userProject' => 'example-project'],
                ['userProject' => 'example-project'],
                [
                    'userProject' => 'example-project',
                    'contexts' => [
                        'custom' => ['env' => ['value' => 'staging']],
                    ],
                    'metadata' => [],
                ],
                [
                    'userProject' => 'example-project',
                    'metadata' => [
                        'temporaryHold' => true,
                        'eventBasedHold' => true,
                        'retention' => [
                            'mode' => 'Unlocked',
                            'retainUntilTime' => '2030-01-01T00:00:00Z',
                        ],
                        'contexts' => [
                            'custom' => ['env' => ['value' => 'staging']],
                        ],
                        'contentType' => 'text/plain',
                    ],
                ],
            ],
            'top-level retention and contexts take precedence over metadata values' => [
                [
                    'userProject' => 'example-project',
                    'retention' => [
                        'mode' => 'Unlocked',
                        'retainUntilTime' => '2030-01-01T00:00:00Z',
                    ],
                    'contexts' => [
                        'custom' => ['env' => ['value' => 'preferred']],
                    ],
                    'metadata' => [
                        'retention' => [
                            'mode' => 'Locked',
                            'retainUntilTime' => '2031-01-01T00:00:00Z',
                        ],
                        'contexts' => [
                            'custom' => ['env' => ['value' => 'fallback']],
                        ],
                    ],
                ],
                ['size' => 10, 'contentType' => 'text/plain'],
                2,
                ['userProject' => 'example-project'],
                ['userProject' => 'example-project'],
                [
                    'userProject' => 'example-project',
                    'contexts' => [
                        'custom' => ['env' => ['value' => 'preferred']],
                    ],
                    'metadata' => [
                        'contexts' => [
                            'custom' => ['env' => ['value' => 'fallback']],
                        ],
                    ],
                ],
                [
                    'userProject' => 'example-project',
                    'metadata' => [
                        'retention' => [
                            'mode' => 'Unlocked',
                            'retainUntilTime' => '2030-01-01T00:00:00Z',
                        ],
                        'contexts' => [
                            'custom' => ['env' => ['value' => 'preferred']],
                        ],
                        'contentType' => 'text/plain',
                    ],
                ],
            ],
            'disallowed compose keys and preconditions removed before compose' => [
                [
                    'userProject' => 'example-project',
                    'kmsKeyName' => 'projects/p/locations/l/keyRings/kr/cryptoKeys/ignored',
                    'destination' => ['contentType' => 'text/csv'],
                    'destinationBucket' => 'other-bucket',
                    'destinationObject' => 'other.txt',
                    'destinationPredefinedAcl' => 'publicRead',
                    'sourceObjects' => [['name' => 'other-source.txt']],
                    'deleteSourceObjects' => true,
                    'ifGenerationMatch' => 0,
                    'ifGenerationNotMatch' => 1,
                    'ifMetagenerationMatch' => 2,
                    'ifMetagenerationNotMatch' => 3,
                    'chunkSize' => 262144,
                    'metadata' => ['cacheControl' => 'no-cache'],
                ],
                ['size' => 10, 'contentType' => 'text/plain'],
                2,
                ['userProject' => 'example-project'],
                ['userProject' => 'example-project'],
                [
                    'userProject' => 'example-project',
                    'kmsKeyName' => 'projects/p/locations/l/keyRings/kr/cryptoKeys/ignored',
                    'destination' => ['contentType' => 'text/csv'],
                    'destinationBucket' => 'other-bucket',
                    'destinationObject' => 'other.txt',
                    'destinationPredefinedAcl' => 'publicRead',
                    'sourceObjects' => [['name' => 'other-source.txt']],
                    'deleteSourceObjects' => true,
                    'chunkSize' => 262144,
                    'metadata' => ['cacheControl' => 'no-cache'],
                ],
                [
                    'userProject' => 'example-project',
                    'metadata' => [
                        'cacheControl' => 'no-cache',
                        'contentType' => 'text/plain',
                    ],
                ],
            ],
            'missing stored contentType falls back to octet-stream' => [
                ['userProject' => 'example-project'],
                ['size' => 10],
                2,
                ['userProject' => 'example-project'],
                ['userProject' => 'example-project'],
                ['userProject' => 'example-project'],
                [
                    'userProject' => 'example-project',
                    'metadata' => ['contentType' => 'application/octet-stream'],
                ],
            ],
            'empty stored contentType falls back to octet-stream' => [
                ['userProject' => 'example-project'],
                ['size' => 10, 'contentType' => ''],
                2,
                ['userProject' => 'example-project'],
                ['userProject' => 'example-project'],
                ['userProject' => 'example-project'],
                [
                    'userProject' => 'example-project',
                    'metadata' => ['contentType' => 'application/octet-stream'],
                ],
            ],
        ];
    }

    /**
     * @group storageWrite
     */
    public function testAppendOnEmptyObjectPreservesPrimaryUploadPreconditions()
    {
        $contextOptions = [
            'userProject' => 'example-project',
            'ifGenerationMatch' => 0,
        ];

        $object = $this->prophesize(StorageObject::class);
        $object->info(['userProject' => 'example-project'])
            ->shouldBeCalledTimes(1)
            ->willReturn(['size' => 0]);
        $this->bucket->object('file.txt')->willReturn($object->reveal());
        $this->bucket->object('file.txt~')->shouldNotBeCalled();
        $this->bucket->compose(Argument::cetera())->shouldNotBeCalled();

        $uploader = $this->prophesize(StreamableUploader::class);
        $uploader->getResumeUri()->willReturn('https://resume-uri/');
        $uploader->upload()->shouldBeCalledTimes(1);
        $this->bucket->getStreamableUploader(
            Argument::any(),
            $contextOptions + ['name' => 'file.txt']
        )->shouldBeCalledTimes(1)->willReturn($uploader->reveal());

        $fp = fopen(
            'gs://my_bucket/file.txt',
            'a',
            false,
            stream_context_create(['gs' => $contextOptions])
        );
        $this->assertEquals(7, fwrite($fp, 'initial'));
        $this->assertTrue(fclose($fp));
    }

    /**
     * @group storageWrite
     * @dataProvider flushComposeProvider
     */
    public function testFlushForwardsContextOptionsToCompose(
        array $contextOptions,
        int $flushCount,
        int $expectedInfoCalls,
        array $expectedTailUploadOptions,
        array $expectedComposeOptions
    ) {
        if ($expectedInfoCalls > 0) {
            $object = $this->prophesize(StorageObject::class);
            $object->info(['userProject' => 'example-project'])
                ->shouldBeCalledTimes($expectedInfoCalls)
                ->willReturn(['contentType' => 'text/plain']);
            $this->bucket->object('file.txt')->willReturn($object->reveal());
        } else {
            $this->bucket->object('file.txt')->shouldNotBeCalled();
        }

        $tailObject = $this->prophesize(StorageObject::class);
        $tailObject->delete(['userProject' => 'example-project'])->shouldBeCalledTimes(1);
        $this->bucket->object('file.txt~')->willReturn($tailObject->reveal());

        $primaryUploader = $this->prophesize(StreamableUploader::class);
        $primaryUploader->getResumeUri()->willReturn('https://resume-uri-1/');
        $primaryUploader->upload()->shouldBeCalledTimes(1);
        $this->bucket->getStreamableUploader(
            Argument::any(),
            $contextOptions + ['name' => 'file.txt']
        )->shouldBeCalledTimes(1)->willReturn($primaryUploader->reveal());

        $tailUploaders = [];
        for ($i = 0; $i < $flushCount; $i++) {
            $tailUploader = $this->prophesize(StreamableUploader::class);
            if ($i < $flushCount - 1) {
                $tailUploader->getResumeUri()->willReturn('https://resume-uri-tail-' . ($i + 1) . '/');
                $tailUploader->upload()->shouldBeCalledTimes(1);
            }
            $tailUploaders[] = $tailUploader->reveal();
        }

        $this->bucket->getStreamableUploader(
            Argument::any(),
            $expectedTailUploadOptions + ['name' => 'file.txt~']
        )->shouldBeCalledTimes($flushCount)->willReturn(...$tailUploaders);

        $this->bucket->compose(['file.txt', 'file.txt~'], 'file.txt', $expectedComposeOptions)
            ->shouldBeCalledTimes($flushCount - 1);

        $context = stream_context_create([
            'gs' => ['flush' => true] + $contextOptions,
        ]);
        $fp = fopen('gs://my_bucket/file.txt', 'w', false, $context);
        for ($i = 1; $i <= $flushCount; $i++) {
            $this->assertEquals(5, fwrite($fp, 'part' . $i));
            $this->assertTrue(fflush($fp));
        }
        $this->assertTrue(fclose($fp));
    }

    public function flushComposeProvider()
    {
        return [
            'metadata contentType skips object info' => [
                [
                    'userProject' => 'example-project',
                    'ifGenerationMatch' => 0,
                    'metadata' => [
                        'contentType' => 'application/json',
                        'cacheControl' => 'no-cache',
                    ],
                ],
                2,
                0,
                [
                    'userProject' => 'example-project',
                    'metadata' => [
                        'contentType' => 'application/json',
                        'cacheControl' => 'no-cache',
                    ],
                ],
                [
                    'userProject' => 'example-project',
                    'metadata' => [
                        'contentType' => 'application/json',
                        'cacheControl' => 'no-cache',
                    ],
                ],
            ],
            'multiple flushes without metadata contentType reuse object info' => [
                [
                    'userProject' => 'example-project',
                    'ifGenerationMatch' => 0,
                    'metadata' => [
                        'cacheControl' => 'no-cache',
                    ],
                ],
                3,
                1,
                [
                    'userProject' => 'example-project',
                    'metadata' => [
                        'cacheControl' => 'no-cache',
                    ],
                ],
                [
                    'userProject' => 'example-project',
                    'metadata' => [
                        'cacheControl' => 'no-cache',
                        'contentType' => 'text/plain',
                    ],
                ],
            ],
        ];
    }

    private function mockObjectData($file, $data, $bucket = null)
    {
        $bucket = $bucket ?: $this->bucket;
        $stream = new BufferStream(100);
        $stream->write($data);
        $object = $this->prophesize(StorageObject::class);
        $object->downloadAsStream(Argument::any())->willReturn($stream);
        $bucket->object($file)->willReturn($object->reveal());
    }

    private function mockDownloadException($file, $exception)
    {
        $object = $this->prophesize(StorageObject::class);
        $object->downloadAsStream(Argument::any())->willThrow($exception);
        $this->bucket->object($file)->willReturn($object->reveal());
    }

    private function mockDirectoryListing($path, $filesToReturn, $appendSlash = true)
    {
        if ($appendSlash && substr($path, -1) !== '/') {
            $path = $path . '/';
        }

        $that = $this;
        $this->bucket->objects(Argument::withEntry('prefix', $path))
            ->will(function () use ($that, $filesToReturn) {
                return $that->fileListGenerator($filesToReturn);
            });
    }

    private function fileListGenerator($filesToReturn)
    {
        foreach ($filesToReturn as $file) {
            if (is_string($file)) {
                $obj = $this->prophesize(StorageObject::class);
                $obj->name()->willReturn($file);
                yield $obj->reveal();
            } else {
                yield $file;
            }
        }
    }

    private function mockBucketInfoUbl($enabled = false)
    {
        $this->bucket->info()->willReturn([
            'iamConfiguration' => [
                'uniformBucketLevelAccess' => [
                    'enabled' => $enabled
                ]
            ]
        ]);
    }
}
