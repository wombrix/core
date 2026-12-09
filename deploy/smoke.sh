#!/usr/bin/env bash
set -euo pipefail

version=${1:?Expected version required}
compose_file=${2:-deploy/compose.yaml}
project_dir=$(mktemp -d)
export WOMBRIX_DATA_DIR="$project_dir/data"
export WOMBRIX_PORT=18082
export WOMBRIX_TRUSTED_PROXY=127.0.0.1
compose=(docker compose --project-name wombrix-smoke --project-directory "$project_dir" -f "$compose_file")
cleanup() {
  local result=$?
  if (( result != 0 )); then
    "${compose[@]}" logs --no-color >&2 || true
  fi
  "${compose[@]}" down --remove-orphans || true
  rm -rf "$project_dir"
  return "$result"
}
trap cleanup EXIT
mkdir -p "$WOMBRIX_DATA_DIR/accounts"
"${compose[@]}" config --quiet
"${compose[@]}" up -d --pull never
curl --fail --silent --show-error --retry 20 --retry-all-errors --retry-delay 1 --max-time 5 "http://127.0.0.1:$WOMBRIX_PORT/health" |
  jq -e --arg version "$version" '. == {status: "ok", version: $version}'
test "$(curl --silent --show-error --output /dev/null --write-out '%{http_code}' "http://127.0.0.1:$WOMBRIX_PORT/")" = 403
test "$(curl --silent --show-error --output /dev/null --write-out '%{http_code}' "http://127.0.0.1:$WOMBRIX_PORT/desktop.html")" = 404
html=$("${compose[@]}" exec -T core cat /opt/wombrix/app/desktop.html)
asset=$(printf '%s\n' "$html" | sed -n 's/.*src="\(\/assets\/[^"]*\.js\)".*/\1/p')
test -n "$asset"
curl --fail --silent --show-error "http://127.0.0.1:$WOMBRIX_PORT$asset" -o /dev/null
"${compose[@]}" exec -T core php < deploy/smoke-session.php
