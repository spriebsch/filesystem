#!/bin/sh
set -eu
cd "$(dirname "$0")/../.."
mkdir -p build
work=$(mktemp -d build/migration.XXXXXX)
trap 'rm -f "$work/example.php" && rmdir "$work"' EXIT
cp tests/migration/before.php.inc "$work/example.php"
run_rector() {
    "$rector" process "$work/example.php" --config rector/filesystem-2.php --no-progress-bar "$@"
}
rector=${RECTOR:-vendor/bin/rector}
run_rector
diff -u tests/migration/after.php.inc "$work/example.php"
run_rector --dry-run
