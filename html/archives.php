<?php
// ./html/archives.php
// Archives (loaded in data.php from articles/archives.json): /archives lists the repositories and their fonds, each
// with the collections transcribed from it by inventory number, and archive_line() names a collection's archival
// reference under its dateline ("Noord-Hollands Archief, toegang 444, inv.nr. 165").

// A collection's archival reference, linked to its fonds on /archives; '' for a collection not from an archive
function archive_line($c)
{
    global $archives;
    if (empty($c['archive']) || !isset($archives[$c['archive']])) {
        return '';
    }
    $a = $archives[$c['archive']];
    return '<p class="archive-line sans"><a href="/archives#' . h($a['key']) . '">' . h($a['repository'])
        . ', toegang ' . h($a['toegang']) . ($c['inventory'] !== null ? ', inv.nr. ' . h($c['inventory']) : '')
        . '</a></p>';
}

function render_archive_list()
{
    global $archives, $collections, $site_name;
    $title = 'Archives';
    $pub_name = $site_name;
    $body_class = 'page-collection page-archives';
    $current_page = 'archives';

    $sections = '';
    $repository = null;
    foreach ($archives as $key => $a) {
        if (!$a['members']) {
            continue;
        }
        if ($a['repository'] !== $repository) {
            $repository = $a['repository'];
            $sections .= '<h2>' . h($a['repository']) . ($a['place'] ? ', ' . h($a['place']) : '') . '</h2>';
        }
        $items = '';
        foreach ($a['members'] as $ckey) {
            $c = $collections[$ckey];
            $n = count($c['members']);
            $items .= '<li><p class="contents-entry">'
                . ($c['inventory'] !== null ? '<span class="archive-inventory sans">inv.nr. ' . h($c['inventory']) . '</span> ' : '')
                . '<a href="/stable/' . h($c['id']) . '">' . h($c['title']) . '</a>'
                . ' <span class="contents-page sans">' . $n . ' ' . ($n === 1 ? 'text' : 'texts') . '</span></p>'
                . ($c['subtitle'] ? '<p class="contents-reference sans">' . h($c['subtitle']) . '</p>' : '')
                . '</li>';
        }
        $sections .= '<section class="archive-fonds" id="' . h($key) . '">'
            . '<h3>' . h($a['short_title']) . ' <span class="contents-page sans">toegang ' . h($a['toegang']) . '</span></h3>'
            . ($a['title'] !== $a['short_title'] ? '<p class="archive-title sans">' . h($a['title']) . '</p>' : '')
            . ($a['summary'] ? '<p>' . inline_markdown($a['summary']) . '</p>' : '')
            . '<ol class="collection-contents">' . $items . '</ol></section>';
    }
    $content = '<h1>Archives</h1><p class="subtitle">Collections transcribed from archival sources, by archive and inventory number</p>'
        . ($sections ?: '<p>No archival collections yet.</p>');

    include(__DIR__ . '/layout.php');
}
