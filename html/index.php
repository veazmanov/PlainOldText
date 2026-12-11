<?php
// ./html/index.php
require_once('data.php');
require_once('citation.php');
require_once('card_scan.php');
require_once('notes.php');
require_once('search.php');
require_once('commentary.php');
require_once('tags.php');
require_once('people.php');

$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Let PHP's built-in dev server serve static files (css, images) directly.
if (php_sapi_name() === 'cli-server' && $request_uri !== '/' && is_file(__DIR__ . $request_uri)) {
    return false;
}
$clean_uri = ltrim($request_uri, '/');
$clean_uri = str_replace(['../', '..\\'], '', $clean_uri);

// 1. Home page: the catalogue
if ($clean_uri === "" || $clean_uri === "index.php") {
    render_catalogue();
    exit;
}

// 2. The catalogue's old address, kept for existing links
if ($clean_uri === "catalogue") {
    $query = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
    header("Location: /" . ($query ? "?$query" : ""), true, 301);
    exit;
}

// 2a. Full-text search (search.php)
if ($clean_uri === "search") {
    render_search();
    exit;
}

// 2b. Commentary on the articles (commentary.php)
if ($clean_uri === "commentary") {
    render_commentary_list();
    exit;
}
if (preg_match('#^commentary/([0-9a-hjkmnp-tv-z]{5})$#i', $clean_uri, $m)) {
    render_commentary(strtolower($m[1]));
    exit;
}

// 2c. Tags: threads across collections (tags.php)
if ($clean_uri === "tags") {
    render_tag_list();
    exit;
}
if (preg_match('#^tags/([a-z0-9-]+)$#', $clean_uri, $m)) {
    if (!isset($tags[$m[1]])) {
        http_response_code(404);
        render_404();
        exit;
    }
    render_tag($m[1]);
    exit;
}

// 2d. People and organisations: who wrote and received the texts (people.php)
if ($clean_uri === "people") {
    render_people_list();
    exit;
}
if (preg_match('#^people/([a-z0-9-]+)$#', $clean_uri, $m)) {
    if (!isset($people[$m[1]])) {
        http_response_code(404);
        render_404();
        exit;
    }
    render_person($m[1]);
    exit;
}

// 3. About Page Route
if ($clean_uri === "about") {
    $title = "About";
    $pub_name = $site_name;

    ob_start();
    $current_page = 'about';
    include(__DIR__ . '/about.php');
    $content = ob_get_clean();

    include(__DIR__ . '/layout.php');

    exit;
}

// 4. Contribute Page Route
if ($clean_uri === "contribute") {
    $title = "Contribute";
    $pub_name = $site_name;

    ob_start();
    $current_page = 'contribute';
    include(__DIR__ . '/contribute.php');
    $content = ob_get_clean();

    include(__DIR__ . '/layout.php');

    exit;
}

// 5a. A card-sized image of the article's first scan, for the catalogue (see card_scan.php)
if (preg_match('#^stable/([0-9a-hjkmnp-tv-z]{5})/card$#i', $clean_uri, $m)) {
    $slug = $stable_ids[strtolower($m[1])] ?? null;
    if ($slug === null) {
        http_response_code(404);
        exit;
    }
    serve_card_scan($slug);
}

// 5. Stable Route: /stable/<id>, /stable/<id>/scans with the original scans open, and
// /stable/<id>/markdown with the plain-text source (all take ?edition=<id>). This is each article's canonical URL.
// A collection's id leads to its contents page.
if (preg_match('#^stable/([0-9a-hjkmnp-tv-z]{5})(/scans|/markdown)?$#i', $clean_uri, $m)) {
    $collection_key = $collection_ids[strtolower($m[1])] ?? null;
    if ($collection_key !== null && empty($m[2])) {
        render_collection($collection_key);
        exit;
    }
    $slug = $stable_ids[strtolower($m[1])] ?? null;
    if ($slug === null) {
        http_response_code(404);
        render_404();
        exit;
    }
    $view = $m[2] ?? '';
    if ($view === '/markdown') {
        render_markdown($slug);
    } else {
        render_article($slug, $view === '/scans');
    }
    exit;
}

// 6. Old scans URL: /photocopy/<slug> now lives at /stable/<id>/scans
if (preg_match('#^photocopy/(.+)$#', $clean_uri, $m) && isset($metadata[$m[1]])) {
    redirect_to_stable($m[1], '/scans');
}

