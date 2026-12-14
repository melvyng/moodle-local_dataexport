#!/bin/sh
# Build a deployable Moodle local_dataexport plugin ZIP.
set -eu

PLUGIN_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
PLUGIN_PARENT=$(dirname "$PLUGIN_DIR")
PLUGIN_NAME=$(basename "$PLUGIN_DIR")
OUTPUT="$PLUGIN_PARENT/local_dataexport-0.0.10.zip"

cd "$PLUGIN_DIR"

# Check required build tools.
if ! command -v composer >/dev/null 2>&1; then
    echo "ERROR: Composer is required on the build workstation." >&2
    exit 1
fi

if ! command -v zip >/dev/null 2>&1; then
    echo "ERROR: The zip utility is required." >&2
    exit 1
fi

# Validate Composer configuration and lock file.
composer validate --no-check-publish

# Install production dependencies from composer.lock.
composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --classmap-authoritative

# Verify the autoloader.
if [ ! -r "vendor/autoload.php" ]; then
    echo "ERROR: vendor/autoload.php was not generated." >&2
    exit 1
fi

# Verify phpseclib is installed.
if ! composer show phpseclib/phpseclib >/dev/null 2>&1; then
    echo "ERROR: phpseclib/phpseclib is missing." >&2
    exit 1
fi

# Create the release archive.
rm -f "$OUTPUT"

cd "$PLUGIN_PARENT"

zip -qr "$OUTPUT" "$PLUGIN_NAME" \
    -x "$PLUGIN_NAME/.git/*" \
    -x "$PLUGIN_NAME/.github/*" \
    -x "$PLUGIN_NAME/.idea/*" \
    -x "$PLUGIN_NAME/.vscode/*"

echo "Created release archive:"
echo "$OUTPUT"
