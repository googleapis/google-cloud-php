<?php
/**
 * Copyright 2017 Google Inc.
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

namespace Google\Cloud\Core\Tests\Unit\Batch;

use Google\Cloud\Core\Batch\HandleFailureTrait;
use Google\Cloud\Core\Testing\TestHelpers;
use PHPUnit\Framework\TestCase;

/**
 * @group core
 * @group batch
 */
class HandleFailureTraitTest extends TestCase
{
    private $impl;
    private $testDir;

    public function delTree($dir)
    {
        $files = array_diff(scandir($dir), array('.', '..'));
        foreach ($files as $file) {
            $target = "$dir/$file";
            if (is_link($target) || !is_dir($target)) {
                unlink($target);
            } else {
                $this->delTree($target);
            }
        }
        return rmdir($dir);
    }

    public function setUp(): void
    {
        $this->impl = TestHelpers::impl(HandleFailureTrait::class);
        $this->testDir = sprintf(
            '%s/google-cloud-unit-test-%d',
            sys_get_temp_dir(),
            getmypid()
        );
        @mkdir($this->testDir, 0700);
        @chmod($this->testDir, 0700);
        putenv('GOOGLE_CLOUD_BATCH_DAEMON_FAILURE_DIR');
    }

    public function tearDown(): void
    {
        $this->delTree($this->testDir);
        putenv('GOOGLE_CLOUD_BATCH_DAEMON_FAILURE_DIR');
    }

    public function testInitFailureFileThrowsException()
    {
        if (!function_exists('posix_getuid')) {
            $this->markTestSkipped('Cannot test on Windows');
        }
        if (0 === posix_getuid()) {
            $this->markTestSkipped('Cannot test init failure as root');
        }
        $this->expectException(\RuntimeException::class);

        putenv('GOOGLE_CLOUD_BATCH_DAEMON_FAILURE_DIR=/bad/write/dir');
        $this->impl->call('initFailureFile');
    }

    public function testInitFailureFile()
    {
        $this->impl->call('initFailureFile');
        $this->assertEquals(
            sprintf('%s/batch-daemon-failure', sys_get_temp_dir()),
            $this->impl->___getProperty('baseDir')
        );
        $this->assertEquals(
            sprintf(
                '%s/failed-items-%d',
                $this->impl->___getProperty('baseDir'),
                getmypid()
            ),
            $this->impl->___getProperty('failureFile')
        );
        putenv('GOOGLE_CLOUD_BATCH_DAEMON_FAILURE_DIR=' . $this->testDir);
        $this->impl->call('initFailureFile');
        $this->assertEquals($this->testDir, $this->impl->___getProperty('baseDir'));
        $this->assertEquals(
            sprintf(
                '%s/failed-items-%d',
                $this->impl->___getProperty('baseDir'),
                getmypid()
            ),
            $this->impl->___getProperty('failureFile')
        );
    }

    public function testInitFailureFileRejectsSymlinkDirectory()
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $this->markTestSkipped('Cannot test symlinks on Windows');
        }

        $targetDir = $this->testDir . '/target';
        mkdir($targetDir, 0700);
        $symlinkDir = $this->testDir . '/symlink-failure-dir';
        symlink($targetDir, $symlinkDir);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failure directory cannot be a symlink');

        putenv('GOOGLE_CLOUD_BATCH_DAEMON_FAILURE_DIR=' . $symlinkDir);
        $this->impl->call('initFailureFile');
    }

    public function testInitFailureFileRejectsInsecurePermissions()
    {
        if (!function_exists('posix_geteuid')) {
            $this->markTestSkipped('Cannot test POSIX permissions on Windows');
        }

        $insecureDir = $this->testDir . '/world-writable';
        mkdir($insecureDir, 0777);
        chmod($insecureDir, 0777);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failure directory has insecure permissions');

        putenv('GOOGLE_CLOUD_BATCH_DAEMON_FAILURE_DIR=' . $insecureDir);
        $this->impl->call('initFailureFile');
    }

    public function testGetFailedFilesSkipsSymlinks()
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $this->markTestSkipped('Cannot test symlinks on Windows');
        }

        putenv('GOOGLE_CLOUD_BATCH_DAEMON_FAILURE_DIR=' . $this->testDir);
        $this->impl->call('initFailureFile');

        $externalFile = $this->testDir . '/external-payload';
        file_put_contents($externalFile, 'payload');
        symlink($externalFile, $this->testDir . '/failed-items-symlink');

        $this->assertSame([], $this->impl->call('getFailedFiles'));
    }

    /**
     * @dataProvider handleFailureCases
     */
    public function testHandleFailure($key, $item)
    {
        putenv('GOOGLE_CLOUD_BATCH_DAEMON_FAILURE_DIR=' . $this->testDir);
        $this->impl->call('initFailureFile');
        $this->impl->handleFailure($key, $item);
        $files = $this->impl->call('getFailedFiles');
        $this->assertCount(1, $files);
        $fp = fopen($files[0], 'r');
        $unserializedData = [];
        while ($line = fgets($fp)) {
            $unserializedData += unserialize(json_decode($line));
        }
        @fclose($fp);
        $this->assertEquals(
            array($key => $item),
            $unserializedData
        );
    }

    public function handleFailureCases()
    {
        return [
            [1, array('apple', 'orange')],
            [2, array('apple' . PHP_EOL, 'orange')]
        ];
    }
}