// 7. Old slug URLs: /<slug>, /<slug>/scans and /<slug>/markdown redirect to their stable URLs
if (preg_match('#^(.+?)(/scans|/markdown)?$#', $clean_uri, $m) && isset($metadata[$m[1]])) {
    redirect_to_stable($m[1], $m[2] ?? '');
}

// Fallback 404
http_response_code(404);
render_404();

// ---- Render Functions ----

// Permanently redirect to an article's stable URL, keeping the query string (?edition=).
function redirect_to_stable($slug, $suffix = '')
{
    global $metadata;
    $query = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: /stable/' . $metadata[$slug]['id'] . $suffix . ($query !== '' ? '?' . $query : ''), true, 301);
    exit;
}

// The plain-text source of an article's edition (?edition=<id>), or a 404 if it has none.
function render_markdown($slug)
{
    $edition = pick_edition(article_editions($slug));
    if (!$edition || !$edition['md']) {
        http_response_code(404);
        render_404();
        return;
    }
    header('Content-Type: text/plain; charset=utf-8');
    readfile($edition['md']);
}

// The catalogue cards: one per article, except that the parts of a collection share one card.
function get_compiled_links()
{
    global $metadata, $collections, $people;
    $links = [];
    $parts = [];

    foreach ($metadata as $uri => $meta) {
        $article = get_article_preview($uri);
        $link = $meta + [
            'uri' => $uri,
            'id' => $meta['id'],
            'card_scan' => card_scan_url($uri),
            'excerpt' => $article['excerpt'],
            'words' => $article['words'],
            // For the author filter: the people it is from (people.json), or else its author as the text gives it; a
            // newspaper piece (or anything else unsigned) is anonymous
            'authors' => $meta['from']
                ? array_map(fn($key) => $people[$key]['name'] ?? $key, $meta['from'])
                : [$meta['author'] ?: 'Anonymous'],
        ];
        if ($meta['collection'] !== null) {
            $parts[$meta['collection']][] = $link;
        } else {
            $links[] = $link;
        }
    }

    foreach ($collections as $key => $c) {
        $links[] = [
            // The byline names the author, as the publication is the card's title
            'pub' => $c['author'] ?: $c['pub'],
            'is_collection' => true,
            // Its author (unless only its editor) and its parts' authors, so letters by several hands show under each
            'authors' => array_values(array_unique(array_merge(
                $c['author'] && empty($c['author_is_editor']) ? [$c['author']] : [],
                array_merge(...array_column($parts[$key], 'authors'))
            ))),
            // For the tag filter: the collection's tags and its parts' own (a part's tags include its collection's)
            'tags' => array_values(array_unique(array_merge(...array_column($parts[$key], 'tags')))),
            'parts' => count($parts[$key]),
            'card_scan' => null,
            'excerpt' => null,
            'words' => array_sum(array_column($parts[$key], 'words')),
            // Searching for a part's title or summary finds its collection
            'search_extra' => implode(' ', array_merge(
                array_column($parts[$key], 'title'),
                array_column($parts[$key], 'summary')
            )),
        ] + $c;
    }

    return $links;
}

// The edition named by ?edition=, or the default (first) one; null if there are none.
function pick_edition($editions)
{
    $id = $_GET['edition'] ?? '';
    return $editions[$id] ?? (reset($editions) ?: null);
}

// Opening text and word count of an article's default edition, for catalogue cards, worked out at build time
// (article_preview() in sources.php)
function get_article_preview($uri)
{
    global $article_files;
    return [
        'excerpt' => $article_files[$uri]['excerpt'] ?? null,
        'words'   => $article_files[$uri]['words'] ?? 0,
    ];
}

function render_catalogue()
{
    global $site_name, $categories, $tags, $last_edited, $newly_added, $stable_ids, $metadata, $collection_ids, $collections;
    $links = get_compiled_links();
    // Articles or collections shown above the cards, by label
    $spotlight = [];
    foreach (['Newly added' => $newly_added, 'Last edited' => $last_edited] as $label => $id) {
        $item = $metadata[$stable_ids[$id] ?? ''] ?? $collections[$collection_ids[$id] ?? ''] ?? null;
        if ($item) {
            $spotlight[$label] = $item;
        }
    }
    $current_page = 'catalogue';
    include(__DIR__ . '/catalogue.php');
}

