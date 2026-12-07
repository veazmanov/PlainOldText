<?php
// ./html/data.php

$site_name = "Plain Old Text";
$site_url = "https://lib.vjbe.net";
// The repository with the texts and the site, for "View on GitHub" links
$github_repo = "https://github.com/veazmanov/PlainOldText";

// The stable id of an article edited recently, shown as "Last edited" above the catalogue; null for none.
$last_edited = 'pqxke';
// The stable id of an article or collection to show as "Newly added" above the catalogue; null to show the one
// added last (see the end of this section), false for none.
$newly_added = null;

// Escapes text for HTML
function h($s)
{
    return htmlspecialchars((string) $s);
}

// Links don't go inside sentences (the tufte fork's Gemini-style rule): each link in a paragraph is taken out of it,
// leaving its words, and listed on a line of its own in a <ul class="links"> under the paragraph. A paragraph that
// held nothing but links becomes the list. Left alone: #anchors, page markers (a.page), links in sidenotes and
// margin notes, linked images, and the site's own paragraphs (those with a class). Uses PHP 8.4's HTML5 parser
// where there is one.
function gemini_links($html)
{
    if ($html === null || !preg_match('/<a\s/i', $html)) {
        return $html;
    }
    $page = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="gemini-root">' . $html . '</div></body></html>';
    if (class_exists('Dom\HTMLDocument')) {
        $doc = Dom\HTMLDocument::createFromString($page, LIBXML_NOERROR);
    } else {
        $doc = new DOMDocument();
        $errors = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>' . $page);
        libxml_clear_errors();
        libxml_use_internal_errors($errors);
    }
    $root = $doc->getElementById('gemini-root');
    $changed = false;

    foreach (iterator_to_array($root->getElementsByTagName('p')) as $p) {
        // Prose only: the site's own lines (the title icons, "Part of", "On", the tools) are paragraphs with a class
        if ($p->getAttribute('class') !== '') {
            continue;
        }
        for ($e = $p->parentNode; $e && $e !== $root; $e = $e->parentNode) {
            if (preg_match('/(^| )(article-top|title-citation|info-tools)( |$)/', $e->getAttribute('class'))) {
                continue 2;
            }
        }
        $links = [];
        foreach (iterator_to_array($p->getElementsByTagName('a')) as $a) {
            $href = $a->getAttribute('href');
            if ($href === '' || $href[0] === '#' || preg_match('/(^| )page( |$)/', $a->getAttribute('class'))
                || $a->getElementsByTagName('img')->length) {
                continue;
            }
            for ($e = $a->parentNode; $e && $e !== $p; $e = $e->parentNode) {
                if (preg_match('/(^| )(sidenote|marginnote)( |$)/', $e->getAttribute('class'))) {
                    continue 2;
                }
            }
            $links[] = [$href, trim(preg_replace('/\s+/u', ' ', $a->textContent))];
            while ($a->firstChild) {
                $a->parentNode->insertBefore($a->firstChild, $a);
            }
            $a->parentNode->removeChild($a);
        }
        if (!$links) {
            continue;
        }
        $changed = true;

        $ul = $doc->createElement('ul');
        $ul->setAttribute('class', 'links');
        $only_links = trim(preg_replace('/[\s\p{P}]+/u', '', $p->textContent))
            === preg_replace('/[\s\p{P}]+/u', '', implode('', array_column($links, 1)));
        foreach ($links as [$href, $label]) {
            // The words the link was on, which may be as vague as "online", so the site goes after them
            $host = preg_replace('/^www\./', '', (string) parse_url($href, PHP_URL_HOST));
            if ($label === '') {
                $label = $href;
            } elseif ($host !== '' && stripos($label, $host) === false) {
                $label .= ' (' . $host . ')';
            }
            $li = $doc->createElement('li');
            $link = $doc->createElement('a');
            $link->setAttribute('href', $href);
            $link->appendChild($doc->createTextNode(mb_strtoupper(mb_substr($label, 0, 1)) . mb_substr($label, 1)));
            $li->appendChild($link);
            $ul->appendChild($li);
        }
        if ($only_links) {
            $p->parentNode->replaceChild($ul, $p);
        } else {
            $p->parentNode->insertBefore($ul, $p->nextSibling);
        }
    }

    if (!$changed) {
        return $html;
    }
    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    return $out;
}

