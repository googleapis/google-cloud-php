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

namespace Google\Cloud\Core\Batch;

/**
 * A utility trait for handling failed items.
 *
 * @experimental The experimental flag means that while we believe this method
 *      or class is ready for use, it may change before release in backwards-
 *      incompatible ways. Please use with caution, and test thoroughly when
 *      upgrading.
 */
trait HandleFailureTrait
{
    /**
     * @var string A filename to save the failed items.
     */
    private $failureFile;

    /**
     * @var string Base directory for the failure files.
     */
    private $baseDir;

    /**
     * Determine the failureFile.
     */
    private function initFailureFile()
    {
        $this->baseDir = getenv('GOOGLE_CLOUD_BATCH_DAEMON_FAILURE_DIR');

        if ('false' === $this->baseDir) {
            // setting the file to the string "false" will prevent logging of failed items
            return;
        }

        if ($this->baseDir === false) {
            $this->baseDir = sprintf(
                '%s/batch-daemon-failure',
                sys_get_temp_dir()
            );
        }

        $this->ensureSafeDirectory($this->baseDir);

        // Use getmypid for simplicity.
        $this->failureFile = sprintf(
            '%s/failed-items-%d',
            $this->baseDir,
            getmypid()
        );
    }

    /**
     * Create (if needed) and verify that the failure directory is a real,
     * non-symlink directory owned by the current user with 0700 permissions.
     *
     * @param string $dir
     * @throws \RuntimeException
     */
    private function ensureSafeDirectory(string $dir): void
    {
        clearstatcache(true, $dir);
        if (@mkdir($dir, 0700, true)) {
            @chmod($dir, 0700);
        } else {
            if (is_link($dir)) {
                throw new \RuntimeException(
                    sprintf('Failure directory cannot be a symlink: %s', $dir)
                );
            }
            if (!is_dir($dir)) {
                throw new \RuntimeException(
                    sprintf('Could not create a directory: %s', $dir)
                );
            }
        }

        $stat = @lstat($dir);
        if ($stat === false || ($stat['mode'] & 0170000) !== 0040000) {
            throw new \RuntimeException(
                sprintf('Failure directory is not a regular directory: %s', $dir)
            );
        }

        if (function_exists('posix_geteuid')) {
            if ($stat['uid'] !== posix_geteuid()) {
                throw new \RuntimeException(
                    sprintf('Failure directory is not owned by the current user: %s', $dir)
                );
            }
            if (($stat['mode'] & 0077) !== 0) {
                throw new \RuntimeException(
                    sprintf('Failure directory has insecure permissions (expected 0700): %s', $dir)
                );
            }
        }
    }

    /**
     * Save the items to the failureFile. We silently abandon the items upon
     * failures in this method because there's nothing we can do.
     *
     * @param int $idNum A numeric id for the job.
     * @param array $items Items to save.
     */
    public function handleFailure($idNum, array $items)
    {
        if (!$this->failureFile) {
            $this->initFailureFile();
        }

        if ($this->failureFile) {
            clearstatcache(true, $this->failureFile);
            if (is_link($this->failureFile)) {
                return;
            }
            $fp = @fopen($this->failureFile, 'a');
            if ($fp !== false) {
                @chmod($this->failureFile, 0600);
                @fwrite($fp, json_encode(serialize([$idNum => $items])) . PHP_EOL);
                @fclose($fp);
            }
        }
    }

    /**
     * Get all the filenames for the failure files.
     *
     * @return array Filenames for all the failure files.
     */
    private function getFailedFiles()
    {
        $pattern = sprintf('%s/failed-items-*', $this->baseDir);
        $files = glob($pattern) ?: [];
        $euid = function_exists('posix_geteuid') ? posix_geteuid() : null;

        return array_values(array_filter($files, function (string $file) use ($euid): bool {
            clearstatcache(true, $file);
            $stat = @lstat($file);
            if ($stat === false || ($stat['mode'] & 0170000) !== 0100000) {
                return false;
            }
            if ($euid !== null && $stat['uid'] !== $euid) {
                return false;
            }
            return true;
        }));
    }
}