// HTML for a short string with Markdown *italics* and [links](url), escaped otherwise.
function inline_markdown($s)
{
    $s = htmlspecialchars((string) $s);
    $s = preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $s);
    return preg_replace('/\[([^\]]+)\]\((https?:[^)\s]+)\)/', '<a href="$2">$1</a>', $s);
}

// The note about where a text comes from, in the panel behind the "i": labelled paragraphs ("Cite as: …") for those
// of $fields that $record has. "source": the original edition; "transcribed_from": the copy actually transcribed;
// "english_translation": what the translation here is, and the published one (collections.json);
// "copyright": why the text is free to reproduce (data.json, collections.json); "method": how a collection's
// parts were ordered and dated; "date_note": how a letter's sort date was arrived at; "date_to_check": what is unsure.
// $url: the page's stable URL, if any, put after the "Cite as" entry as "; Transcription available at: <url>" (and copied
// with it), in place of the entry's final period.
function source_note($record, $fields = ['source', 'transcribed_from', 'copyright'], $url = null)
{
    $labels = ['source' => 'Cite as', 'transcribed_from' => 'Transcribed from', 'conventions' => 'Conventions', 'copyright' => 'Copyright',
        'english_translation' => 'English translation', 'method' => 'Method', 'date_note' => 'Method', 'date_to_check' => 'To check'];
    $paras = '';
    foreach ($fields as $field) {
        if (trim((string) ($record[$field] ?? '')) !== '') {
            if ($field === 'source') {
                // The entry on its own, for the "Copy" button after it (toggles.js), which copies it without the label
                $entry = rtrim($record[$field]);
                $online = '';
                if ($url !== null) {
                    // Its final period goes, also one inside closing *italics*
                    $entry = preg_replace('/\.(\**)$/', '$1', $entry);
                    $online = '; Transcription available at: <a href="' . h($url) . '">' . h($url) . '</a>';
                }
                $paras .= '<p><span class="sans">' . $labels[$field] . ':</span> <span id="source-citation">'
                    . inline_markdown($entry) . $online . '</span></p>'
                    . '<button type="button" class="cite-copy" data-target="source-citation" hidden>Copy</button>';
            } else {
                $paras .= '<p><span class="sans">' . $labels[$field] . ':</span> ' . inline_markdown($record[$field]) . '</p>';
            }
        }
    }
    return $paras;
}

// The dateline under a title: its parts (HTML), separated by middots
function dateline($parts)
{
    return '<p class="dateline sans">'
        . implode(' <span class="dateline-sep" aria-hidden="true">&middot;</span> ', array_filter($parts))
        . '</p>';
}

// The top of a page about a text (partials/info_panel.php): the title with the "i" beside it, then the dateline, then
// the panel the "i" opens. $info: "title" and "dateline" (HTML), and any of "context" (HTML: a line under the dateline,
// such as the collection), "summary", "source_note" (HTML), "citation" (HTML), "source_url", "markdown_url",
// "github_url" and "map_url" (a map icon under the "i").
function info_panel($info)
{
    $info += array_fill_keys(['context', 'summary', 'source_note', 'citation', 'source_url', 'markdown_url', 'github_url', 'map_url'], null);
    ob_start();
    include __DIR__ . '/partials/info_panel.php';
    return ob_get_clean();
}

// A built article's editorial note (::: {.editorial-note} in its .md) and the rest of it: [the note's inner HTML,
// the HTML without the note].
function split_editorial_note($html)
{
    if (!preg_match('#<div class="editorial-note">(.*?)</div>#s', $html, $m, PREG_OFFSET_CAPTURE)) {
        return ['', $html];
    }
    return [trim($m[1][0]), substr_replace($html, '', $m[0][1], strlen($m[0][0]))];
}

