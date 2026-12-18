#!/usr/bin/env bash
# Builds the zip WordPress.org receives for a tag (the same git archive the deploy workflow commits to SVN) and
# checks it: version lines agree, no hidden or development files. Usage: bin/build-release.sh 0.7.4 [out dir]
set -euo pipefail
cd "$(dirname "$0")/.."
VERSION=${1:?usage: bin/build-release.sh <version> [out dir]}
OUT=${2:-dist}
TAG="v$VERSION"

git rev-parse -q --verify "refs/tags/$TAG" >/dev/null || { echo "no tag $TAG"; exit 1; }
HEADER_VERSION=$(git show "$TAG:wpzoom-ai-connect.php" | sed -n 's/^ \* Version: *//p')
[ "$HEADER_VERSION" = "$VERSION" ] || { echo "tag $TAG has Version: $HEADER_VERSION"; exit 1; }
CONST_VERSION=$(git show "$TAG:wpzoom-ai-connect.php" | sed -n "s/.*'WPZOOM_AI_CONNECT_VERSION', '\([^']*\)'.*/\1/p")
[ "$CONST_VERSION" = "$VERSION" ] || { echo "tag $TAG has WPZOOM_AI_CONNECT_VERSION $CONST_VERSION"; exit 1; }
STABLE=$(git show "$TAG:readme.txt" | sed -n 's/^Stable tag: *//p' | tr -d '\r')
[ "$STABLE" = "$VERSION" ] || { echo "tag $TAG has Stable tag: $STABLE"; exit 1; }

mkdir -p "$OUT"
ZIP="$OUT/wpzoom-ai-connect-$VERSION.zip"
rm -f "$ZIP"
git archive --format=zip --prefix=wpzoom-ai-connect/ -o "$ZIP" "$TAG"

# Listings go into variables first: `grep -q` closing a pipe early would fail the pipeline under pipefail.
LIST=$(unzip -Z1 "$ZIP")
HIDDEN=$(printf '%s\n' "$LIST" | grep -E '(^|/)\.[^/]' || true)
[ -z "$HIDDEN" ] || { echo "hidden files in the zip:"; echo "$HIDDEN"; exit 1; }
DEV=$(printf '%s\n' "$LIST" | grep -E '^wpzoom-ai-connect/(README\.md|DEVELOPMENT\.md|SECURITY\.md|phpcs\.xml\.dist|bin/|updater/|tests/)' || true)
[ -z "$DEV" ] || { echo "development files in the zip:"; echo "$DEV"; exit 1; }

ls -la "$ZIP"
echo "Unzip it and run: wp plugin check <path>/wpzoom-ai-connect"
