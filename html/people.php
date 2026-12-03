<?php
// ./html/people.php
// People and organisations (loaded in data.php from articles/people.json): /people lists them, /people/<key> lists
// what one wrote and received, by date, across collections, and people_line() names an article's writer and
// addressee under its dateline, linked to their pages.

// The names of people by key, linked to their pages: "J. Bosscha and D. Bierens de Haan"
function people_names($keys, $field = 'name', $link = true)
{
    global $people;
    $names = [];
    foreach ($keys as $key) {
        if (isset($people[$key])) {
            $name = h($people[$key][$field]);
            $names[] = $link ? '<a href="/people/' . h($key) . '">' . $name . '</a>' : $name;
        }
    }
    if (count($names) > 1) {
        $last = array_pop($names);
        return implode(', ', $names) . ' and ' . $last;
    }
    return $names[0] ?? '';
}

// Under an article's dateline: "From J. Bosscha to M. Treub", or "By Johannes Kepler"; '' when it names nobody
function people_line($meta)
{
    $from = people_names($meta['from']);
    $to = people_names($meta['to']);
    if ($from === '' && $to === '') {
        return '';
    }
    $line = $to === '' ? 'By ' . $from : ($from === '' ? 'To ' . $to : 'From ' . $from . ' to ' . $to);
    return '<p class="people-line sans">' . $line . '</p>';
}

function render_person($key)
{
    global $people, $site_name;
    $p = $people[$key];
    $title = $p['name'];
    $pub_name = $site_name;
    $body_class = 'page-collection page-person';

    $count = fn($n) => $n . ' ' . ($n === 1 ? 'text' : 'texts');
    $section = fn($heading, $slugs) => $slugs
        ? '<h2>' . $heading . ' <span class="contents-page sans">' . $count(count($slugs)) . '</span></h2>'
            . '<ol class="collection-contents">' . implode('', array_map('tag_entry', $slugs)) . '</ol>'
        : '';

    $content = '<h1>' . h($p['name']) . '</h1>'
        . '<p class="subtitle"><a href="/people">All people</a>'
        . ($p['wikidata'] ? ' &middot; <a href="https://www.wikidata.org/wiki/' . rawurlencode($p['wikidata']) . '">Wikidata</a>' : '')
        . '</p>'
        . ($p['description'] ? '<p>' . inline_markdown($p['description']) . '</p>' : '')
        . $section('Written by ' . h($p['short']), $p['from'])
        . $section('Addressed to ' . h($p['short']), $p['to']);

    include(__DIR__ . '/layout.php');
}

function render_people_list()
{
    global $people, $site_name;
    $title = 'People';
    $pub_name = $site_name;
    $body_class = 'page-collection page-person';

    // By surname: the short name, with "Van", "De" and the like put after it ("Hoff, Van 't")
    $sort_name = fn($p) => preg_replace("/^((?:van|von|de|du|der|den|'t)\s+)+/i", '', $p['short']);
    $groups = ['person' => [], 'organisation' => []];
    foreach ($people as $key => $p) {
        if ($p['from'] || $p['to']) {
            $groups[$p['kind'] === 'organisation' ? 'organisation' : 'person'][$key] = $p;
        }
    }
    $content = '<h1>People</h1><p class="subtitle">Who wrote the texts here, and who they were addressed to</p>';
    foreach (['person' => 'People', 'organisation' => 'Organisations'] as $kind => $heading) {
        uasort($groups[$kind], fn($a, $b) => strcoll($sort_name($a), $sort_name($b)));
        $items = '';
        foreach ($groups[$kind] as $key => $p) {
            $parts = array_filter([
                $p['from'] ? count($p['from']) . ' from' : '',
                $p['to'] ? count($p['to']) . ' to' : '',
            ]);
            $items .= '<li><p class="contents-entry"><a href="/people/' . h($key) . '">' . h($p['name']) . '</a>'
                . ' <span class="contents-page sans">' . implode(', ', $parts) . '</span></p>'
                . ($p['description'] ? '<p class="contents-summary">' . inline_markdown($p['description']) . '</p>' : '')
                . '</li>';
        }
        if ($items) {
            $content .= '<h2>' . $heading . '</h2><ol class="collection-contents people-list">' . $items . '</ol>';
        }
    }

    include(__DIR__ . '/layout.php');
}