// A collection's contents page: its title, then each part with its pages and summary. Its source edition, the copy
// transcribed, why the texts are in the public domain and its citation are behind the "i" beside the title. A
// collection in date order lists the edition's own order at ?order=edition.
function render_collection($key)
{
    global $metadata, $collections, $site_name, $site_url, $github_repo;
    $c = $collections[$key];
    $title = $c['title'];
    $pub_name = $site_name;
    $body_class = 'page-article page-collection';

    $by_edition = $c['order'] === 'date' && ($_GET['order'] ?? '') === 'edition';
    $order_switch = $c['order'] === 'date'
        ? '<p class="contents-order sans">' . ($by_edition
            ? '<a href="/stable/' . h($c['id']) . '">By date</a> &middot; <span aria-current="true">Edition order</span>'
            : '<span aria-current="true">By date</span> &middot; <a href="/stable/' . h($c['id']) . '?order=edition">Edition order</a>')
            . '</p>'
        : '';

    $items = '';
    foreach ($by_edition ? $c['edition_members'] : $c['members'] as $slug) {
        $part = $metadata[$slug];
        $items .= '<li><p class="contents-entry"><a href="/stable/' . h($part['id']) . '">' . h($part['title']) . '</a>'
            . (!$c['short_title'] && $part['page'] ? ' <span class="contents-page sans">' . page_reference($part['page']) . '</span>' : '')
            . '</p>'
            . ($c['short_title'] ? contents_reference($c, $part) : '')
            . ($part['summary'] ? '<p class="contents-summary">' . inline_markdown($part['summary']) . summary_note() . '</p>' : '') . '</li>';
    }

    $content = info_panel([
        'title'       => '<h1>' . h($c['title']) . '</h1>'
            . ($c['subtitle'] ? '<p class="subtitle">' . h($c['subtitle']) . '</p>' : ''),
        'dateline'    => dateline([
            '<span class="dateline-pub">' . h($c['archive_ref'] ?: ($c['author'] ?: $c['pub'])) . '</span>',
            '<span>' . h($c['date']) . '</span>',
            $c['scans_total'] ? '<span>' . scans_transcribed($c) . '</span>' : '',
        ]),
        'summary'     => $c['summary'],
        'source_note' => gemini_links(source_note($c, ['source', 'english_translation', 'transcribed_from', 'conventions', 'copyright', 'method'], $site_url . '/stable/' . $c['id']) . status_summary($c) . date_checks($c)),
        'citation'    => chicago_book_citation(['author' => $c['author'], 'author_is_editor' => $c['author_is_editor'], 'source_url' => $c['source_url'] ?: $metadata[$c['members'][0]]['source_url']] + $metadata[$c['members'][0]], $c['title'], $site_url . '/stable/' . $c['id']),
        'github_url'  => $github_repo . '/blob/main/articles/collections.json',
        'map_url'     => $c['map'],
    ]) . '<h2>Contents</h2>' . $order_switch . '<ol class="collection-contents">' . $items . '</ol>';

    include(__DIR__ . '/layout.php');
}

// For a collection with scans_total: "19 of 252 scans transcribed"
function scans_transcribed($c)
{
    return number_format($c['scans_transcribed']) . ' of ' . number_format($c['scans_total']) . ' scans transcribed';
}

// In a collection's panel: the letters whose dates are still to be checked, each with its question
function date_checks($c)
{
    global $metadata;
    $items = '';
    foreach ($c['members'] as $slug) {
        $part = $metadata[$slug];
        if ($part['date_to_check']) {
            $items .= '<li><a href="/stable/' . h($part['id']) . '">' . h($part['title']) . '</a>: ' . h($part['date_to_check']) . '</li>';
        }
    }
    return $items ? '<p><span class="sans">To check:</span></p><ul class="date-checks">' . $items . '</ul>' : '';
}

// Under a part on its collection's contents: a letter's writer and addressee, then where it is in the edition, so
// that a citation of the printed page can be followed: Bartsch → Müller · NK 4, p. 97
function contents_reference($c, $part)
{
    $surname = fn($name) => preg_replace('/^.*\s/', '', trim($name));
    // The short names of its people (people.json), or else the last word of its author and recipient
    $from = $part['from'] ? people_names($part['from'], 'short', false) : ($part['author'] ? h($surname($part['author'])) : '');
    $to = $part['to'] ? people_names($part['to'], 'short', false) : ($part['recipient'] ? h($surname($part['recipient'])) : '');
    $page = $part['page'] ? $c['short_title'] . ', ' . page_reference($part['page']) : '';
    return '<p class="contents-reference sans">'
        . implode(' &middot; ', array_filter([
            $from !== '' && $to !== '' ? $from . ' &rarr; ' . $to : '',
            $page,
        ]))
        . '</p>';
}

// Under an article's dateline: how far its transcription has been checked ($statuses in data.php); '' for none
function status_line($status)
{
    global $statuses;
    return isset($statuses[$status]) ? '<p class="status-line status-' . h($status) . ' sans">' . h($statuses[$status]) . '</p>' : '';
}

