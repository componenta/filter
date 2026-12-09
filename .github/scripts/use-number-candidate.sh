#!/usr/bin/env bash
# Branch-only acceptance harness. Remove once Number 1.2 is released.
# Use the exact reviewed candidate rather than relying on Packagist propagation.
set -euo pipefail

revision=8d8d638c11c9b9e2f6abe39094172039a0077dfa
candidate="$RUNNER_TEMP/componenta-number-candidate"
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
