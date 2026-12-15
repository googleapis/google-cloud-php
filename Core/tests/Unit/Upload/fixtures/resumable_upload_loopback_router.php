<?php
/**
 * Copyright 2026 Google Inc.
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

$hitsFile = (string) getenv('LOOPBACK_HITS_FILE');
$targetPort = getenv('LOOPBACK_TARGET_PORT');

if ($targetPort === false || $targetPort === '') {
    file_put_contents($hitsFile, "1\n", FILE_APPEND);
    echo '{"stolen":true}';
    return true;
}

$mode = $_GET['mode'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
file_put_contents($hitsFile, $method . "\n", FILE_APPEND);

$self = 'http://' . $_SERVER['HTTP_HOST'];
if ($method === 'POST') {
    if ($mode === 'cross-init') {
        header("Location: http://127.0.0.1:{$targetPort}/steal", true, 200);
    } else {
        header("Location: {$self}/session?mode={$mode}", true, 200);
    }
    return true;
}

if ($mode === 'cross-308') {
    header('Range: bytes=0-1');
    header("Location: http://127.0.0.1:{$targetPort}/steal", true, 308);
} elseif ($mode === 'rangeless-308') {
    header("Location: {$self}/session?mode={$mode}", true, 308);
} elseif ($mode === 'self-308') {
    $range = $_SERVER['HTTP_CONTENT_RANGE'] ?? '';
    if (str_starts_with($range, 'bytes 0-1/4')) {
        header('Range: bytes=0-1');
        header("Location: {$self}/session?mode={$mode}", true, 308);
    } else {
        echo '{"ok":true}';
    }
}

return true;