// URL for a file under html/, versioned by its modification time so browsers refetch it after a deploy.
function asset($path)
{
    $file = __DIR__ . '/' . $path;
    return '/' . $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}

$articles_base = dirname(__DIR__) . '/oldnews-articles-only';

// Everything about the built articles, from index.json (sources.php): their data.json, editions, catalogue excerpts,
// and the collections, tags and dates added
require_once __DIR__ . '/sources.php';
$sources = load_sources($articles_base);
// What index.json says of each article's files, by slug: ['editions' => [name => has .md], 'translation',
// 'excerpt', 'words']
$article_files = [];

// Values for "category" in data.json, with their labels in the catalogue filter.
$categories = [
    'newspaper'    => 'Newspapers',
    'letter'       => 'Letters',
    'book-chapter' => 'Book chapters',
    'journal'      => 'Journals',
    'document'     => 'Documents',
];

// Values for "status" in data.json: how far a transcription has been checked, shown under its dateline. An article
// without one says nothing about it.
$statuses = [
    'draft'     => 'Draft transcription, not yet checked against the scans',
    'checked'   => 'Checked against the scans',
    'proofread' => 'Checked against the scans by a second reader',
];

// The built editions of an article, default first: [id => ['label', 'html', 'md']].
// translation.md is an English translation shown beside the text (article_translation()), not an edition.
function article_editions($uri)
{
    global $articles_base, $edition_labels, $article_files;
    $files = $article_files[$uri]['editions'] ?? [];
    $editions = [];
    foreach (order_edition_names(array_keys($files)) as $id) {
        $editions[$id] = [
            'label' => $edition_labels[$id] ?? ucfirst(str_replace(['-', '_'], ' ', $id)),
            'html'  => "$articles_base/$uri/$id.html",
            'md'    => $files[$id] ? "$articles_base/$uri/$id.md" : null,
        ];
    }
    return $editions;
}

// The article's English translation (translation.md), ['html', 'md'], or null if it has none.
function article_translation($uri)
{
    global $articles_base, $article_files;
    if (empty($article_files[$uri]['translation'])) {
        return null;
    }
    $md = $articles_base . '/' . $uri . '/translation.md';
    return ['html' => $articles_base . '/' . $uri . '/translation.html', 'md' => is_file($md) ? $md : null];
}

// One record per article folder that has a data.json, keyed by folder name (the slug).
$metadata = [];
// Each article's permanent id (its "id" in data.json, used in /stable/<id>) => slug.
$stable_ids = [];

