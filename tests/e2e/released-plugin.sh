#!/usr/bin/env bash
set -euo pipefail

version=${1#v}
site="$RUNNER_TEMP/appgpt-release-wordpress"
asset="$RUNNER_TEMP/appgpt-core.zip"
curl --fail --silent --show-error --location --retry 5 --retry-all-errors "https://github.com/nua9753/appgpt-core/releases/download/v$version/appgpt-core.zip" -o "$asset"
bash tests/e2e/setup-wordpress.sh "$site" "http://$APPGPT_TEST_DB_HOST" verify_
wp plugin install "$asset" --path="$site"
wp eval-file tests/e2e/released-plugin.php snapshot --path="$site" > "$RUNNER_TEMP/appgpt-before"
wp plugin activate appgpt-core --path="$site"
wp eval-file tests/e2e/released-plugin.php snapshot --path="$site" > "$RUNNER_TEMP/appgpt-after"
diff -u "$RUNNER_TEMP/appgpt-before" "$RUNNER_TEMP/appgpt-after"
echo 'Activation preserved the test site content, metadata and settings.'
# GitHub can take a moment to serve a new release as the latest one.
for attempt in 1 2 3 4 5; do
	if wp eval-file tests/e2e/released-plugin.php current "$version" --path="$site" --context=admin | tee "$RUNNER_TEMP/appgpt-update-check"; then break; fi
	if [ "$attempt" = 5 ]; then exit 1; fi
	sleep 30
done
grep -Fq "The update checker found v$version current on WordPress" "$RUNNER_TEMP/appgpt-update-check"
