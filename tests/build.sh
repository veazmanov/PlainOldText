#!/usr/bin/env bash
# Exercise the real deploy wrapper against a tiny archive and a recording uploader.
set -euo pipefail
cd "$(dirname "$0")/.."
root=$(mktemp -d)
trap 'rm -rf "$root"' EXIT
mkdir -p "$root"/{bin,scripts,html,articles/sample,commentary}
cp deploy "$root/"
cp scripts/build-{articles.sh,index.php} "$root/scripts/"
cp html/sources.php "$root/html/"
cd "$root"
export PATH="$PWD/bin:$PATH"
printf '#!/bin/sh\necho "$@" >> uploads\n' > bin/deploy
cat > bin/pandoc <<'STUB'
#!/usr/bin/env bash
output=${!#}
case ${FAIL:-} in
    partial) echo partial > "$output"; exit 42 ;;
    empty) : > "$output" ;;
    *) echo '<p>Complete</p>' > "$output" ;;
esac
STUB
chmod +x bin/*
echo '<?php exit(0);' > scripts/check.php
for file in articles/{collections,people,tags}.json; do echo '{}' > "$file"; done
echo '{"title":"Sample"}' > articles/sample/data.json
echo Sample > articles/sample/main.md

expect_blocked() {
    if ./deploy > log 2>&1 || [[ -e uploads ]]; then
        cat log >&2
        echo "Expected deployment to stop before upload" >&2
        exit 1
    fi
}

FAIL=partial expect_blocked
FAIL=empty expect_blocked
./deploy > log
[[ $(wc -l < uploads) -eq 2 ]]
rm uploads
built=oldnews-articles-only
cp "$built/index.json" previous
if FAIL=partial ./scripts/build-articles.sh --force; then exit 1; fi
grep -qx '<p>Complete</p>' "$built/sample/main.html"
echo '{}' > articles/sample/data.json
expect_blocked
grep -q 'Incomplete build' log
cmp previous "$built/index.json"
echo '{"title":"Sample"}' > articles/sample/data.json
echo '<?php exit(1);' > scripts/check.php
expect_blocked
grep -q 'Checking articles' log
echo "Build safeguards passed"
