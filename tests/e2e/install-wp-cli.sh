#!/usr/bin/env bash
set -euo pipefail

mkdir -p "$RUNNER_TEMP/appgpt-bin"
cd "$RUNNER_TEMP/appgpt-bin"
curl --fail --silent --show-error --location --retry 5 --retry-all-errors \
  https://github.com/wp-cli/wp-cli/releases/download/v2.12.0/wp-cli-2.12.0.phar --output wp
echo 'ce34ddd838f7351d6759068d09793f26755463b4a4610a5a5c0a97b68220d85c  wp' | sha256sum --check
chmod +x wp
echo "$PWD" >> "$GITHUB_PATH"
