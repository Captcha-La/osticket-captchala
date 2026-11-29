#!/usr/bin/env bash
# CaptchaLa — osTicket plugin build script.
#
# Produces plugins/osticket/release/osticket-<version>.zip containing the
# `captchala/` plugin tree with vendor/ bundled, ready to extract into an
# osTicket installation at `include/plugins/captchala/`. Operators then visit
# Admin Panel → Manage → Plugins → Add New Plugin and install it.
#
# The SDK comes from Packagist, or from a local checkout when
# CAPTCHALA_SDK_PATH is set (composer path repository, for pre-release
# builds). The build refuses a captchala-php older than 1.2.8.
# Use Composer 2.2 or newer.
#
#   ./build.sh
#   CAPTCHALA_SDK_PATH=/path/to/captchala-php ./build.sh
#
# If `php -d phar.readonly=Off` is allowed, a .phar is built as well
# (osTicket loads PHAR plugins like directory drops).

set -euo pipefail

HERE="$(cd "$(dirname "$0")" && pwd)"
VERSION="${VERSION:-$(cat "$HERE/../VERSION" 2>/dev/null || sed -nE "s/.*'version' *=> *'([^']+)'.*/\1/p" "$HERE/captchala/plugin.php" | head -n1)}"
OUT_DIR="$HERE/release"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

echo "==> building osTicket plugin v$VERSION"
rm -rf "$OUT_DIR"
mkdir -p "$OUT_DIR"
cp -R "$HERE/captchala" "$STAGE/captchala"
cp "$HERE/composer.json" "$STAGE/composer.json"
rm -rf "$STAGE/captchala/vendor"

(
    cd "$STAGE"
    if [[ -n "${CAPTCHALA_SDK_PATH:-}" ]]; then
        composer config repositories.captchala-sdk \
            "{\"type\":\"path\",\"url\":\"${CAPTCHALA_SDK_PATH}\",\"options\":{\"symlink\":false,\"versions\":{\"captchala/captchala-php\":\"1.2.9\"}}}"
    fi
    composer update --no-dev --no-interaction --no-progress --no-scripts --optimize-autoloader
)
VENDOR="$STAGE/captchala/vendor"
# Require captchala/captchala-php 1.2.8 or newer in the bundled vendor/.
SDK_VERSION="$(php -r '$i = require $argv[1]; echo ltrim($i["versions"]["captchala/captchala-php"]["pretty_version"] ?? "", "v");' "$VENDOR/composer/installed.php")"
if ! php -r 'exit(version_compare($argv[1], "1.2.8", ">=") ? 0 : 1);' "$SDK_VERSION"; then
    echo "bundled captchala-php (${SDK_VERSION:-unknown}) is older than 1.2.8; aborting" >&2
    exit 1
fi
if ! grep -q "'type' =>" "$VENDOR/composer/installed.php"; then
    echo "vendor/composer/installed.php has no package type; build with Composer 2.2 or newer" >&2
    exit 1
fi
rm -f "$VENDOR/composer/installed.json"
# A local SDK checkout (CAPTCHALA_SDK_PATH) is mirrored whole: keep only the library.
rm -rf "$VENDOR/captchala/captchala-php/vendor" "$VENDOR/captchala/captchala-php/tests" "$VENDOR"/captchala/captchala-php/README*.md "$VENDOR"/captchala/captchala-php/CHANGELOG*.md
find "$VENDOR" -mindepth 3 -maxdepth 3 \
    \( -name tests -o -name phpunit.xml -o -name phpunit.xml.dist -o -name composer.lock \) \
    -exec rm -rf {} +
find "$STAGE/captchala" -name '.*' -not -name '.' -prune -exec rm -rf {} +

( cd "$STAGE" && zip -qr "$OUT_DIR/osticket-${VERSION}.zip" captchala )
echo "==> wrote $OUT_DIR/osticket-${VERSION}.zip"

if php -d phar.readonly=Off -r "exit(ini_get('phar.readonly') ? 1 : 0);" 2>/dev/null; then
    PHAR="$OUT_DIR/osticket-${VERSION}.phar"
    php -d phar.readonly=Off -r '
        $p = new Phar($argv[1], 0, "captchala.phar");
        $p->buildFromDirectory($argv[2]);
        $p->setStub("<?php __HALT_COMPILER();");
    ' "$PHAR" "$STAGE/captchala"
    echo "==> wrote $PHAR"
fi
ls -lh "$OUT_DIR"
