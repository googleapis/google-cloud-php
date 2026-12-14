#!/bin/bash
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

# Generates <DIR>/composer-local.json with local path repositories for shared
# sibling packages (using exact VERSION with --strict, or <major>.100 / 0.<minor>.100).
#
# Usage: configure-local-deps.sh <DIR> [--strict]

set -euo pipefail

DIR="${1:?usage: configure-local-deps.sh <DIR> [--strict]}"
DIR="${DIR%/}"
STRICT="${2:-}"

PACKAGE_DEPENDENCIES=(
    "Auth,google/auth"
    "Gax,google/gax"
    "CommonProtos,google/common-protos"
    "CloudCommonProtos,google/cloud-common-protos"
    "LongRunning,google/longrunning"
    "BigQuery,google/cloud-bigquery"
    "Core,google/cloud-core"
    "Jwt,firebase/php-jwt"
    "Logging,google/cloud-logging"
    "PubSub,google/cloud-pubsub"
    "Storage,google/cloud-storage"
    "ShoppingCommonProtos,google/shopping-common-protos"
    "GeoCommonProtos,google/geo-common-protos"
    "Monitoring,google/cloud-monitoring"
)

REPOS=()
for entry in "${PACKAGE_DEPENDENCIES[@]}"; do
    IFS="," read -r PKG_DIR PKG_NAME <<< "$entry"
    [ "$PKG_DIR" != "$DIR" ] || continue
    VERSION=$(tr -d '[:space:]' < "${PKG_DIR}/VERSION")
    if [ "$STRICT" != "--strict" ]; then
        IFS='.' read -r MAJOR MINOR _ <<< "$VERSION"
        VERSION=$([ "$MAJOR" = "0" ] && echo "0.${MINOR%%-*}.100" || echo "${MAJOR}.100")
    fi
    REPOS+=("\"${PKG_NAME#*/}\":{\"type\":\"path\",\"url\":\"../${PKG_DIR}\",\"options\":{\"versions\":{\"${PKG_NAME}\":\"${VERSION}\"}},\"canonical\":false}")
done

IFS=","
jq --argjson repos "{${REPOS[*]}}" '.repositories = $repos' \
    "${DIR}/composer.json" > "${DIR}/composer-local.json"
