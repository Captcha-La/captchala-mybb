#!/usr/bin/env bash
# CaptchaLa — MyBB plugin build script.
#
# MyBB plugins are FTP-uploaded by the operator into their forum's
# `inc/...` tree. This script produces a ZIP whose top-level layout
# mirrors that destination, so unzipping straight into the MyBB root
# drops every file into its correct place:
#
#     plugins/mybb/release/mybb-<version>.zip
#       └── inc/
#           ├── plugins/
#           │   ├── captchala.php
#           │   └── captchala/
#           │       ├── Bootstrap.php
#           │       ├── Client.php
#           │       ├── QuickReply.php
#           │       ├── Render.php
#           │       ├── Validate.php
#           │       ├── install.sql
#           │       └── vendor/        ← captchala/captchala-php SDK
#           └── languages/
#               └── english/
#                   ├── captchala.lang.php
#                   └── admin/
#                       └── captchala.lang.php
#
# We do *not* delegate to plugins/shared/scripts/build-php.sh because
# that helper assumes a single self-contained source subdirectory; MyBB's
# layout splits language files (inc/languages/) and code (inc/plugins/)
# under the same `inc/` root, and composer's vendor-dir is configured to
# land directly inside the code subtree. Composer runs in a staging copy
# (vendor/ ends up inside `inc/plugins/captchala/vendor`), then the whole
# `inc/` tree is zipped.

# The SDK comes from Packagist, or from a local checkout when
# CAPTCHALA_SDK_PATH is set (composer path repository, for pre-release
# builds). The build refuses a captchala-php older than 1.2.8.
#
#   ./build.sh
#   CAPTCHALA_SDK_PATH=/path/to/captchala-php ./build.sh

set -euo pipefail

HERE="$(cd "$(dirname "$0")" && pwd)"
VERSION="${VERSION:-$(cat "$HERE/VERSION" 2>/dev/null || cat "$HERE/../VERSION")}"
OUT_DIR="$HERE/release"
OUTPUT="$OUT_DIR/mybb-${VERSION}.zip"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

[ -d "$HERE/inc" ] || { echo "no inc/ tree at $HERE/inc"; exit 2; }

echo "==> building MyBB plugin v$VERSION"
rm -rf "$OUT_DIR"
mkdir -p "$OUT_DIR"
cp -R "$HERE/inc" "$STAGE/inc"
cp "$HERE/composer.json" "$STAGE/composer.json"
rm -rf "$STAGE/inc/plugins/captchala/vendor"

# 1) Vendor production dependencies (vendor-dir = inc/plugins/captchala/vendor).
(
    cd "$STAGE"
    if [[ -n "${CAPTCHALA_SDK_PATH:-}" ]]; then
        composer config repositories.captchala-sdk \
            "{\"type\":\"path\",\"url\":\"${CAPTCHALA_SDK_PATH}\",\"options\":{\"symlink\":false,\"versions\":{\"captchala/captchala-php\":\"1.2.9\"}}}"
    fi
    composer update --no-dev --no-interaction --no-progress --no-scripts --optimize-autoloader
)
VENDOR="$STAGE/inc/plugins/captchala/vendor"
# Require captchala/captchala-php 1.2.8 or newer in the bundled vendor/.
SDK_VERSION="$(php -r '$i = require $argv[1]; echo ltrim($i["versions"]["captchala/captchala-php"]["pretty_version"] ?? "", "v");' "$VENDOR/composer/installed.php")"
if ! php -r 'exit(version_compare($argv[1], "1.2.8", ">=") ? 0 : 1);' "$SDK_VERSION"; then
    echo "bundled captchala-php (${SDK_VERSION:-unknown}) is older than 1.2.8; aborting" >&2
    exit 1
fi

# 2) Strip dev / VCS noise that should never ship.
rm -f "$VENDOR/composer/installed.json"
# A local SDK checkout (CAPTCHALA_SDK_PATH) is mirrored whole: keep only the library.
rm -rf "$VENDOR/captchala/captchala-php/vendor" "$VENDOR/captchala/captchala-php/tests" "$VENDOR"/captchala/captchala-php/README*.md "$VENDOR"/captchala/captchala-php/CHANGELOG*.md
find "$VENDOR" -mindepth 3 -maxdepth 3 \
    \( -name tests -o -name phpunit.xml -o -name phpunit.xml.dist -o -name composer.lock \) \
    -exec rm -rf {} +
find "$STAGE/inc" -name '.*' -not -name '.' -prune -exec rm -rf {} +

# 3) ZIP the inc/ tree at the top level.
( cd "$STAGE" && zip -qr "$OUTPUT" inc )

echo "==> wrote $OUTPUT"
ls -lh "$OUTPUT"
