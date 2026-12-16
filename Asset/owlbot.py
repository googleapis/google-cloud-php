# Copyright 2026 Google LLC
#
# Licensed under the Apache License, Version 2.0 (the "License");
# you may not use this file except in compliance with the License.
# You may obtain a copy of the License at
#
#     http://www.apache.org/licenses/LICENSE-2.0
#
# Unless required by applicable law or agreed to in writing, software
# distributed under the License is distributed on an "AS IS" BASIS,
# WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
# See the License for the specific language governing permissions and
# limitations under the License.

"""This script is used to synthesize generated parts of this library."""

import logging
from pathlib import Path
import subprocess

import synthtool as s
from synthtool.languages import php
from synthtool import _tracked_paths

logging.basicConfig(level=logging.DEBUG)

src = Path(f"../{php.STAGING_DIR}/Asset").resolve()
dest = Path().resolve()

# Added so that we can pass copy_excludes in the owlbot_main() call
_tracked_paths.add(src)

orgpolicy_src = src / "orgpolicy-v1/proto/src"
if orgpolicy_src.exists():
    s.move([orgpolicy_src / "Google/Cloud/OrgPolicy"], dest / "src/OrgPolicy", merge=php._merge)
    s.move([orgpolicy_src / "GPBMetadata/Google/Cloud/Orgpolicy"], dest / "metadata/Orgpolicy", merge=php._merge)

php.owlbot_main(src=src, dest=dest)

# fix protobuf bug (b/418528083)
s.replace(
    "src/V*/*.php",
    "\$arr->count\(\)",
    "count($arr)")

# format generated clients
subprocess.run([
    'npm',
    'exec',
    '--yes',
    '--package=@prettier/plugin-php@^0.19',
    '--',
    'prettier',
    '**/Client/*',
    '--write',
    '--parser=php',
    '--single-quote',
    '--print-width=120'])
