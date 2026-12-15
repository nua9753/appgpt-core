#!/usr/bin/env bash
set -euo pipefail

site=$1
export APPGPT_TEST_URL=$2
export APPGPT_UI_PASSWORD="$(openssl rand -hex 16)"
echo "::add-mask::$APPGPT_UI_PASSWORD"
export APPGPT_BROWSER_TOOLS="$RUNNER_TEMP/appgpt-mcp-ui-tools"
npm install --prefix "$APPGPT_BROWSER_TOOLS" playwright
wp user update appgpt_test --user_pass="$APPGPT_UI_PASSWORD" --path="$site"
wp option update appgpt_mcp_enabled 1 --path="$site"
wp rewrite flush --path="$site"
PHP_CLI_SERVER_WORKERS=4 php -S "${APPGPT_TEST_URL#http://}" -t "$site" "$(dirname "${BASH_SOURCE[0]}")/router.php" > "$RUNNER_TEMP/appgpt-mcp-ui-server.log" 2>&1 &
server_pid=$!
trap 'kill "$server_pid" 2>/dev/null || true; wp option update appgpt_mcp_enabled 0 --path="$site" >/dev/null 2>&1 || true' EXIT
curl --fail --silent --retry 10 --retry-connrefused --retry-delay 1 "$APPGPT_TEST_URL/.well-known/oauth-authorization-server" > /dev/null
APPGPT_CHROME="$(command -v google-chrome)" node tests/e2e/mcp-ui.mjs
