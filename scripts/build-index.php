<?php
// ./scripts/build-index.php
// Writes oldnews-articles-only/index.json: every article's data.json, its editions, and its catalogue excerpt and
// word count, with collections.json, tags.json and added.json, so that the site reads one file per request
// (html/sources.php). Run by build-articles.sh after the articles are built; rerun it after changing a built file
// by hand. Usage: php scripts/build-index.php

require dirname(__DIR__) . '/html/sources.php';

$base = dirname(__DIR__) . '/oldnews-articles-only';
$json = json_encode(scan_sources($base), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n";
$file = "$base/index.json";
// Rewritten only when it changes, so its modification time (which rsync goes by) means something
if (!is_file($file) || file_get_contents($file) !== $json) {
    file_put_contents($file, $json);
    chmod($file, 0644);
    echo "Wrote $file\n";
}
