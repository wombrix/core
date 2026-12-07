#!/usr/bin/env bash
set -euo pipefail

version=${1:?Expected version required}
compose_file=${2:-deploy/compose.yaml}
project_dir=$(mktemp -d)
export WOMBRIX_DATA_DIR="$project_dir/data"
export WOMBRIX_PORT=18082
compose=(docker compose --project-name wombrix-smoke --project-directory "$project_dir" -f "$compose_file")
trap '"${compose[@]}" down --remove-orphans; rm -rf "$project_dir"' EXIT
mkdir "$WOMBRIX_DATA_DIR"
"${compose[@]}" config --quiet
"${compose[@]}" up -d --pull never
curl --fail --silent --show-error --retry 20 --retry-connrefused --retry-delay 1 "http://127.0.0.1:$WOMBRIX_PORT/health" |
  jq -e --arg version "$version" '. == {status: "ok", version: $version}'
html=$(curl --fail --silent --show-error "http://127.0.0.1:$WOMBRIX_PORT/")
asset=$(printf '%s\n' "$html" | sed -n 's/.*src="\(\/assets\/[^"]*\.js\)".*/\1/p')
test -n "$asset"
curl --fail --silent --show-error "http://127.0.0.1:$WOMBRIX_PORT$asset" -o /dev/null