// In a collection's panel: how many of its parts are at each status ("Status: 63 of 63 are draft transcriptions…")
function status_summary($c)
{
    global $metadata, $statuses;
    $counts = array_count_values(array_filter(array_map(fn($slug) => $metadata[$slug]['status'], $c['members'])));
    $total = count($c['members']);
    $lines = [];
    foreach ($statuses as $status => $label) {
        if (!empty($counts[$status])) {
            $lines[] = ($counts[$status] === $total ? 'All ' . $total : $counts[$status] . ' of ' . $total) . ': ' . lcfirst($label);
        }
    }
    return $lines ? '<p><span class="sans">Status:</span> ' . h(implode('; ', $lines)) . '.</p>' : '';
}

// An article's "page" as it is shown (HTML): page numbers get "p." or "pp." ("p.&nbsp;97", "pp.&nbsp;3–4"); anything
// else, such as the photographs or scans of archive material ("photos 1–2", "scans 84–85"), is shown as it is
function page_reference($page)
{
    $page = trim((string) $page);
    if (!preg_match('/^[\[\]\dIVXLCDMivxlcdm.,–\-\s]+$/u', $page)) {
        return h($page);
    }
    return (preg_match('/[–,-]/u', $page) ? 'pp.' : 'p.') . '&nbsp;' . h($page);
}

// "Part of <collection>" under an article's dateline, and links to the previous and next parts after its text.
function collection_nav($uri)
{
    global $metadata, $collections;
    $key = $metadata[$uri]['collection'];
    if ($key === null) {
        return [null, ''];
    }
    $c = $collections[$key];
    $i = array_search($uri, $c['members'], true);
    $prev = $c['members'][$i - 1] ?? null;
    $next = $c['members'][$i + 1] ?? null;

    $nav = '<nav class="part-nav sans" aria-label="' . h($c['title']) . '">'
        . '<span class="part-prev">' . ($prev ? '<a rel="prev" href="/stable/' . h($metadata[$prev]['id']) . '">&larr; ' . h($metadata[$prev]['title']) . '</a>' : '') . '</span>'
        . '<a class="part-contents" href="/stable/' . h($c['id']) . '">Contents</a>'
        . '<span class="part-next">' . ($next ? '<a rel="next" href="/stable/' . h($metadata[$next]['id']) . '">' . h($metadata[$next]['title']) . ' &rarr;</a>' : '') . '</span>'
        . '</nav>';
    return [$c, $nav];
}

