#!/usr/bin/env bash
set -euo pipefail

site=$1
url=$2/wp-json/appgpt/v1/mcp
# The file-write health check makes a loopback request to this same server, so it needs more than one worker.
PHP_CLI_SERVER_WORKERS=4 php -S "${2#http://}" -t "$site" "$(dirname "${BASH_SOURCE[0]}")/router.php" > "$RUNNER_TEMP/appgpt-mcp-server.log" 2>&1 &
server_pid=$!
mu_plugin="$site/wp-content/mu-plugins/appgpt-smoke.php"
theme_dir="$site/wp-content/themes/appgpt-mag"
theme_created=0
finish() {
  kill "$server_pid" 2>/dev/null || true
  rm -f "$mu_plugin" "$mu_plugin.orig" "$theme_dir/appgpt-smoke-link.txt"
  if [ "$theme_created" = 1 ]; then rmdir "$theme_dir" 2>/dev/null || true; fi
  wp option update appgpt_mcp_code_admin 0 --path="$site" >/dev/null 2>&1 || true
  wp option update appgpt_mcp_read_only 0 --path="$site" >/dev/null 2>&1 || true
}
trap finish EXIT

request() {
  curl --silent --show-error --retry 5 --retry-connrefused --retry-delay 1 \
    --header 'Content-Type: application/json' --header 'Accept: application/json, text/event-stream' "$@"
}
test "$(request --output /dev/null --write-out '%{http_code}' --data '{}' "$url")" = 404
wp option update appgpt_mcp_enabled 1 --path="$site"
wp rewrite flush --path="$site"
key=$(wp eval '$users = get_users(["role" => "administrator", "number" => 1]); echo (new AppGPT\Core\Mcp\Auth\ApiKeys())->create("CI", (int) $users[0]->ID, ["read", "content", "seo", "media", "publish"]);' --path="$site")

test "$(request --output /dev/null --write-out '%{http_code}' --data '{}' "$url")" = 401
request --fail --header "Authorization: Bearer $key" --data '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-11-25","capabilities":{},"clientInfo":{"name":"smoke","version":"1"}}}' "$url" |
  jq -e '.result.protocolVersion == "2025-11-25"'
request --fail --header "Authorization: Bearer $key" --data '{"jsonrpc":"2.0","id":2,"method":"tools/list"}' "$url" |
  jq -e '.result.tools | any(.name == "content_create")'
request --fail --header "Authorization: Bearer $key" --data '{"jsonrpc":"2.0","id":3,"method":"tools/call","params":{"name":"content_create","arguments":{"post_type":"page","title":"MCP smoke draft","content":"<p>Smoke fixture</p>","status":"publish","reason":"CI smoke test"}}}' "$url" |
  jq -e '.result.structuredContent.status == "draft"'
request --fail "$2/.well-known/oauth-authorization-server" | jq -e '.code_challenge_methods_supported == ["S256"]'
redirect='{"jsonrpc":"2.0","id":4,"method":"tools/call","params":{"name":"redirect_add","arguments":{"source":"/mcp-smoke-old-path","destination":"/","reason":"Verify a real WordPress redirect"}}}'
confirmation=$(request --fail --header "Authorization: Bearer $key" --data "$redirect" "$url" | jq -er '.result.structuredContent.confirm')
confirmed=$(jq -c --arg confirm "$confirmation" '.params.arguments.confirm = $confirm' <<<"$redirect")
request --fail --header "Authorization: Bearer $key" --data "$confirmed" "$url" |
  jq -e '.result.structuredContent.applied'
test "$(request --output /dev/null --write-out '%{http_code} %{redirect_url}' "$2/mcp-smoke-old-path")" = "301 $2/"
npx --yes @modelcontextprotocol/inspector --cli "$url" --header "Authorization: Bearer $key" --method tools/list >/dev/null

