<?php
// ./html/tags.php
// Tags (loaded in data.php): /tags lists them, /tags/<key> lists a tag's articles in date order, across collections,
// and tag_line() shows an article's tags under its dateline.

// "Tagged The Œuvres complètes of Christiaan Huygens", under an article's dateline; '' for none
function tag_line($keys)
{
    global $tags;
    $links = [];
    foreach ($keys as $key) {
        if (isset($tags[$key])) {
            $links[] = '<a href="/tags/' . h($key) . '">' . h($tags[$key]['title']) . '</a>';
        }
    }
    return $links ? '<p class="tag-line sans">Tagged ' . implode(', ', $links) . '</p>' : '';
}

// One entry in a tag's list: the title, then the date and where it is from (its collection), then the summary
function tag_entry($slug)
{
    global $metadata, $collections;
    $part = $metadata[$slug];
    $c = $part['collection'] !== null ? $collections[$part['collection']] : null;
    $reference = array_filter([
        h($part['date_written'] ?: $part['date']),
        $c ? '<a href="/stable/' . h($c['id']) . '">' . h($c['short_title'] ?: $c['title']) . '</a>' : h($part['pub']),
    ]);
    return '<li><p class="contents-entry"><a href="/stable/' . h($part['id']) . '">' . h($part['title']) . '</a></p>'
        . '<p class="contents-reference sans">' . implode(' &middot; ', $reference) . '</p>'
        . ($part['summary'] ? '<p class="contents-summary">' . inline_markdown($part['summary']) . summary_note() . '</p>' : '')
        . '</li>';
}

function render_tag($key)
{
    global $tags, $site_name;
    $t = $tags[$key];
    $title = $t['title'];
    $pub_name = $site_name;
    $body_class = 'page-collection page-tag';
    $current_page = 'tags';
    $n = count($t['members']);

    $content = '<h1>' . h($t['title']) . '</h1>'
        . '<p class="subtitle">' . $n . ' ' . ($n === 1 ? 'text' : 'texts') . ', by date &middot; <a href="/tags">All tags</a></p>'
        . ($t['summary'] ? '<p>' . inline_markdown($t['summary']) . '</p>' : '')
        . '<ol class="collection-contents">' . implode('', array_map('tag_entry', $t['members'])) . '</ol>';

    include(__DIR__ . '/layout.php');
}

function render_tag_list()
{
    global $tags, $site_name;
    $title = 'Tags';
    $pub_name = $site_name;
    $body_class = 'page-collection page-tag';
    $current_page = 'tags';

    $items = '';
    foreach ($tags as $key => $t) {
        $n = count($t['members']);
        $items .= '<li><p class="contents-entry"><a href="/tags/' . h($key) . '">' . h($t['title']) . '</a>'
            . ' <span class="contents-page sans">' . $n . ' ' . ($n === 1 ? 'text' : 'texts') . '</span></p>'
            . ($t['summary'] ? '<p class="contents-summary">' . inline_markdown($t['summary']) . '</p>' : '') . '</li>';
    }
    $content = '<h1>Tags</h1><p class="subtitle">Threads that run across the collections</p>'
        . ($items ? '<ol class="collection-contents">' . $items . '</ol>' : '<p>No tags yet.</p>');

    include(__DIR__ . '/layout.php');
}
