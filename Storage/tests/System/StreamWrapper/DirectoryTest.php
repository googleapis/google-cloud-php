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

namespace Google\Cloud\Storage\Tests\System\StreamWrapper;

/**
 * @group storage
 * @group storage-stream-wrapper
 * @group storage-stream-wrapper-directory
 */
class DirectoryTest extends StreamWrapperTestCase
{
    private static $createObjects = [
        'some_folder/1.txt',
        'some_folder/2.txt',
        'some_folder/3.txt',
        'some_folder/nest/3.txt',
        '4.txt',
        'dir/',
        'dir',
        'foo',
        'bar/',
    ];

    /**
     * @beforeClass
     */
    public static function setUpTestFixtures(): void
    {
        parent::setUpTestFixtures();

        // create file in folder
        foreach (self::$createObjects as $name) {
            self::$bucket->upload('somedata', ['name' => $name]);
        }
    }

    /**
     * @afterClass
     */
    public static function tearDownTestFixtures(): void
    {
        foreach (self::$createObjects as $name) {
            self::$bucket->object($name)->delete();
        }

        parent::tearDownTestFixtures();
    }

    public function testMkDir()
    {
        $dir = self::generateUrl('test_directory');
        $this->assertTrue(mkdir($dir));
        $this->assertFileExists($dir . '/');
        $this->assertTrue(is_dir($dir . '/'));
    }

    public function testMkDirWithUbl()
    {
        $bucket = self::createBucket(
            self::$client,
            uniqid(self::TESTING_PREFIX),
            [
                'iamConfiguration' => [
                    'uniformBucketLevelAccess' => [
                        'enabled' => true
                    ]
                ]
            ]
        );

        $dir = self::generateUrl('test_directory', $bucket);
        $this->assertTrue(mkdir($dir));
        $this->assertFileExists($dir . '/');
        $this->assertTrue(is_dir($dir . '/'));
    }

    public function testIsDir()
    {
        $dir = self::generateUrl('test_directory');
        $this->assertTrue(mkdir($dir));
        $this->assertFileExists($dir);
        $this->assertTrue(is_dir($dir));
    }

    public function testRmDir()
    {
        $dir = self::generateUrl('test_directory/');
        $this->assertTrue(rmdir($dir));
        $this->assertFileDoesNotExist($dir . '/');
    }

    public function testMkDirCreatesBucket()
    {
        $newBucket = uniqid(self::TESTING_PREFIX);
        $bucketUrl = "gs://$newBucket/";
        $this->assertTrue(mkdir($bucketUrl, 0700));

        $bucket = self::$client->bucket($newBucket);
        $this->assertTrue($bucket->exists());
        $this->assertTrue(rmdir($bucketUrl));
    }

    public function testMkDirDefaultModeDoesNotGrantPublicAccess()
    {
        $newBucket = uniqid(self::TESTING_PREFIX);
        $bucketUrl = "gs://$newBucket";
        $subDirUrl = "$bucketUrl/test_subdir";
        $bucket = self::$client->bucket($newBucket);

        self::$deletionQueue->add(function () use ($bucket) {
            if ($bucket->exists()) {
                foreach ($bucket->objects() as $object) {
                    $object->delete();
                }
                $bucket->delete();
            }
        });

        $this->assertTrue(mkdir($bucketUrl));
        $this->assertTrue($bucket->exists());

        $bucketInfo = $bucket->reload(['projection' => 'full']);
        $ublEnabled = ($bucketInfo['iamConfiguration']['uniformBucketLevelAccess']['enabled'] ?? false) === true;

        if ($ublEnabled) {
            $policy = $bucket->iam()->policy();
            $this->assertArrayHasKey('etag', $policy, 'Expected bucket IAM policy metadata.');
            foreach ($policy['bindings'] ?? [] as $binding) {
                $members = $binding['members'] ?? [];
                $this->assertNotContains('allUsers', $members, 'Bucket IAM must not grant allUsers.');
                $this->assertNotContains(
                    'allAuthenticatedUsers',
                    $members,
                    'Bucket IAM must not grant allAuthenticatedUsers.'
                );
            }
        } else {
            foreach (['acl', 'defaultObjectAcl'] as $aclField) {
                $this->assertAclEntriesAreNotPublic($bucketInfo[$aclField] ?? [], "bucket $aclField");
            }
        }

        $this->assertTrue(mkdir($subDirUrl));
        $this->assertTrue(is_dir($subDirUrl . '/'));

        if (!$ublEnabled) {
            $objectInfo = $bucket->object('test_subdir/')->reload(['projection' => 'full']);
            $this->assertAclEntriesAreNotPublic($objectInfo['acl'] ?? [], 'directory object acl');
        }
    }

    private function assertAclEntriesAreNotPublic(array $entries, string $label): void
    {
        $this->assertNotEmpty($entries, "Expected non-empty $label.");
        $entities = array_column($entries, 'entity');
        $this->assertCount(count($entries), $entities, "Missing entity in $label.");
        $this->assertNotContains('allUsers', $entities, "Unexpected allUsers grant in $label.");
        $this->assertNotContains(
            'allAuthenticatedUsers',
            $entities,
            "Unexpected allAuthenticatedUsers grant in $label."
        );
    }

    public function testListDirectory()
    {
        $dir = self::generateUrl('some_folder');
        $fd = opendir($dir);
        $this->assertEquals('1.txt', readdir($fd));
        $this->assertEquals('2.txt', readdir($fd));
        rewinddir($fd);
        $this->assertEquals('1.txt', readdir($fd));
        closedir($fd);
    }

    public function testListRootDirectory()
    {
        $expected = [
            '4.txt',
            'bar',
            'dir',
            'foo',
            'some_folder',
        ];
        $actual = [];

        $dir = self::generateUrl('');
        $fd = opendir($dir);

        while (($name = readdir($fd)) !== false) {
            if (in_array($name, $expected)) {
                $actual[] = $name;
            }
        }

        closedir($fd);
        sort($actual);
        $this->assertEquals($expected, $actual);
    }

    public function testScanDirectory()
    {
        $dir = self::generateUrl('some_folder');
        $expected = [
            '1.txt',
            '2.txt',
            '3.txt',
            'nest',
        ];
        $this->assertEquals($expected, scandir($dir));
        $this->assertEquals(array_reverse($expected), scandir($dir, SCANDIR_SORT_DESCENDING));
    }

    public function testScanRootDirectory()
    {
        $expected = [
            '4.txt',
            'bar',
            'dir',
            'foo',
            'some_folder',
        ];

        foreach (['', '/'] as $path) {
            $url = self::generateUrl($path);
            $actual = [];
            foreach (scandir($url) as $name) {
                if (in_array($name, $expected)) {
                    $actual[] = $name;
                }
            }
            sort($actual);
            $this->assertEquals($expected, $actual);
        }
    }
}
