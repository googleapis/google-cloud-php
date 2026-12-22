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

# Generates <DIR>/composer-local.json with local path repositories for
# shared sibling packages (using exact VERSION with --strict, or <major>.100 / 0.<minor>.100).
#
# Usage: configure-local-deps.sh <DIR> [--strict]

set -euo pipefail

DIR="${1:?usage: configure-local-deps.sh <DIR> [--strict]}"
DIR="${DIR%/}"
STRICT="${2:-}"

# Shared sibling packages that other components depend on (directly or transitively).
PACKAGE_DEPENDENCIES=(
    "Auth,google/auth"
    "BigQuery,google/cloud-bigquery"
    "CloudCommonProtos,google/cloud-common-protos"
    "CommonProtos,google/common-protos"
    "Core,google/cloud-core"
    "Gax,google/gax"
    "GeoCommonProtos,google/geo-common-protos"
    "Jwt,firebase/php-jwt"
    "Logging,google/cloud-logging"
    "LongRunning,google/longrunning"
    "Monitoring,google/cloud-monitoring"
    "PubSub,google/cloud-pubsub"
    "ShoppingCommonProtos,google/shopping-common-protos"
    "Storage,google/cloud-storage"
)

REPOS=()
for entry in "${PACKAGE_DEPENDENCIES[@]}"; do
    IFS="," read -r PKG_DIR PKG_NAME <<< "${entry}"
    [ "${PKG_DIR}" = "${DIR}" ] && continue

    read -r VERSION < "${PKG_DIR}/VERSION" || true
    if [ "${STRICT}" != "--strict" ]; then
        IFS='.' read -r MAJOR MINOR _ <<< "${VERSION}"
        if [ "${MAJOR}" = "0" ]; then
            VERSION="0.${MINOR%%-*}.100"
        else
            VERSION="${MAJOR}.100"
        fi
    fi

    REPO_NAME="${PKG_NAME#*/}"
    REPOS+=("\"${REPO_NAME}\":{\"type\":\"path\",\"url\":\"../${PKG_DIR}\",\"options\":{\"versions\":{\"${PKG_NAME}\":\"${VERSION}\"}},\"canonical\":false}")
done

IFS=","
jq --argjson repos "{${REPOS[*]}}" '.repositories = $repos' \
    "${DIR}/composer.json" > "${DIR}/composer-local.json"