foreach ($sources['articles'] as $article) {
    $item = $article['slug'];
    $json_data = $article['data'];
    if (!$json_data) {
        continue;
    }

    $id = strtolower(trim((string) ($json_data['id'] ?? '')));
    if ($id === '') {
        error_log("Plain Old Text: skipping article '$item': no \"id\" in data.json (run scripts/assign-ids.php)");
        continue;
    }
    if (isset($stable_ids[$id])) {
        error_log("Plain Old Text: skipping article '$item': id '$id' is already used by '{$stable_ids[$id]}'");
        continue;
    }
    $stable_ids[$id] = $item;

    // A full date, or just a year (e.g. a book)
    $year  = $json_data['year'] ?? '';
    $month = $json_data['month'] ?? '';
    $day   = $json_data['day'] ?? '';
    $date_obj = DateTime::createFromFormat('!Y-n-j', "$year-$month-$day");
    if (!$date_obj && preg_match('/^\d{3,4}$/', (string) $year)) {
        $date_obj = DateTime::createFromFormat('!Y', (string) $year);
        $date_format = 'Y';
    } else {
        $date_format = 'j M, Y';
    }

    $metadata[$item] = [
        'id'         => $id,
        'title'      => $json_data['title'] ?? 'Untitled Article',
        // "publication" for books and other non-newspaper sources
        'pub'        => ($json_data['publication'] ?? $json_data['newspaper'] ?? '') ?: 'Archive Entry',
        'category'   => $json_data['category'] ?? 'newspaper',
        'date'       => $date_obj ? $date_obj->format($date_format) : 'Undated',
        'sort_date'  => $date_obj ? $date_obj->format('Y-m-d') : '0000-00-00',
        'summary'    => $json_data['summary'] ?? '',
        // The language of the text, for an article with an English translation ("Original (Latin) text")
        'language'   => $json_data['language'] ?? null,
        // true, or "true"; "false" as a string is not featured
        'featured'   => filter_var($json_data['featured'] ?? false, FILTER_VALIDATE_BOOLEAN),
        'source_url' => $json_data['source_url'] ?? null,
        // Shown at the top of the article's editorial note: where the text comes from (the manuscript, the
        // edition), and the copy transcribed (left out beside a translation alone)
        'source'     => $json_data['source'] ?? '',
        'transcribed_from' => $json_data['transcribed_from'] ?? '',
        'page'       => $json_data['page'] ?? null,
        'scans'      => $json_data['scans'] ?? [],
        'scans_pdf'  => $json_data['scans_pdf'] ?? null,
        // A map of the places in the text (an image URL), shown by the map icon under the "i" (info_panel.php)
        'map'        => $json_data['map'] ?? null,
        // Which part of the first scan the catalogue card shows (a CSS background-position)
        'card_position' => $json_data['card_position'] ?? null,
        // For the citation (see citation.php)
        'year'       => $year,
        'month'      => $date_format === 'Y' ? '' : $month,
        'day'        => $date_format === 'Y' ? '' : $day,
        'author'     => $json_data['author'] ?? null,
        'place'      => $json_data['place'] ?? null,
        'full_title' => $json_data['full_title'] ?? null,
        'translator' => $json_data['translator'] ?? null,
        'printer'    => $json_data['printer'] ?? null,
        // The year of the edition transcribed, when it differs from "year" (the original publication)
        'edition_year' => $json_data['edition_year'] ?? null,
        'volume'     => $json_data['volume'] ?? null,
        'issue'      => $json_data['issue'] ?? null,
        // The key of the collection (in collections.json) this article is a part of
        'collection' => $json_data['collection'] ?? null,
        // A letter's addressee, shown with its writer on its collection's contents ("Bartsch → Müller")
        'recipient'  => $json_data['recipient'] ?? null,
        // How far the transcription has been checked: a key of $statuses, or null
        'status'     => $json_data['status'] ?? null,
        // Who wrote it and who it was addressed to, as keys of articles/people.json (see people.php); "author" and
        // "recipient" stay as the text gives them, for the dateline and citation
        'from'       => array_values(array_filter(array_map('strval', (array) ($json_data['from'] ?? [])))),
        'to'         => array_values(array_filter(array_map('strval', (array) ($json_data['to'] ?? [])))),
        // The date as the letter gives it ("17/27 October 1629"), its new-style date as an ISO date, or just a
        // month or year ("1628"), which orders a collection by date, and how that date was arrived at
        'date_written' => $json_data['date_written'] ?? null,
        'date_sort'  => $json_data['date_sort'] ?? null,
        'date_note'  => $json_data['date_note'] ?? '',
        // What remains to be checked about that date against the edition's notes
        'date_to_check' => $json_data['date_to_check'] ?? '',
        // Editor's notes, shown as lettered sidenotes (see notes.php)
        'notes'      => $json_data['notes'] ?? [],
        // The works the editor's notes cite, listed after the text (see notes.php)
        'references' => $json_data['references'] ?? [],
        // Tags: threads that run across collections, keys of articles/tags.json (see tags.php). A part also takes
        // its collection's tags, added below.
        'tags'       => array_values(array_filter(array_map('strval', (array) ($json_data['tags'] ?? [])))),
    ];
    $article_files[$item] = array_diff_key($article, ['slug' => 1, 'data' => 1]);
}

