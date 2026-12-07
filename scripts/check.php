<?php
// ./scripts/check.php
// Checks the articles before they are published; ./deploy runs it after building and stops if it finds an error.
// Errors: a data.json that doesn't parse, a missing, malformed or duplicate id, an unknown category, status,
// collection, tag or person, a malformed date, a scan that isn't in the local scans folder, a Markdown table run together onto
// one line, and the editor's notes and translations (scripts/check-notes.php, scripts/check-translations.php).
// Warnings (printed, but not stopping a deploy): collections without a source or copyright, letters in a dated
// collection without a date_sort, articles whose scans folder isn't on this computer.
// Usage: php scripts/check.php   (after scripts/build-articles.sh, for the translations check)
// The local copy of the scans is looked for in ~/Nextcloud/oldnews-photos, or in $SCANS_DIR.

$root = dirname(__DIR__);
$articles = "$root/articles";
$scans_dir = getenv('SCANS_DIR') ?: getenv('HOME') . '/Nextcloud/oldnews-photos';

$errors = [];
$warnings = [];
$error = function ($where, $message) use (&$errors) { $errors[] = "$where: $message"; };
$warn = function ($where, $message) use (&$warnings) { $warnings[] = "$where: $message"; };

$read_json = function ($file, $where) use ($error) {
    if (!is_file($file)) {
        return null;
    }
    $data = json_decode(file_get_contents($file), true);
    if (!is_array($data)) {
        $error($where, basename($file) . ' does not parse (' . json_last_error_msg() . ')');
        return null;
    }
    return $data;
};

// The categories the site knows, read from html/data.php so that the two can't drift apart
preg_match('/\$categories = \[(.*?)\];/s', file_get_contents("$root/html/data.php"), $m);
preg_match_all("/'([a-z-]+)'\s*=>/", $m[1] ?? '', $m);
$categories = $m[1];
preg_match('/\$statuses = \[(.*?)\];/s', file_get_contents("$root/html/data.php"), $m);
preg_match_all("/'([a-z-]+)'\s*=>/", $m[1] ?? '', $m);
$statuses = $m[1];

$collections = $read_json("$articles/collections.json", 'collections.json') ?? [];
$tags = $read_json("$articles/tags.json", 'tags.json') ?? [];
$people = $read_json("$articles/people.json", 'people.json') ?? [];

// Ids: five characters from assign-ids.php's alphabet, never used twice (articles, collections, commentary)
$id_pattern = '/^[0-9a-hjkmnp-tv-z]{5}$/';
$ids = [];
$claim_id = function ($id, $where) use (&$ids, $id_pattern, $error) {
    $id = strtolower(trim((string) $id));
    if ($id === '') {
        $error($where, 'no id (run scripts/assign-ids.php)');
    } elseif (!preg_match($id_pattern, $id)) {
        $error($where, "id '$id' is not five characters of the id alphabet");
    } elseif (isset($ids[$id])) {
        $error($where, "id '$id' is already used by {$ids[$id]}");
    } else {
        $ids[$id] = $where;
    }
};

foreach ($collections as $key => $c) {
    $where = "collection $key";
    $claim_id($c['id'] ?? '', $where);
    foreach (['source', 'copyright'] as $field) {
        if (trim((string) ($c[$field] ?? '')) === '') {
            $warn($where, "no \"$field\"");
        }
    }
    if (isset($c['category']) && !in_array($c['category'], $categories, true)) {
        $error($where, "category '{$c['category']}' is not one of " . implode(', ', $categories));
    }
    if (($c['category'] ?? null) === 'archive' && (trim((string) ($c['toegang'] ?? '')) === '' || trim((string) ($c['inventory'] ?? '')) === '')) {
        $warn($where, 'an archive collection without "toegang" and "inventory"');
    }
    foreach ((array) ($c['tags'] ?? []) as $tag) {
        if (!isset($tags[$tag])) {
            $error($where, "tag '$tag' is not in tags.json");
        }
    }
}
foreach (glob("$root/commentary/*.md") as $file) {
    if (preg_match('/^id:\s*(\S+)/m', file_get_contents($file), $m)) {
        $claim_id($m[1], 'commentary/' . basename($file));
    }
}
foreach ($people as $key => $p) {
    if (trim((string) ($p['name'] ?? '')) === '') {
        $error("people.json $key", 'no name');
    }
    if (!in_array($p['kind'] ?? 'person', ['person', 'organisation'], true)) {
        $error("people.json $key", "kind must be person or organisation");
    }
}

