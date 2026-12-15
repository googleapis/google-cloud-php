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

file_put_contents($hitsFile, "1\n", FILE_APPEND);

if ($targetPort === false || $targetPort === '') {
    echo '{"stolen":true}';
    return true;
}

$code = (int) ($_GET['code'] ?? 302);
http_response_code($code);
header("Location: http://127.0.0.1:{$targetPort}/stolen?secret=1");
echo "<html>Redirecting to http://127.0.0.1:{$targetPort}/stolen?secret=1</html>";

return true;