// Collections: works in several parts (e.g. a book's chapters), shown as one catalogue card with a
// contents page at /stable/<id>. collections.json holds each one's id, title and summary; the members
// are the articles whose "collection" names it, in folder order. Keyed by collection key.
$collections = [];
// Each collection's permanent id => key. Ids come from the same pool as articles' (assign-ids.php).
$collection_ids = [];

foreach ($sources['collections'] ?: [] as $key => $c) {
    $id = strtolower(trim((string) ($c['id'] ?? '')));
    if ($id === '' || isset($stable_ids[$id]) || isset($collection_ids[$id])) {
        error_log("Plain Old Text: skipping collection '$key': missing or duplicate id (run scripts/assign-ids.php)");
        continue;
    }
    $collection_ids[$id] = $key;
    foreach (['source', 'copyright'] as $field) {
        if (trim((string) ($c[$field] ?? '')) === '') {
            error_log("Plain Old Text: collection '$key' has no \"$field\" in collections.json");
        }
    }
    $collections[$key] = [
        'key'     => $key,
        'id'      => $id,
        'title'   => $c['title'] ?? $key,
        // Optional, shown under the title on the contents page (e.g. the work's alternative title)
        'subtitle' => $c['subtitle'] ?? '',
        'summary' => $c['summary'] ?? '',
        // Shown in a note at the top of the contents page. "source": the Chicago bibliography entry of the
        // original edition; "transcribed_from": the copy actually transcribed (optional); "copyright": why the
        // texts are free to reproduce. *Italics* and [links](url) are allowed.
        'source'           => $c['source'] ?? '',
        'transcribed_from' => $c['transcribed_from'] ?? '',
        'copyright'        => $c['copyright'] ?? '',
        // Optional: what the English translation here is, and where to find a published one
        'english_translation' => $c['english_translation'] ?? '',
        // How the parts were ordered and dated, when "order" is "date" (see below)
        'method'           => $c['method'] ?? '',
        // How the parts were transcribed (spelling, line breaks, the marks used), shown with each part's source note
        // rather than repeated in every part's .md
        'conventions'      => $c['conventions'] ?? '',
        // "date": the letters in date order (their date_sort), after the parts without one (a preface); the
        // edition's own order, the folders', is kept as edition_members and linked from the contents
        'order'       => $c['order'] ?? null,
        // How a citation names the edition, before a part's page: "NK 4, p. 97"
        'short_title' => $c['short_title'] ?? null,
        // Optional, for a collection whose first part isn't by its main author: the byline and the citation's author
        'main_author' => $c['author'] ?? null,
        // True when that author edited the book rather than wrote it, cited as "Jacob Bartsch, ed., <em>…</em>"
        'author_is_editor' => $c['author_is_editor'] ?? false,
        // Where the whole book was found, for its citation; its parts' source_url may point into it
        'source_url'  => $c['source_url'] ?? null,
        // A map of the places in the collection (an image URL), shown on its contents page and on parts without
        // a map of their own
        'map'     => $c['map'] ?? '',
        // Tags every part of the collection takes (see tags.php)
        'tags'    => array_values(array_filter(array_map('strval', (array) ($c['tags'] ?? [])))),
        // For a collection transcribed from one archival unit: the key of its archive (fonds) in archives.json, and
        // its inventory number there, listed at /archives (archives.php)
        'archive'   => isset($c['archive']) ? (string) $c['archive'] : null,
        'inventory' => isset($c['inventory']) ? (string) $c['inventory'] : null,
        'members' => [],
    ];
}

foreach ($metadata as $slug => $meta) {
    $key = $meta['collection'];
    if ($key === null) {
        continue;
    }
    if (!isset($collections[$key])) {
        error_log("Plain Old Text: article '$slug' names unknown collection '$key'; showing it on its own");
        $metadata[$slug]['collection'] = null;
        continue;
    }
    $collections[$key]['members'][] = $slug;
    $metadata[$slug]['tags'] = array_values(array_unique(array_merge($collections[$key]['tags'], $meta['tags'])));
}

