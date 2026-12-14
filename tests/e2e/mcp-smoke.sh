#!/usr/bin/env bash
set -euo pipefail

site=$1
url=$2/wp-json/appgpt/v1/mcp
php -S "${2#http://}" -t "$site" "$site/index.php" > "$RUNNER_TEMP/appgpt-mcp-server.log" 2>&1 &
server_pid=$!
trap 'kill "$server_pid" 2>/dev/null || true' EXIT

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
wp option update appgpt_mcp_enabled 0 --path="$site"
