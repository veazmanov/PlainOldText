<?php
// ./scripts/build-index.php
// Writes oldnews-articles-only/index.json: every article's data.json, its editions, and its catalogue excerpt and
// word count, with collections.json, tags.json and added.json, so that the site reads one file per request
// (html/sources.php). Run by build-articles.sh after the articles are built; rerun it after changing a built file
// by hand. Usage: php scripts/build-index.php

require dirname(__DIR__) . '/html/sources.php';

$base = dirname(__DIR__) . '/oldnews-articles-only';
// PHP file I/O warnings must also fail the build.
set_error_handler(static function ($severity, $message) {
    throw new RuntimeException($message);
});

$sources = scan_sources($base);
$indexed = array_column($sources['articles'], null, 'slug');
foreach (glob(dirname(__DIR__) . '/articles/*/*.md') as $source) {
    $slug = basename(dirname($source));
    $name = basename($source, '.md');
    $article = $indexed[$slug] ?? [];
    $present = $name === 'translation'
        ? ($article['translation'] ?? false)
        : ($article['editions'][$name] ?? false);
    if (!$present || !is_file("$base/$slug/$name.md") || !filesize("$base/$slug/$name.html")) {
        throw new RuntimeException("Incomplete build for $slug/$name.md");
    }
}
$json = json_encode($sources, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n";
$file = "$base/index.json";
// Rewritten only when it changes, so its modification time (which rsync goes by) means something
if (!is_file($file) || file_get_contents($file) !== $json) {
    $tmp = tempnam($base, '.index-');
    try {
        if (file_put_contents($tmp, $json) !== strlen($json)) {
            throw new RuntimeException("Incomplete write to $tmp");
        }
        chmod($tmp, 0644);
        rename($tmp, $file);
    } finally {
        if (is_file($tmp)) {
            unlink($tmp);
        }
    }
    echo "Wrote $file\n";
}