$checked = 0;
// The distinct scans of each collection's parts, against its scans_total
$collection_scans = [];
foreach (glob("$articles/*", GLOB_ONLYDIR) as $dir) {
    $slug = basename($dir);
    $mds = glob("$dir/*.md");
    $data = $read_json("$dir/data.json", $slug);
    if ($data === null) {
        if ($mds && !is_file("$dir/data.json")) {
            $error($slug, 'no data.json');
        }
        continue;
    }
    $checked++;
    $claim_id($data['id'] ?? '', $slug);

    $category = $data['category'] ?? 'newspaper';
    if (!in_array($category, $categories, true)) {
        $error($slug, "category '$category' is not one of " . implode(', ', $categories));
    }

    if (isset($data['status']) && !in_array($data['status'], $statuses, true)) {
        $error($slug, "status '{$data['status']}' is not one of " . implode(', ', $statuses));
    }

    $key = $data['collection'] ?? null;
    if ($key !== null && !isset($collections[$key])) {
        $error($slug, "collection '$key' is not in collections.json");
    }
    if ($key !== null) {
        foreach ((array) ($data['scans'] ?? []) as $scan) {
            $collection_scans[$key][$scan] = true;
        }
    }
    foreach ((array) ($data['tags'] ?? []) as $tag) {
        if (!isset($tags[$tag])) {
            $error($slug, "tag '$tag' is not in tags.json");
        }
    }
    foreach (['from', 'to'] as $role) {
        foreach ((array) ($data[$role] ?? []) as $person) {
            if (!isset($people[$person])) {
                $error($slug, "\"$role\" names '$person', who is not in people.json");
            }
        }
    }

    // Dates: a year (or nothing), then optionally a month and a day that make a real date
    $year = (string) ($data['year'] ?? '');
    $month = (string) ($data['month'] ?? '');
    $day = (string) ($data['day'] ?? '');
    if ($year !== '' && !preg_match('/^\d{3,4}$/', $year)) {
        $error($slug, "year '$year' is not a year");
    } elseif ($month !== '' && (!ctype_digit($month) || $month < 1 || $month > 12)) {
        $error($slug, "month '$month' is not 1–12");
    } elseif ($day !== '' && ($month === '' || !ctype_digit($day) || !checkdate((int) $month, (int) $day, (int) $year))) {
        $error($slug, "$year-$month-$day is not a date");
    }
    $sort = (string) ($data['date_sort'] ?? '');
    if ($sort !== '' && !preg_match('/^\d{4}(-(0[1-9]|1[0-2])(-(0[1-9]|[12]\d|3[01]))?)?$/', $sort)) {
        $error($slug, "date_sort '$sort' is not YYYY, YYYY-MM or YYYY-MM-DD");
    }
    if ($key !== null && ($collections[$key]['order'] ?? null) === 'date' && $category === 'letter' && $sort === '') {
        $warn($slug, 'a letter in a collection ordered by date, without a date_sort');
    }

    // Scans: each one should be in the local copy that deploy-scans.sh uploads
    $scans = $data['scans'] ?? [];
    if (!is_array($scans)) {
        $error($slug, '"scans" is not a list');
    } elseif ($scans && is_dir($scans_dir)) {
        if (!is_dir("$scans_dir/$slug")) {
            $warn($slug, "no folder $slug in $scans_dir, so its scans were not checked");
        } else {
            foreach ($scans as $scan) {
                if (!is_string($scan) || !is_file("$scans_dir/$slug/$scan")) {
                    $error($slug, "scan '$scan' is not in $scans_dir/$slug");
                }
            }
        }
    }

    // Markdown tables must keep one row to a line; a separator row with other text on its line has been run together
    foreach ($mds as $md) {
        foreach (file($md) as $n => $line) {
            if (preg_match('/\|\s*:?-{3,}/', $line) && !preg_match('/^\s*\|?(\s*:?-{3,}:?\s*\|)+\s*:?-{0,}:?\s*\|?\s*$/', $line)) {
                $error($slug, basename($md) . ' line ' . ($n + 1) . ': a Markdown table run together onto one line');
            }
        }
    }
}
foreach ($collections as $key => $c) {
    $n = count($collection_scans[$key] ?? []);
    if (isset($c['scans_total']) && (int) $c['scans_total'] < $n) {
        $warn("collection $key", "scans_total is {$c['scans_total']}, but its parts list $n scans");
    }
}
if (!is_dir($scans_dir)) {
    $warnings[] = "No scans folder at $scans_dir, so no scans were checked (set SCANS_DIR to check them)";
}

// The editor's notes and the translations have checks of their own; only their failures are shown here
foreach (['check-notes.php' => '/^FAIL /', 'check-translations.php' => '/:.*differ at block/'] as $script => $failure) {
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . "/$script") . ' 2>&1', $output, $status);
    foreach ($output as $line) {
        if (preg_match($failure, $line)) {
            $error($script, trim($line));
        }
    }
    if ($status !== 0 && !preg_grep($failure, $output)) {
        $error($script, 'failed: ' . trim(end($output) ?: "exit status $status"));
    }
    $output = [];
}

foreach ($warnings as $w) {
    echo "warning  $w\n";
}
foreach ($errors as $e) {
    echo "ERROR    $e\n";
}
echo "$checked articles checked: " . count($errors) . ' errors, ' . count($warnings) . " warnings\n";
exit($errors ? 1 : 0);
