#!/usr/bin/env bash
# Build installable zips of the theme and plugin into dist/.
set -euo pipefail
cd "$(dirname "$0")/../.."
rm -rf dist && mkdir -p dist
EXCLUDES=( -x '*.DS_Store' -x '*/node_modules/*' -x '*/.git*' )
( cd plugins && zip -qr ../dist/thaven-core.zip thaven-core "${EXCLUDES[@]}" )
( cd themes && zip -qr ../dist/thaven.zip thaven "${EXCLUDES[@]}" )
ls -la dist
