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

# Generates <DIR>/composer-local.json with local path repositories for all
# direct and transitive sibling package dependencies in this monorepo.
#
# Usage:
#     configure-local-deps.sh <DIR> [--strict]
#
# Without --strict, local packages are exposed as <major>.100 (or 0.<minor>.100
# for 0.x) so they satisfy unreleased version bumps while still letting
# --prefer-lowest select older published versions via "canonical": false.
# With --strict, exact versions from <Component>/VERSION are used.

set -euo pipefail

if [ "$#" -lt 1 ] || [ "$#" -gt 2 ]; then
    echo "usage: configure-local-deps.sh <DIR> [--strict]" >&2
    exit 1
fi

DIR="${1%/}"
STRICT="${2:-}"

if [ -n "$STRICT" ] && [ "$STRICT" != "--strict" ]; then
    echo "usage: configure-local-deps.sh <DIR> [--strict]" >&2
    exit 1
fi

if [ ! -f "${DIR}/composer.json" ]; then
    echo "error: ${DIR}/composer.json not found" >&2
    exit 1
fi

declare -A PKG_DIR=()
declare -A PKG_VER=()

while IFS=$'\t' read -r composer_file pkg_name; do
    pkg_dir="${composer_file%/composer.json}"
    [ -n "$pkg_name" ] && [ -f "${pkg_dir}/VERSION" ] || continue
    ver=$(tr -d '[:space:]' < "${pkg_dir}/VERSION")
    if [ "$STRICT" != "--strict" ]; then
        IFS='.' read -r major minor _ <<< "$ver"
        minor="${minor%%-*}"
        if [ "$major" = "0" ]; then
            ver="0.${minor}.100"
        else
            ver="${major}.100"
        fi
    fi
    PKG_DIR["$pkg_name"]="$pkg_dir"
    PKG_VER["$pkg_name"]="$ver"
done < <(jq -r 'input_filename + "\t" + (.name // "")' [A-Z]*/composer.json)

declare -A SEEN=()
QUEUE=("$DIR")
REPOS="{}"

while [ "${#QUEUE[@]}" -gt 0 ]; do
    cur="${QUEUE[0]}"
    QUEUE=("${QUEUE[@]:1}")

    if [ "$cur" = "$DIR" ]; then
        jq_filter='((.require // {}) + (.["require-dev"] // {})) | keys[]'
    else
        jq_filter='(.require // {}) | keys[]'
    fi

    while IFS= read -r dep; do
        [ -n "${PKG_DIR[$dep]:-}" ] || continue
        d="${PKG_DIR[$dep]}"
        [ "$d" != "$DIR" ] || continue
        [ -z "${SEEN[$dep]:-}" ] || continue
        SEEN["$dep"]=1
        v="${PKG_VER[$dep]}"
        echo "Use local package ${d} as ${dep}:${v} in ${DIR}"
        repo_key="${dep#*/}"
        REPOS=$(jq --arg k "$repo_key" --arg url "../${d}" --arg name "$dep" --arg ver "$v" \
            '. + {($k): {"type":"path","url":$url,"options":{"versions":{($name):$ver}},"canonical":false}}' \
            <<< "$REPOS")
        QUEUE+=("$d")
    done < <(jq -r "$jq_filter" "${cur}/composer.json")
done

if [ "$REPOS" = "{}" ]; then
    cp "${DIR}/composer.json" "${DIR}/composer-local.json"
else
    jq --argjson repos "$REPOS" '
        if (.repositories | type) == "array" then
            .repositories += ($repos | to_entries | map(.value))
        else
            .repositories = ((.repositories // {}) + $repos)
        end
    ' "${DIR}/composer.json" > "${DIR}/composer-local.json"
fi