// For listing texts by date across collections (tags, people): a letter's date_sort, otherwise the article's date,
// as a string that sorts; undated last
function text_date($slug)
{
    global $metadata;
    $m = $metadata[$slug];
    return $m['date_sort'] ?: ($m['sort_date'] !== '0000-00-00' ? $m['sort_date'] : '9999');
}

// Tags: threads that run across collections and single articles, such as the making of an edition. An article names
// them in "tags" in its data.json, a collection in collections.json for all its parts; articles/tags.json gives each
// tag a title and summary. Each tag lists its articles at /tags/<key>, in date order (tags.php). Keyed by tag key.
$tags = [];
$tags_data = $sources['tags'] ?: [];
foreach ($metadata as $slug => $meta) {
    foreach ($meta['tags'] as $key) {
        $tags[$key]['members'][] = $slug;
    }
}
foreach ($tags as $key => $tag) {
    if (!isset($tags_data[$key])) {
        error_log("Plain Old Text: tag '$key' is not in tags.json");
    }
    usort($tag['members'], fn($a, $b) => [text_date($a), $metadata[$a]['title']] <=> [text_date($b), $metadata[$b]['title']]);
    $tags[$key] = [
        'key'     => $key,
        'title'   => $tags_data[$key]['title'] ?? ucfirst(str_replace('-', ' ', $key)),
        'summary' => $tags_data[$key]['summary'] ?? '',
        'members' => $tag['members'],
    ];
}
uasort($tags, fn($a, $b) => strcasecmp($a['title'], $b['title']));

// People and organisations: who wrote the texts and who received them. articles/people.json gives each a key, a
// "name", a "short" name (for "Bosscha → Treub"), a "kind" (person or organisation) and optionally a "description"
// and a "wikidata" id; an article names them by key in "from" and "to". Each has a page at /people/<key> listing what
// they wrote and received, in date order (people.php). Keyed by key, with 'from' and 'to' lists of slugs.
$people = [];
foreach ($sources['people'] ?? [] as $key => $p) {
    $people[$key] = [
        'key'         => (string) $key,
        'name'        => $p['name'] ?? $key,
        'short'       => $p['short'] ?? ($p['name'] ?? $key),
        'kind'        => $p['kind'] ?? 'person',
        'description' => $p['description'] ?? '',
        'wikidata'    => $p['wikidata'] ?? '',
        'from'        => [],
        'to'          => [],
    ];
}
foreach ($metadata as $slug => $meta) {
    foreach (['from', 'to'] as $role) {
        foreach ($meta[$role] as $key) {
            if (!isset($people[$key])) {
                error_log("Plain Old Text: article '$slug' names '$key' in \"$role\", who is not in people.json");
                continue;
            }
            $people[$key][$role][] = $slug;
        }
    }
}
foreach ($people as $key => $p) {
    foreach (['from', 'to'] as $role) {
        usort($people[$key][$role], fn($a, $b) => [text_date($a), $metadata[$a]['title']] <=> [text_date($b), $metadata[$b]['title']]);
    }
}

foreach ($collections as $key => $c) {
    if (!$c['members']) {
        unset($collections[$key], $collection_ids[$c['id']]);
        continue;
    }
    $c['edition_members'] = $c['members'];
    if ($c['order'] === 'date') {
        // Parts without a sort date that aren't letters (a preface) first, then the letters by date, then any
        // undated letters; each in edition order where they tie
        $rank = function ($slug) use ($metadata) {
            $m = $metadata[$slug];
            if ($m['date_sort']) {
                return [1, $m['date_sort']];
            }
            return [$m['category'] === 'letter' ? 2 : 0, ''];
        };
        $edition = array_flip($c['members']);
        usort($c['members'], function ($a, $b) use ($rank, $edition) {
            [$ra, $da] = $rank($a);
            [$rb, $db] = $rank($b);
            // Dates as strings: "1628" (a year alone) before "1628-04-16"
            return [$ra, strcmp($da, $db), $edition[$a]] <=> [$rb, 0, $edition[$b]];
        });
        $collections[$key]['members'] = $c['members'];
    }
    $collections[$key]['edition_members'] = $c['edition_members'];
    // The byline and date are the first part's; the category is the one most of its parts have (a collection of
    // letters whose first part is its folder cover is still letters)
    $first = $metadata[$c['members'][0]];
    $part_categories = array_count_values(array_map(fn($slug) => $metadata[$slug]['category'], $c['members']));
    arsort($part_categories);
    $collections[$key] += [
        'pub'       => $first['pub'],
        'author'    => $c['main_author'] ?: $first['author'],
        'date'      => $first['date'],
        'sort_date' => $first['sort_date'],
        'category'  => array_key_first($part_categories),
    ];
}

