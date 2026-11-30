#!/usr/bin/env bash
set -euo pipefail

export APPGPT_UPGRADE_FROM=${1#v}
export APPGPT_UPGRADE_TO=${2#v}
export APPGPT_UPGRADE_WP="$RUNNER_TEMP/appgpt-upgrade-wp"
export APPGPT_UPGRADE_URL="http://$APPGPT_TEST_DB_HOST:$APPGPT_TEST_HTTP_PORT"
export APPGPT_UPGRADE_PASSWORD="$(openssl rand -hex 24)"
echo "::add-mask::$APPGPT_UPGRADE_PASSWORD"
asset="$RUNNER_TEMP/appgpt-core.zip"
curl --fail --silent --show-error --location --retry 5 --retry-all-errors "https://github.com/nua9753/appgpt-core/releases/download/v$APPGPT_UPGRADE_FROM/appgpt-core.zip" -o "$asset"
bash tests/e2e/setup-wordpress.sh "$APPGPT_UPGRADE_WP" "$APPGPT_UPGRADE_URL" upgrade_
if [ "$APPGPT_UPGRADE_FROM" = '1.0.1' ]; then
  # The original package has a Rank Math activation dependency.
  wp plugin install seo-by-rank-math --activate --path="$APPGPT_UPGRADE_WP"
  wp eval 'delete_transient( "_rank_math_activation_redirect" );' --path="$APPGPT_UPGRADE_WP"
fi
wp plugin install "$asset" --activate --path="$APPGPT_UPGRADE_WP"
wp eval-file tests/e2e/update-smoke.php seed --path="$APPGPT_UPGRADE_WP" --user=appgpt_test
php -S "$APPGPT_TEST_DB_HOST:$APPGPT_TEST_HTTP_PORT" -t "$APPGPT_UPGRADE_WP" > "$RUNNER_TEMP/appgpt-upgrade.log" 2>&1 &
server_pid=$!
trap 'kill "$server_pid" 2>/dev/null || true' EXIT
export APPGPT_BROWSER_TOOLS="$RUNNER_TEMP/appgpt-browser-tools"
npm install --prefix "$APPGPT_BROWSER_TOOLS" playwright
"$APPGPT_BROWSER_TOOLS/node_modules/.bin/playwright" install --with-deps chromium
node tests/e2e/update-smoke.mjs
if [ "$APPGPT_UPGRADE_FROM" = '1.0.1' ]; then
  wp plugin deactivate seo-by-rank-math --path="$APPGPT_UPGRADE_WP"
fi
wp eval-file tests/e2e/update-smoke.php verify "$APPGPT_UPGRADE_TO" --path="$APPGPT_UPGRADE_WP" --user=appgpt_test
