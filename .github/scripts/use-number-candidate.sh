#!/usr/bin/env bash
# Branch-only acceptance harness. Remove once Number 1.2 is released.
# Use the exact reviewed candidate rather than relying on Packagist propagation.
set -euo pipefail

revision=dd4d4d7842329638f9c18e61707c84e737751858
candidate="$RUNNER_TEMP/componenta-number-candidate"

if [[ "$#" -eq 1 && "$1" == "--verify-installed" ]]; then
    test "$(git -C "$candidate" rev-parse HEAD)" = "$revision"
    diff -qr "$candidate/src" vendor/componenta/number/src
    php -r '
        $lock = json_decode(file_get_contents("composer.lock"), true, flags: JSON_THROW_ON_ERROR);
        $packages = array_column($lock["packages"], null, "name");
        $number = $packages["componenta/number"] ?? null;
        if ($number === null || $number["version"] !== "1.2.0"
            || ($number["dist"]["type"] ?? null) !== "path"
            || realpath($number["dist"]["url"] ?? "") !== realpath($argv[1])) {
            throw new RuntimeException("Expected the pinned Number path package.");
        }
        if (($lock["minimum-stability"] ?? null) !== "stable"
            || !empty($lock["stability-flags"]) || !empty($lock["aliases"])) {
            throw new RuntimeException("Unexpected change to stable dependency resolution.");
        }
    ' "$candidate"
    echo "Installed Number source verified: $revision"
    exit 0
fi
if [[ "$#" -ne 0 ]]; then
    echo "Usage: $0 [--verify-installed]" >&2
    exit 2
fi

git init --quiet "$candidate"
git -C "$candidate" fetch --no-tags --depth=1 https://github.com/componenta/number.git "$revision"
git -C "$candidate" checkout --quiet --detach FETCH_HEAD
test "$(git -C "$candidate" rev-parse HEAD)" = "$revision"
echo "Number candidate: $revision"

php -r '
$manifest = json_decode(file_get_contents("composer.json"), true, flags: JSON_THROW_ON_ERROR);
$manifest["repositories"] = [
    "number-candidate" => [
        "type" => "path",
        "url" => $argv[1],
        "options" => ["symlink" => false, "versions" => ["componenta/number" => "1.2.0"]],
    ],
] + ($manifest["repositories"] ?? []);
file_put_contents("composer.json", json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
' "$candidate"
