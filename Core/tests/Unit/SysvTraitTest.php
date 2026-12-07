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

namespace Google\Cloud\Core\Tests\Unit;

use Google\Cloud\Core\SysvTrait;
use Google\Cloud\Core\Testing\TestHelpers;
use PHPUnit\Framework\TestCase;

/**
 * @group core
 */
class SysvTraitTest extends TestCase
{
    public $impl;

    public function setUp(): void
    {
        $this->impl = TestHelpers::impl(SysvTrait::class);
    }

    public function testGetSysvKey()
    {
        if (!$this->impl->call('isSysvIPCLoaded')) {
            $this->markTestSkipped(
                'SysV IPC extensions are not available, skipped'
            );
        }
        $key1 = $this->impl->call('getSysvKey', [1]);
        $key2 = $this->impl->call('getSysvKey', [2]);
        $this->assertEquals(1, $key2 - $key1);
    }

    public function testGetSysvKeyStaysWithin32BitSignedRange()
    {
        if (!$this->impl->call('isSysvIPCLoaded')) {
            $this->markTestSkipped(
                'SysV IPC extensions are not available, skipped'
            );
        }
        $key = $this->impl->call('getSysvKey', [crc32('projects/my-project/instances/my-instance/databases/my-db')]);
        $this->assertIsInt($key);
        $this->assertGreaterThanOrEqual(-2147483648, $key);
        $this->assertLessThanOrEqual(2147483647, $key);
    }

    public function testIsSysvIPCLoaded()
    {
        $expected = extension_loaded('sysvmsg')
            && extension_loaded('sysvsem')
            && extension_loaded('sysvshm');
        $this->assertEquals($expected, $this->impl->call('isSysvIPCLoaded'));
    }

    public function testGetSysvQueueCreatesPrivateQueue()
    {
        if (!$this->impl->call('isSysvIPCLoaded') || !function_exists('posix_geteuid')) {
            $this->markTestSkipped(
                'SysV IPC and POSIX extensions are required, skipped'
            );
        }
        putenv('GOOGLE_CLOUD_SYSV_ID=Q');
        $key = $this->impl->call('getSysvKey', [99]);
        if (msg_queue_exists($key)) {
            msg_remove_queue(msg_get_queue($key));
        }
        try {
            $queue = $this->impl->call('getSysvQueue', [99]);
            $stat = msg_stat_queue($queue);
            $this->assertSame(posix_geteuid(), $stat['msg_perm.uid']);
            $this->assertSame(0, $stat['msg_perm.mode'] & 0077);
        } finally {
            if (msg_queue_exists($key)) {
                msg_remove_queue(msg_get_queue($key));
            }
            putenv('GOOGLE_CLOUD_SYSV_ID');
        }
    }

    public function testGetSysvQueueRejectsInsecureExistingQueue()
    {
        if (!$this->impl->call('isSysvIPCLoaded') || !function_exists('posix_geteuid')) {
            $this->markTestSkipped(
                'SysV IPC and POSIX extensions are required, skipped'
            );
        }
        putenv('GOOGLE_CLOUD_SYSV_ID=Q');
        $key = $this->impl->call('getSysvKey', [100]);
        if (msg_queue_exists($key)) {
            msg_remove_queue(msg_get_queue($key));
        }
        $queue = msg_get_queue($key, 0666);
        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('SysV message queue has insecure permissions');
            $this->impl->call('getSysvQueue', [100]);
        } finally {
            msg_remove_queue($queue);
            putenv('GOOGLE_CLOUD_SYSV_ID');
        }
    }
}
