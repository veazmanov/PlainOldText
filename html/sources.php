<?php
// ./html/sources.php
// Reading the built articles (oldnews-articles-only/): everything the site needs to know about them before it opens
// one, in a single file. scripts/build-index.php writes it as index.json at the end of build-articles.sh, so that a
// request reads one file instead of every article's data.json and, for the catalogue, every article's HTML.
// load_sources() reads index.json, or scans the folder when there is none yet (a build from before index.json).

// [
//   'articles'    => [['slug', 'data' (its data.json), 'editions' => [name => has .md], 'translation' => bool,
//                      'excerpt', 'words'], …] in folder order,
//   'collections' => collections.json, 'tags' => tags.json, 'people' => people.json, 'archives' => archives.json,
//   'added' => added.json,
// ]
// Articles are a list, not keyed by slug, because PHP turns a numeric key such as "1846" into an integer.
function load_sources($base)
{
    $index = $base . '/index.json';
    if (is_file($index)) {
        $sources = json_decode(file_get_contents($index), true);
        if (is_array($sources)) {
            return $sources;
        }
        error_log("Plain Old Text: $index could not be read; scanning the articles instead");
    }
    return scan_sources($base);
}

// The same, read from the article folders themselves
function scan_sources($base)
{
    $read_json = fn($file) => is_file($file) ? (json_decode(file_get_contents($file), true) ?: []) : [];
    $articles = [];
    foreach (is_dir($base) ? array_diff(scandir($base), ['.', '..']) : [] as $slug) {
        $data = $read_json("$base/$slug/data.json");
        if (!$data) {
            continue;
        }
        // The built editions (<name>.html), each with whether its markdown is there; translation.html is not one
        $editions = [];
        foreach (glob("$base/$slug/*.html") as $html) {
            $name = basename($html, '.html');
            if ($name !== 'translation') {
                $editions[$name] = is_file(substr($html, 0, -5) . '.md');
            }
        }
        ksort($editions);
        $articles[] = [
            'slug'        => (string) $slug,
            'data'        => $data,
            'editions'    => $editions,
            'translation' => is_file("$base/$slug/translation.html"),
        ] + article_preview($editions ? "$base/$slug/" . default_edition_name(array_keys($editions)) . '.html' : null);
    }
    return [
        'articles'    => $articles,
        'collections' => $read_json("$base/collections.json"),
        'tags'        => $read_json("$base/tags.json"),
        'people'      => $read_json("$base/people.json"),
        'archives'    => $read_json("$base/archives.json"),
        'added'       => $read_json("$base/added.json"),
    ];
}

// A source folder may hold several transcriptions, named <edition>.md. These are listed first (the first present
// is the default); others follow alphabetically, labelled by file name.
$edition_labels = [
    'reading'    => 'Reading edition',
    'diplomatic' => 'Diplomatic transcription',
];

// Edition names in display order: those in $edition_labels first, then the rest alphabetically
function order_edition_names($names)
{
    global $edition_labels;
    $order = array_flip(array_keys($edition_labels));
    usort($names, fn($a, $b) => [$order[$a] ?? PHP_INT_MAX, $a] <=> [$order[$b] ?? PHP_INT_MAX, $b]);
    return $names;
}

function default_edition_name($names)
{
    return order_edition_names($names)[0] ?? null;
}

// The opening text and word count of an edition (its HTML file), for catalogue cards: ['excerpt', 'words']
function article_preview($html_file)
{
    if ($html_file === null || !is_file($html_file)) {
        return ['excerpt' => null, 'words' => 0];
    }

    // Editorial notes (sources, transcription conventions) aren't part of the text.
    $html = preg_replace('#<div class="editorial-note">.*?</div>#s', '', file_get_contents($html_file));
    $text = function ($fragment) {
        $plain = html_entity_decode(strip_tags($fragment), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $plain));
    };

    // Skip short lines (bylines, book titles) and take the first real paragraph.
    $excerpt = null;
    if (preg_match_all('/<p\b[^>]*>(.*?)<\/p>/is', $html, $matches)) {
        foreach ($matches[1] as $p) {
            $candidate = $text($p);
            if (mb_strlen($candidate) >= 200) {
                $excerpt = $candidate;
                break;
            }
        }
    }
    if ($excerpt !== null && mb_strlen($excerpt) > 420) {
        $excerpt = preg_replace('/[\s,;:]+\S*$/u', '', mb_substr($excerpt, 0, 420)) . '…';
    }

    return [
        'excerpt' => $excerpt,
        'words'   => str_word_count($text($html)),
    ];
}