# File tools: lint, symlinks, read-only mode, and automatic rollback after a real PHP fatal error.
tool() {
  request --fail --header "Authorization: Bearer $1" \
    --data "$(jq -cn --arg name "$2" --argjson arguments "$3" '{jsonrpc:"2.0",id:50,method:"tools/call",params:{name:$name,arguments:$arguments}}')" "$url"
}
write_file() {
  local preview token
  preview=$(tool "$1" file_write "$2")
  token=$(jq -er '.result.structuredContent.confirm' <<<"$preview")
  tool "$1" file_write "$(jq -c --arg confirm "$token" '.confirm = $confirm' <<<"$2")"
}
listed() {
  request --fail --header "Authorization: Bearer $1" --data '{"jsonrpc":"2.0","id":51,"method":"tools/list"}' "$url"
}
files_key=$(wp eval '$users = get_users(["role" => "administrator", "number" => 1]); echo (new AppGPT\Core\Mcp\Auth\ApiKeys())->create("CI files", (int) $users[0]->ID, ["read", "files_read", "code_admin"]);' --path="$site")

# With code_admin editing off, file_write is not offered at all.
wp option update appgpt_mcp_code_admin 0 --path="$site"
listed "$files_key" | jq -e '.result.tools | (any(.name == "file_read")) and (all(.name != "file_write"))'
wp option update appgpt_mcp_code_admin 1 --path="$site"
listed "$files_key" | jq -e '.result.tools | any(.name == "file_write")'

mkdir -p "$site/wp-content/mu-plugins"
printf '<?php\n// AppGPT smoke fixture\n' > "$mu_plugin"
cp "$mu_plugin" "$mu_plugin.orig"
path=wp-content/mu-plugins/appgpt-smoke.php
sha=$(tool "$files_key" file_read "$(jq -cn --arg path "$path" '{path:$path}')" | jq -er '.result.structuredContent.sha256')
test "$sha" = "$(sha256sum "$mu_plugin" | cut -d' ' -f1)"

# A syntax error is rejected by php -l and leaves the file untouched.
lint=$(jq -cn --arg path "$path" --arg sha "$sha" '{path:$path,expected_sha256:$sha,content:"<?php function {",reason:"CI lint check"}')
write_file "$files_key" "$lint" | jq -e '.result.structuredContent.error.code == "lint_failed"'
cmp "$mu_plugin" "$mu_plugin.orig"

# Valid syntax that fatals when WordPress loads it: the health check fails and the original is restored.
fatal=$(jq -cn --arg path "$path" --arg sha "$sha" --arg content $'<?php\nappgpt_smoke_undefined_function();\n' '{path:$path,expected_sha256:$sha,content:$content,reason:"CI rollback proof"}')
write_file "$files_key" "$fatal" | jq -e '.result.structuredContent.rolled_back == true and .result.structuredContent.applied == false'
cmp "$mu_plugin" "$mu_plugin.orig"
test "$(request --output /dev/null --write-out '%{http_code}' "$2/")" = 200

# Links that leave the site are refused for reading and writing.
if [ ! -d "$theme_dir" ]; then mkdir "$theme_dir"; theme_created=1; fi
ln -s /etc/hostname "$theme_dir/appgpt-smoke-link.txt"
tool "$files_key" file_read '{"path":"wp-content/themes/appgpt-mag/appgpt-smoke-link.txt"}' | jq -e '.result.isError == true and .result.structuredContent.error.code == "forbidden_path"'
link_write=$(jq -cn --arg sha "$(printf '' | sha256sum | cut -d' ' -f1)" '{path:"wp-content/themes/appgpt-mag/appgpt-smoke-link.txt",expected_sha256:$sha,content:"changed",reason:"CI link check"}')
tool "$files_key" file_write "$link_write" | jq -e '.result.isError == true and .result.structuredContent.error.code == "forbidden"'
test "$(cat /etc/hostname)" != changed

# Read-only mode refuses writes.
wp option update appgpt_mcp_read_only 1 --path="$site"
listed "$files_key" | jq -e '.result.tools | all(.name != "file_write")'
tool "$files_key" file_write "$lint" | jq -e '.result.structuredContent.error.code == "read_only"'
wp option update appgpt_mcp_read_only 0 --path="$site"

rm -f "$mu_plugin" "$mu_plugin.orig" "$theme_dir/appgpt-smoke-link.txt"
wp option update appgpt_mcp_code_admin 0 --path="$site"
wp option update appgpt_mcp_enabled 0 --path="$site"
