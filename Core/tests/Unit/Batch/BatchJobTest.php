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

use Google\Cloud\Core\Batch\BatchJob;
use PHPUnit\Framework\TestCase;

/**
 * @group core
 * @group batch
 */
class BatchJobTest extends TestCase
{
    private $items = array();

    public function testDefault()
    {
        $job = new BatchJob('testing', array($this, 'runJob'), 1);
        $this->assertEquals(100, $job->getBatchSize());
        $this->assertEquals(2.0, $job->getCallPeriod());
        $this->assertEquals(1, $job->numWorkers());
        $this->assertNull($job->bootstrapFile());
        $this->assertEquals(1, $job->id());
        $this->assertEquals('testing', $job->identifier());
    }

    public function testCustom()
    {
        $job = new BatchJob(
            'testing',
            array($this, 'runJob'),
            1,
            array(
                'batchSize' => 1000,
                'callPeriod' => 1.0,
                'bootstrapFile' => __FILE__,
                'numWorkers' => 10
            )
        );
        $this->assertEquals(1000, $job->getBatchSize());
        $this->assertEquals(1.0, $job->getCallPeriod());
        $this->assertEquals(10, $job->numWorkers());
        $this->assertEquals(__FILE__, $job->bootstrapFile());
        $this->assertEquals(1, $job->id());
        $this->assertEquals('testing', $job->identifier());
    }

    /**
     * A method that we use for the test.
     */
    public function runJob($items)
    {
        foreach ($items as $item) {
            $this->items[] = strtoupper($item);
        }
        return true;
    }

    public function testIsMsgTooBig()
    {
        $job = new BatchJob('testing', array($this, 'runJob'), 1);
        $this->assertTrue($job->isMsgTooBig(7));
        if (defined('MSG_E2BIG')) {
            $this->assertTrue($job->isMsgTooBig(constant('MSG_E2BIG')));
        }
        if (defined('PCNTL_E2BIG')) {
            $this->assertTrue($job->isMsgTooBig(PCNTL_E2BIG));
        }
        if (defined('SOCKET_E2BIG')) {
            $this->assertTrue($job->isMsgTooBig(SOCKET_E2BIG));
        }
        $this->assertFalse($job->isMsgTooBig(0));
        $this->assertFalse($job->isMsgTooBig(4));
        $this->assertFalse($job->isMsgTooBig(35));
    }

    public function testDrainOversizedMessage()
    {
        if (!extension_loaded('sysvmsg')) {
            $this->markTestSkipped('sysvmsg extension required');
        }
        $key = ftok(__FILE__, 'B');
        $q = msg_get_queue($key);
        while (@msg_receive($q, 0, $t, 8192, $m, false, MSG_IPC_NOWAIT | MSG_NOERROR, $e)) {
        }
        $job = new BatchJob('testing', array($this, 'runJob'), 1);

        // Verify drain on an empty queue returns false.
        $this->assertFalse($job->drainOversizedMessage($q));

        // Queue an oversized item and a subsequent valid item.
        $oversizedMessage = str_repeat('A', 100);
        $nextMessage = 'valid message';
        $this->assertTrue(msg_send($q, 1, $oversizedMessage, true, false));
        $this->assertTrue(msg_send($q, 1, $nextMessage, true, false));

        // Attempting to read with a buffer smaller than the message triggers E2BIG.
        $received = @msg_receive($q, 0, $type, 10, $message, true, MSG_IPC_NOWAIT, $errorcode);
        $this->assertFalse($received);
        $this->assertTrue($job->isMsgTooBig($errorcode));

        // Draining with MSG_NOERROR purges the oversized message and unblocks the queue.
        $this->assertTrue($job->drainOversizedMessage($q));

        // The subsequent message is now at the head of the queue and can be received.
        $receivedNext = @msg_receive($q, 0, $type, 8192, $message, true, MSG_IPC_NOWAIT, $errorcode);
        $this->assertTrue($receivedNext);
        $this->assertSame($nextMessage, $message);

        msg_remove_queue($q);
    }

    private function invokeReadTypeFileMessage(BatchJob $job, $message, &$item): bool
    {
        $method = new \ReflectionMethod(BatchJob::class, 'readTypeFileMessage');
        $args = [$message, &$item];
        return $method->invokeArgs($job, $args);
    }

    public function testReadTypeFileMessageValidFile()
    {
        $job = new BatchJob('testing', array($this, 'runJob'), 1);
        $tempFile = tempnam(sys_get_temp_dir(), 'Item');
        file_put_contents($tempFile, serialize(['foo' => 'bar']));

        $item = null;
        $this->assertTrue($this->invokeReadTypeFileMessage($job, $tempFile, $item));
        $this->assertSame(['foo' => 'bar'], $item);
        $this->assertFileDoesNotExist($tempFile);
    }

    public function testReadTypeFileMessageRejectsInvalidPaths()
    {
        $job = new BatchJob('testing', array($this, 'runJob'), 1);

        // Non-string / empty
        $item = null;
        $this->assertFalse($this->invokeReadTypeFileMessage($job, '', $item));
        $this->assertFalse($this->invokeReadTypeFileMessage($job, 123, $item));

        // File outside sys_get_temp_dir() must not be read or deleted
        $this->assertFalse($this->invokeReadTypeFileMessage($job, __FILE__, $item));
        $this->assertFileExists(__FILE__);

        // File in sys_get_temp_dir() without the 'Item' prefix must not be read or deleted
        $otherFile = tempnam(sys_get_temp_dir(), 'Other');
        file_put_contents($otherFile, serialize('secret'));
        try {
            $this->assertFalse($this->invokeReadTypeFileMessage($job, $otherFile, $item));
            $this->assertFileExists($otherFile);
        } finally {
            @unlink($otherFile);
        }
    }

    public function testReadTypeFileMessageRejectsSymlink()
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $this->markTestSkipped('Cannot test symlinks on Windows');
        }

        $job = new BatchJob('testing', array($this, 'runJob'), 1);
        $targetFile = tempnam(sys_get_temp_dir(), 'Other');
        file_put_contents($targetFile, serialize('secret'));
        $symlinkPath = sys_get_temp_dir() . '/ItemSymlinkTest' . getmypid();
        @unlink($symlinkPath);
        symlink($targetFile, $symlinkPath);

        try {
            $item = null;
            $this->assertFalse($this->invokeReadTypeFileMessage($job, $symlinkPath, $item));
            $this->assertTrue(is_link($symlinkPath));
            $this->assertFileExists($targetFile);
        } finally {
            @unlink($symlinkPath);
            @unlink($targetFile);
        }
    }
}
