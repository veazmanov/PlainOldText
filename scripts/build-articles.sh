#!/usr/bin/env bash

# ./scripts/build-articles.sh
# Converts each articles/<slug>/*.md to HTML with pandoc and copies the markdown and data.json alongside,
# into oldnews-articles-only/ (gitignored), which html/data.php reads and ./deploy uploads.
# A folder is one source; several .md files in it are editions of it (e.g. reading.md and diplomatic.md).
# collections.json, tags.json and people.json are copied too, and index.json gathers all the metadata (scripts/build-index.php).
# Each commentary/<name>.md becomes _commentary/<name>.html, with its front matter as <name>.json.

set -euo pipefail
cd "$(dirname "$0")/.."

if (( BASH_VERSINFO[0] < 4 )); then
    echo "The article build requires Bash 4 or newer" >&2
    exit 1
fi
for tool in pandoc php; do
    command -v "$tool" >/dev/null || { echo "Missing build dependency: $tool" >&2; exit 1; }
done

SOURCE_DIR="articles"
TARGET_DIR="oldnews-articles-only"

# Only what changed is rebuilt: pandoc runs when a .md is newer than its .html, and other files are copied
# only when they differ, so unchanged files keep their modification times (which rsync, in ./deploy, and the
# search cache go by). Built files whose source is gone are removed, so an article's old or renamed files
# (such as an edition .html left over from a previous file name) don't linger and show up as extra editions.
# --force rebuilds everything, e.g. after upgrading pandoc.
mkdir -p "$TARGET_DIR/_commentary"
# Keep temporary outputs on the same filesystem for atomic renames.
work=$(mktemp -d "$TARGET_DIR/.build.XXXXXXXX")
trap 'rm -rf "$work"' EXIT
# Process substitutions would hide a failed find or sort from set -e.
find "$SOURCE_DIR" -type f -name "*.md" | sort > "$work/sources"
if [[ ! -s "$work/sources" ]]; then
    echo "No article sources found" >&2
    exit 1
fi
force=${1:-}

# Every file the build should produce, to find the stale ones afterwards
declare -A wanted

# Copy a file unless the copy is already identical
copy_if_changed() {
    cmp -s "$1" "$2" || cp "$1" "$2"
    wanted["$2"]=1
}

# Run pandoc ($1 the source, $2 the output, the rest its options) if the output is missing or older
build_if_changed() {
    local input_file=$1 output_file=$2
    shift 2
    if [ "$force" = --force ] || [ ! -s "$output_file" ] || [ "$input_file" -nt "$output_file" ]; then
        echo "Converting: $input_file -> $output_file"
        local tmp="$work/output.${output_file##*.}"
        pandoc "$input_file" "$@" -o "$tmp"
        if [[ ! -s "$tmp" ]]; then
            echo "Pandoc produced no output for $input_file" >&2
            exit 1
        fi
        mv "$tmp" "$output_file"
    fi
    wanted["$output_file"]=1
}

while read -r input_file; do
    current_dir=$(dirname "$input_file")
    output_dir="${current_dir/#$SOURCE_DIR/$TARGET_DIR}"
    mkdir -p "$output_dir"

    build_if_changed "$input_file" "$output_dir/$(basename "$input_file" .md).html" --mathjax

    # Copy the markdown too, served at /stable/<id>/markdown
    copy_if_changed "$input_file" "$output_dir/$(basename "$input_file")"

    if [ -f "$current_dir/data.json" ]; then
        copy_if_changed "$current_dir/data.json" "$output_dir/data.json"
    fi
done < "$work/sources"

# The collections (works in several parts) the articles belong to
copy_if_changed "$SOURCE_DIR/collections.json" "$TARGET_DIR/collections.json"
# The tags (threads across collections) and their titles
copy_if_changed "$SOURCE_DIR/tags.json" "$TARGET_DIR/tags.json"
# The people and organisations who wrote and received the texts
copy_if_changed "$SOURCE_DIR/people.json" "$TARGET_DIR/people.json"

# Commentary on the articles, kept apart from them (see html/commentary.php)
for input_file in commentary/*.md; do
    [ -f "$input_file" ] || continue
    name=$(basename "$input_file" .md)
    build_if_changed "$input_file" "$TARGET_DIR/_commentary/$name.html" --mathjax
    build_if_changed "$input_file" "$TARGET_DIR/_commentary/$name.json" -t html --template=<(printf '%s\n' '$meta-json$')
    copy_if_changed "$input_file" "$TARGET_DIR/_commentary/$name.md"
done

# When each article was added, for "Newly added" above the catalogue (html/data.php): the time of the commit that
# added its data.json, or for one not yet committed, the data.json's modification time. Unix times by slug.
# git log lists the newest commits first, so the oldest commit to add a file is the one that sticks.
declare -A added
# Archives without Git history use file timestamps. In a checkout, a failed log is a build error.
: > "$work/history"
if [[ -e .git ]]; then
    git log --diff-filter=A --no-renames --format=@%ct --name-only -- "$SOURCE_DIR/*/data.json" > "$work/history"
fi
while read -r line; do
    case $line in
        @*) time=${line#@} ;;
        "$SOURCE_DIR"/*/data.json) slug=${line#"$SOURCE_DIR"/}; added["${slug%/data.json}"]=$time ;;
    esac
done < "$work/history"
added_json="$work/added.json"
{
    printf '{'
    sep=
    for data_file in "$SOURCE_DIR"/*/data.json; do
        slug=$(basename "$(dirname "$data_file")")
        time=${added[$slug]:-$(stat -c %Y "$data_file" 2>/dev/null || stat -f %m "$data_file")}
        printf '%s\n    "%s": %s' "$sep" "$slug" "$time"
        sep=,
    done
    printf '\n}\n'
} > "$added_json"
chmod 644 "$added_json"
copy_if_changed "$added_json" "$TARGET_DIR/added.json"
rm "$added_json"
# Written below, once the stale files are gone
wanted["$TARGET_DIR/index.json"]=1

# Remove what no longer has a source, then any folders left empty
find "$TARGET_DIR" -path "$work" -prune -o -type f -print > "$work/built"
while read -r built; do
    if [ -z "${wanted["$built"]:-}" ]; then
        echo "Removing: $built"
        rm "$built"
    fi
done < "$work/built"
find "$TARGET_DIR" -mindepth 1 -type d -empty -delete

# Everything the site reads before opening an article, in one file (html/sources.php)
php scripts/build-index.php

echo "HTML conversion complete."