function render_article($uri, $scans_open = false)
{
    global $metadata, $collections, $articles_base, $site_name, $site_url, $github_repo;
    $meta = $metadata[$uri];
    // The article's stable URL, which its citation, links and canonical tag use
    $slug_url = '/stable/' . $meta['id'];
    $canonical_url = $site_url . $slug_url;

    $scans = array_map(
        fn($file) => 'https://oldnews-photos.vjbe.net/' . rawurlencode($uri) . '/' . rawurlencode($file),
        $meta['scans']
    );
    // Scans are page images on the photo host, or one PDF (scans_pdf)
    $scans_pdf = $meta['scans_pdf'];
    $has_scans = !empty($scans) || $scans_pdf;
    if ($scans_open && !$has_scans) {
        header('Location: ' . $slug_url);
        exit;
    }

    $editions = article_editions($uri);
    $edition = pick_edition($editions);
    $edition_id = $edition ? array_search($edition, $editions, true) : null;
    // Keep a non-default edition in the article's links (?edition=<id>)
    $edition_query = ($edition_id !== null && $edition_id !== array_key_first($editions))
        ? '?edition=' . rawurlencode($edition_id) : '';
    // An English translation is shown instead of the text by default, with the text under each paragraph on request
    // (paragraph_tools()); ?view=original shows the text alone and
    // ?view=both the two side by side
    $translation = article_translation($uri);
    if ($translation && (!empty($_GET['translation']) || !empty($_GET['original']))) {
        // The old ?translation=1 and ?original=1 showed the two side by side, as ?view=both now does
        header('Location: ' . ($scans_open ? $slug_url . '/scans' : $slug_url) . $edition_query . ($edition_query ? '&' : '?') . 'view=both', true, 301);
        exit;
    }
    $view = null;
    if ($translation && $edition) {
        $view = in_array($_GET['view'] ?? '', ['original', 'both'], true) ? $_GET['view'] : 'translation';
    }
    $translation_shown = $view === 'both';
    $translation_only = $view === 'translation';
    // The query for each view, with the edition (the citation keeps only the edition)
    $view_query = fn($v) => $edition_query . ($v === 'original' || $v === 'both' ? ($edition_query ? '&' : '?') . 'view=' . $v : '');
    // The edition and view, kept in the page's own links
    $page_query = $view_query($view);
    $title = $meta['title'];
    $pub_name = $meta['pub'];
    // "Original scans" goes to the scans view, or back to the text when the scans are open
    $photo_link = ($scans_open ? $slug_url : $slug_url . '/scans') . $page_query;
    // The view switch: the translation, the text (labelled with its language) or both
    $view_links = [];
    if ($view !== null) {
        foreach (['translation' => 'English', 'original' => $meta['language'] ?: 'Original', 'both' => 'Both'] as $v => $label) {
            $view_links[$v] = ['label' => $label, 'url' => ($scans_open ? $slug_url . '/scans' : $slug_url) . $view_query($v)];
        }
    }
    // Commentary on this article: a link to it, or to the list when there is more than one
    $commentary = commentary_on($meta['id']);
    $commentary_link = count($commentary) === 1 ? '/commentary/' . array_key_first($commentary) : '/commentary';
    $article_header_partial = __DIR__ . '/partials/article_header.php';

    if ($edition) {
        $content = file_get_contents($translation_only ? $translation['html'] : $edition['html']);
    } else {
        $content = "
        <div style='padding: 1.5rem; border-radius: 4px;'>
            <h3>Transcription Pending</h3>
            <p>The text for this article is still processing in our digital humanities pipeline.</p>"
            . ($has_scans ? "
            <p>In the meantime, you can read the <a href='$slug_url/scans'>original scans</a>.</p>" : '') . "
        </div>";
    }

    // Lift the article's first heading out to be the page's title, with the "i" beside it.
    $article_title_html = null;
    if ($edition) {
        [$article_title_html, $content] = lift_article_title($content);
    }
    if ($article_title_html === null) {
        $article_title_html = '<h1>' . h($title) . '</h1>';
    }

    $source_note = '';

    if ($edition) {
        // One note: the source (from data.json), then how the text was transcribed and the editorial
        // notes of the files shown. The translation alone leaves out the text's, which are about the transcription.
        [$file_note, $content] = split_editorial_note($content);
        $source_note = source_note($meta, $translation_only ? ['source', 'date_note', 'date_to_check'] : ['source', 'transcribed_from', 'date_note', 'date_to_check'], $site_url . $slug_url)
            // The collection's transcription conventions, about the text (so not beside a translation alone)
            . ($meta['collection'] !== null && !$translation_only ? source_note($collections[$meta['collection']], ['conventions']) : '')
            . $file_note;
        $content = apply_editor_notes($content, $meta['notes'], $translation_only ? 'translation' : $edition_id);
        if ($translation_shown) {
            [$translation_note, $translation_html] = split_editorial_note(file_get_contents($translation['html']));
            $source_note .= $translation_note;
            $content = parallel_translation($content, $translation_html, $meta['notes']);
        } elseif ($translation_only) {
            [, $original_html] = lift_article_title(file_get_contents($edition['html']));
            [, $original_html] = split_editorial_note($original_html);
            $original_html = prefix_ids(apply_editor_notes($original_html, $meta['notes'], $edition_id), 'or-');
            $content = paragraph_tools($content, $original_html, $meta, $site_url . $slug_url . $edition_query);
        } elseif ($view === 'original') {
            $content = paragraph_tools($content, null, $meta, $site_url . $slug_url . $edition_query);
        }
    }

    if ($edition) {
        $content .= editor_references($meta['references']);
    }

    [$collection, $part_nav] = collection_nav($uri);
    $content .= $part_nav;

    // The title and what is behind the "i" beside it, at the top of article_header.php
    $info_panel = info_panel([
        'title'        => $article_title_html,
        'dateline'     => dateline([
            '<span class="dateline-pub">' . h($meta['pub']) . '</span>',
            '<span>' . h($meta['date']) . ($meta['page'] ? ', ' . page_reference($meta['page']) : '') . '</span>',
        ]),
        'context'      => ($collection
            ? '<p class="collection-line sans">Part of <a href="/stable/' . h($collection['id']) . '"><em>' . h($collection['title']) . '</em></a></p>'
            : '') . people_line($meta) . status_line($meta['status']) . tag_line($meta['tags']) ?: null,
        'summary'      => $meta['summary'],
        'source_note'  => gemini_links($source_note),
        'citation'     => chicago_citation($meta, $site_url . $slug_url . $edition_query),
        'source_url'   => $meta['source_url'],
        'markdown_url' => ($edition && $edition['md']) ? $slug_url . '/markdown' . $edition_query : null,
        'github_url'   => $github_repo . '/blob/main/articles/' . rawurlencode($uri) . '/'
            . rawurlencode($translation_only ? 'translation.md' : ($edition && $edition['md'] ? basename($edition['md']) : 'main.md')),
        'map_url'      => $meta['map'] ?: ($collection['map'] ?? null),
    ]);

    include(__DIR__ . '/layout.php');
    exit();
}

// An article's first heading, lifted out to be the page's title: [the heading or null, the rest]
function lift_article_title($html)
{
    if (preg_match('/<h([1-3])\b[^>]*>.*?<\/h\1>/is', $html, $m, PREG_OFFSET_CAPTURE)
        && trim(strip_tags(substr($html, 0, $m[0][1]))) === '') {
        return [$m[0][0], substr($html, $m[0][1] + strlen($m[0][0]))];
    }
    return [null, $html];
}

// The text and its translation side by side, without their editorial notes (see split_editorial_note): a row per
// block (paragraph, heading, list…) with the text's block beside the translation's, then both sets of footnotes. The translation gets its
// editor's notes (edition "translation") and its ids prefixed with tr-, so they don't clash with the text's.
function parallel_translation($html, $translation_html, $notes)
{
    $translation_html = apply_editor_notes($translation_html, $notes, 'translation');
    $translation_html = prefix_ids($translation_html, 'tr-');

    $text = parallel_blocks($html, false);
    $tr = parallel_blocks($translation_html, true);

    $rows = '';
    for ($i = 0, $n = max(count($text['blocks']), count($tr['blocks'])); $i < $n; $i++) {
        $rows .= '<div class="parallel-row" id="p' . ($i + 1) . '"><div class="parallel-text">' . ($text['blocks'][$i] ?? '') . '</div>'
            . '<div class="parallel-translation" lang="en">' . ($tr['blocks'][$i] ?? '') . '</div></div>';
    }

    return '<div class="parallel">' . $rows . '</div>'
        . $text['footnotes'] . $tr['footnotes'];
}

// A single column of the text or translation, with "Latine" ("Show German" and so on in another language) and "Cite" beside each paragraph, in the left margin on
// wide screens; both open under the paragraph. $original_html is the text the translation is paired with by position, as in
// parallel_translation(), with its ids prefixed with or-, and null when the text is what's shown. Its footnotes go with the
// paragraph that cites them, as its footnotes section isn't shown. If the two don't have the same number of blocks, the
// translation is shown without these rather than beside the wrong paragraphs. A paragraph is cited at its own pages (see
// block_pages()), with a link to #p<its position>, which the side-by-side rows have too.
function paragraph_tools($html, $original_html, $meta, $url)
{
    $tr = parallel_blocks($html, false);
    $text = $original_html === null ? $tr : parallel_blocks($original_html, false);
    if (count($tr['blocks']) !== count($text['blocks'])) {
        error_log('Plain Old Text: translation has ' . count($tr['blocks']) . ' blocks, its text ' . count($text['blocks']) . '; not pairing them');
        return $html;
    }

    preg_match_all('#<li\b[^>]*\bid="or-fn(\d+)".*?</li>#s', $text['footnotes'], $m);
    $footnotes = array_combine($m[1], $m[0]);

    $language = h($meta['language'] ?: 'original');
    $lang = ['Latin' => 'la', 'German' => 'de'][$meta['language']] ?? null;
    $page = null;
    $out = '';
    foreach ($tr['blocks'] as $i => $block) {
        $n = $i + 1;
        $original = $text['blocks'][$i];
        $block_page = block_pages($original, $page);
        $refs = [];
        if ($original_html !== null) {
            preg_match_all('/href="#or-fn(\d+)"/', $original, $m);
            $refs = $m[1];
        }
        // Not on a heading, table, or short or line-broken block such as an address, unless a footnote would otherwise be lost
        $reader_text = trim(strip_tags(preg_replace('#<span class="sidenote.*?</span>#s', '', $original)));
        $paragraph = preg_match('/^<(p|blockquote)\b/', $original) && !str_contains($original, '<br')
            && count(preg_split('/\s+/u', $reader_text)) >= 12;
        if (!$paragraph && !$refs) {
            $out .= $block;
            continue;
        }

        $tools = '';
        $panels = '';
        if ($original_html !== null) {
            $original_notes = '';
            foreach ($refs as $ref) {
                if (isset($footnotes[$ref])) {
                    $original_notes .= preg_replace('/^<li\b/', '<li value="' . $ref . '"', $footnotes[$ref]);
                }
            }
            // Latin is offered in Latin; the word stays and darkens while the text is open
            $show = $meta['language'] === 'Latin' ? 'Latine' : 'Show ' . $language;
            $hide = $meta['language'] === 'Latin' ? 'Latine' : 'Hide ' . $language;
            $tools .= '<input type="checkbox" id="original-' . $n . '" class="para-toggle toggle-original"/>'
                . '<label for="original-' . $n . '" class="para-tool sans"><span class="tool-show">' . $show
                . '</span><span class="tool-hide">' . $hide . '</span></label>';
            $panels .= '<div class="original-text"' . ($lang ? ' lang="' . $lang . '"' : '') . '>' . $original
                . ($original_notes ? '<ol class="original-footnotes">' . $original_notes . '</ol>' : '') . '</div>';
        }
        if ($paragraph) {
            $cited = $block_page === null ? $meta : ['page' => $block_page] + $meta;
            $tools .= '<input type="checkbox" id="cite-' . $n . '" class="para-toggle toggle-cite"/>'
                . '<label for="cite-' . $n . '" class="para-tool sans">Cite</label>';
            $panels .= '<div class="para-cite sans"><p id="citation-' . $n . '">' . chicago_citation($cited, $url . '#p' . $n) . '</p>'
                . '<button type="button" class="cite-copy" data-target="citation-' . $n . '" hidden>Copy</button></div>';
        }
        $out .= '<div class="para" id="p' . $n . '">' . $tools . $block . $panels . '</div>';
    }
    return $out . $tr['footnotes'];
}

// The pages a block of the text is on, from the page markers ([]{.page n=10}, <span class="page" data-n="10">) in it and
// before it, "10" or "10–11", or null in a text without them. $page is the page the block starts on, then the one it ends on.
function block_pages($block, &$page)
{
    preg_match_all('/<span class="page[^"]*" data-n="([^"]+)"/', $block, $m);
    if (!$m[1]) {
        return $page;
    }
    // Only tags before the first marker: the block starts on that page
    $starts_there = trim(strip_tags(substr($block, 0, strpos($block, '<span class="page')))) === '';
    $first = $starts_there || $page === null ? $m[1][0] : $page;
    $page = end($m[1]);
    return $first === $page ? $first : $first . '–' . $page;
}

// A prefix on an article's ids and the links to them, for showing a second text on the page
function prefix_ids($html, $prefix)
{
    return preg_replace(['/(?<=\s)(id|for)="/', '/(?<=\s)href="#/'], ['$1="' . $prefix, 'href="#' . $prefix], $html);
}

// An article's HTML split into its top-level blocks: ['blocks' => [html…],
// 'footnotes' => the footnotes section]. With $drop_title, its first h1–h3 (a translation's repeated title) is left out.
function parallel_blocks($html, $drop_title)
{
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="parallel-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    $out = ['blocks' => [], 'footnotes' => ''];
    foreach ($doc->getElementById('parallel-root')->childNodes as $child) {
        if ($child instanceof DOMText && trim($child->data) === '') {
            continue;
        }
        $class = $child instanceof DOMElement ? ' ' . $child->getAttribute('class') . ' ' : '';
        if ($child->nodeName === 'nav' || ($child->nodeName === 'section' && str_contains($class, ' footnotes '))) {
            $out['footnotes'] .= $doc->saveHTML($child);
        } elseif ($drop_title && preg_match('/^h[1-3]$/', $child->nodeName)) {
            $drop_title = false;
        } else {
            $out['blocks'][] = $doc->saveHTML($child);
        }
    }
    return $out;
}

function render_404()
{
    global $site_name;
    $title = "404 Not Found";
    $pub_name = $site_name;
    $content = "<p>We are sorry, but that piece doesn't exist in the archive yet.</p>";
    include(__DIR__ . '/layout.php');
}
