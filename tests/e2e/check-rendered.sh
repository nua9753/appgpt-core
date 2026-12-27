#!/usr/bin/env bash
set -euo pipefail

site=$1
export APPGPT_TEST_URL=$2
export APPGPT_BROWSER_TOOLS="$RUNNER_TEMP/appgpt-seo-audit"
npm install --prefix "$APPGPT_BROWSER_TOOLS" jsdom
logo=$(wp media import assets/logo/appgpt-mark-black.png --porcelain --path="$site")
while read -r page; do
  wp eval-file tests/e2e/activate-fixture.php "$page" "$logo" --path="$site"
done < <(node -e 'for (const key of Object.keys(require("./src/Pages/registry.json"))) console.log(key)')
wp eval-file tests/e2e/old-slug.php --path="$site"
php -S "${APPGPT_TEST_URL#http://}" -t "$site" > "$RUNNER_TEMP/appgpt-wordpress-server.log" 2>&1 &
server_pid=$!
trap 'kill "$server_pid" 2>/dev/null || true' EXIT
curl --fail --silent --retry 10 --retry-connrefused --retry-delay 1 "$APPGPT_TEST_URL" > /dev/null
node tests/e2e/site-consistency.mjs
redirect=$(curl --silent --output /dev/null --write-out '%{http_code} %{redirect_url}' "$APPGPT_TEST_URL/retired-article-fixture/")
test "$redirect" = "301 $APPGPT_TEST_URL/published-article-fixture/"
redirect=$(curl --silent --output /dev/null --write-out '%{http_code} %{redirect_url}' "$APPGPT_TEST_URL/claude/")
test "$redirect" = "301 $APPGPT_TEST_URL/ai-models/claude/"

if [ "${APPGPT_SEO_PROVIDER:-}" = yoast ]; then
  npm install --prefix "$APPGPT_BROWSER_TOOLS" playwright lighthouse chrome-launcher
  APPGPT_CHROME="$(command -v google-chrome)" node tests/e2e/audit-page.mjs home
  wp plugin install seo-by-rank-math --activate --path="$site"
  node tests/e2e/site-consistency.mjs
fi