// Archives: the fonds the archival collections were transcribed from. articles/archives.json gives each a key, its
// "repository" and "place", its "title", a "short_title", its "toegang" (the archive's number at the repository) and a
// "summary"; a collection names it in "archive", with its "inventory" number (inv.nr.). /archives lists them by
// repository and toegang, each with its collections by inventory number (archives.php). Keyed by key, with 'members',
// a list of collection keys.
$archives = [];
foreach ($sources['archives'] ?? [] as $key => $a) {
    $archives[$key] = [
        'key'         => (string) $key,
        'repository'  => $a['repository'] ?? '',
        'place'       => $a['place'] ?? '',
        'title'       => $a['title'] ?? $key,
        'short_title' => $a['short_title'] ?? ($a['title'] ?? $key),
        'toegang'     => (string) ($a['toegang'] ?? ''),
        'summary'     => $a['summary'] ?? '',
        'members'     => [],
    ];
}
foreach ($collections as $key => $c) {
    if ($c['archive'] === null) {
        continue;
    }
    if (!isset($archives[$c['archive']])) {
        error_log("Plain Old Text: collection '$key' names archive '{$c['archive']}', which is not in archives.json");
        $collections[$key]['archive'] = null;
        continue;
    }
    $archives[$c['archive']]['members'][] = $key;
}
foreach ($archives as $key => $a) {
    usort($a['members'], fn($x, $y) => strnatcmp((string) $collections[$x]['inventory'], (string) $collections[$y]['inventory']));
    $archives[$key]['members'] = $a['members'];
}
uasort($archives, fn($a, $b) => [$a['repository'], (int) $a['toegang']] <=> [$b['repository'], (int) $b['toegang']]);

// "Newly added", unless set above: the article or collection added last, by the times in added.json, which
// build-articles.sh takes from git (the commit that added each data.json; for one not yet committed, its
// modification time). A collection counts as added when its newest part was.
if ($newly_added === null) {
    $added = $sources['added'] ?: [];
    $newest = null;
    foreach ($metadata as $slug => $meta) {
        $time = $added[$slug] ?? null;
        if ($time !== null && ($newest === null || $time > $newest)) {
            $newest = $time;
            $newly_added = $meta['collection'] !== null ? $collections[$meta['collection']]['id'] : $meta['id'];
        }
    }
}

// After a summary in data.json or collections.json, which are generated, not written by an editor
function summary_note()
{
    return ' <span class="summary-note sans">[This is an automatically generated summary]</span>';
}

// The notice shown with every English translation, naming who hasn't checked it by the language of the text
function translation_note($language)
{
    $checkers = ['Latin' => 'a Latinist', 'German' => 'a Germanist'];
    $checker = $checkers[$language] ?? 'a specialist';
    return "This English translation was machine translated and has not been checked by $checker.";
}

// Tufte sidenote

function sn($html)
{
    static $n = 0;
    $id = 'sn-' . ++$n;
    return '<label for="' . $id . '" class="margin-toggle sidenote-number"></label>'
        . '<input type="checkbox" id="' . $id . '" class="margin-toggle"/>'
        . '<span class="sidenote">' . $html . '</span>';
}

// Tufte margin note: unnumbered, shown behind a ⊕ toggle on narrow screens
function mn($html)
{
    static $n = 0;
    $id = 'mn-' . ++$n;
    return '<label for="' . $id . '" class="margin-toggle">&#8853;</label>'
        . '<input type="checkbox" id="' . $id . '" class="margin-toggle"/>'
        . '<span class="marginnote">' . $html . '</span>';
}