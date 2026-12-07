<?php
$sort = $_GET['sort'] ?? 'newest';
$query = trim($_GET['q'] ?? '');
$category = $_GET['category'] ?? '';
$author = $_GET['author'] ?? '';
$tag = $_GET['tag'] ?? '';
// Tags for the filter, in the order of $tags (by title), each with its number of cards
$tag_counts = array_count_values(array_merge(...array_column($links, 'tags')));
$category_counts = array_count_values(array_column($links, 'category'));
// Authors for the filter, by surname ("Alexis of Piemont" by its first word), with Anonymous last
$author_counts = array_count_values(array_merge(...array_column($links, 'authors')));
$surname = fn($name) => $name === 'Anonymous' ? "\u{10FFFF}"
    : (str_contains($name, ' of ') ? $name : preg_replace('/^.*\s(\S+)$/u', '$1 $0', $name));
uksort($author_counts, fn($a, $b) => strcoll($surname($a), $surname($b)));
usort($links, function ($a, $b) use ($sort) {
    $timeA = strtotime($a['sort_date']);
    $timeB = strtotime($b['sort_date']);
    return $sort === 'oldest' ? $timeA <=> $timeB : $timeB <=> $timeA;
});
?>
<?php
$head_title = 'Archive Catalogue | ' . $site_name;
$body_class = 'page-catalogue';
include __DIR__ . '/partials/head.php';
?>
    <header>
        <?php include __DIR__ . '/partials/topnav.php'; ?>
    </header>
    <article>
        <section>
            <?php // Filters start collapsed unless one is active, so a filtered link shows why ?>
            <?php $filters_open = $category !== '' || $author !== '' || $tag !== '' || $sort === 'oldest'; ?>
            <?php // Typing filters the cards; Enter searches the full text (search.php) ?>
            <form class="sans catalogue-tools" role="search" action="/search" method="get">
                <div class="tools-row">
                    <div class="search-field">
                        <label for="catalogue-search">Search the archive</label>
                        <input id="catalogue-search" type="search" name="q" autocomplete="off"
                            placeholder="Titles, newspapers, dates, text…"
                            value="<?= htmlspecialchars($query) ?>">
                        <kbd aria-hidden="true">/</kbd>
                    </div>
                    <button type="button" class="filter-toggle" id="filter-toggle"
                        aria-expanded="<?= $filters_open ? 'true' : 'false' ?>" aria-controls="filter-panel">
                        Filters<span class="filter-badge" id="filter-badge" hidden></span>
                    </button>
                </div>

                <div class="filter-panel" id="filter-panel" <?= $filters_open ? '' : 'hidden' ?>>
                    <div class="filter-group">
                        <span class="filter-label">Sort</span>
                        <div class="sort-controls">
                            <a href="?sort=newest" class="sort-link <?= $sort === 'newest' ? 'active' : '' ?>" data-sort="newest">Newest first</a>
                            <a href="?sort=oldest" class="sort-link <?= $sort === 'oldest' ? 'active' : '' ?>" data-sort="oldest">Oldest first</a>
                        </div>
                    </div>
                    <div class="filter-group">
                        <span class="filter-label" id="category-label">Category</span>
                        <div class="category-filter" role="group" aria-labelledby="category-label">
                            <button type="button" data-category="" aria-pressed="<?= $category === '' ? 'true' : 'false' ?>">
                                All<span class="n"><?= count($links) ?></span>
                            </button>
                            <?php foreach ($categories as $key => $label):
                                $n = $category_counts[$key] ?? 0; ?>
                                <button type="button" data-category="<?= htmlspecialchars($key) ?>"
                                    aria-pressed="<?= $category === $key ? 'true' : 'false' ?>" <?= $n === 0 ? 'disabled' : '' ?>>
                                    <?= htmlspecialchars($label) ?><span class="n"><?= $n ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php if ($tag_counts): ?>
                    <div class="filter-group">
                        <span class="filter-label" id="tag-label">Tag</span>
                        <div class="category-filter" role="group" aria-labelledby="tag-label">
                            <button type="button" data-tag="" aria-pressed="<?= $tag === '' ? 'true' : 'false' ?>">
                                All<span class="n"><?= count($links) ?></span>
                            </button>
                            <?php foreach ($tags as $key => $t):
                                if (empty($tag_counts[$key])) continue; ?>
                                <button type="button" data-tag="<?= htmlspecialchars($key) ?>"
                                    aria-pressed="<?= $tag === $key ? 'true' : 'false' ?>">
                                    <?= htmlspecialchars($t['title']) ?><span class="n"><?= $tag_counts[$key] ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="filter-group">
                        <span class="filter-label" id="author-label">Author</span>
                        <div class="category-filter" role="group" aria-labelledby="author-label">
                            <button type="button" data-author="" aria-pressed="<?= $author === '' ? 'true' : 'false' ?>">
                                All<span class="n"><?= count($links) ?></span>
                            </button>
                            <?php foreach ($author_counts as $name => $n): ?>
                                <button type="button" data-author="<?= htmlspecialchars($name) ?>"
                                    aria-pressed="<?= $author === $name ? 'true' : 'false' ?>">
                                    <?= htmlspecialchars($name) ?><span class="n"><?= $n ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <p class="result-count">
                    <span id="result-count" aria-live="polite"><?= number_format(count($links)) ?> items</span>
                    <a class="full-text-link" id="full-text-link" href="/search<?= $query !== '' ? '?q=' . rawurlencode($query) : '' ?>"
                        <?= $query === '' ? 'hidden' : '' ?>>&middot; Search the full text &rarr;</a>
                </p>
            </form>
            <noscript><style>.catalogue-tools .filter-panel[hidden] { display: grid; } .filter-toggle { display: none; }</style></noscript>

            <?php foreach ($spotlight as $label => $item):
                $label_id = 'spotlight-' . preg_replace('/\W+/', '-', strtolower($label)); ?>
                <aside class="spotlight" aria-labelledby="<?= $label_id ?>">
                    <p class="spotlight-byline sans">
                        <span id="<?= $label_id ?>" class="spotlight-label"><?= htmlspecialchars($label) ?></span>
                        <?php // A collection's byline names the author, as on its card ?>
                        <span><?= htmlspecialchars(isset($item['members']) ? ($item['author'] ?: $item['pub']) : $item['pub']) ?> &middot; <?= htmlspecialchars($item['date']) ?></span>
                    </p>
                    <h2 class="spotlight-title">
                        <a href="/stable/<?= htmlspecialchars($item['id']) ?>"><?= htmlspecialchars($item['title']) ?></a>
                    </h2>
                    <?php if (!empty($item['summary'])): ?>
                        <p class="spotlight-summary"><?= htmlspecialchars($item['summary']) ?><?= summary_note() ?></p>
                    <?php endif; ?>
                </aside>
            <?php endforeach; ?>

            <ul class="clip-grid" id="clip-grid">
                <?php foreach ($links as $article):
                    $search_text = implode(' ', [
                        $article['title'],
                        $article['pub'],
                        $article['date'],
                        $article['summary'] ?? '',
                        $article['excerpt'] ?? '',
                        $article['search_extra'] ?? '',
                    ]);
                    $minutes = max(1, (int) round($article['words'] / 220));
                    $body = $article['excerpt'] ?: $article['summary'];
                ?>
                    <li class="<?= !empty($article['featured']) ? 'is-featured' : '' ?><?= !empty($article['is_collection']) ? ' is-collection' : '' ?>"
                        data-search="<?= htmlspecialchars($search_text) ?>"
                        data-category="<?= htmlspecialchars($article['category']) ?>"
                        data-authors="<?= htmlspecialchars(implode('|', $article['authors'])) ?>"
                        data-tags="<?= htmlspecialchars(implode('|', $article['tags'] ?? [])) ?>">
                        <div class="clip">
                            <p class="clip-byline sans">
                                <?php // An archive collection's card is headed by its archival reference, not its authors ?>
                                <span class="clip-pub"><?= htmlspecialchars(($article['archive_ref'] ?? '') ?: $article['pub']) ?></span>
                                <span class="clip-date"><?= htmlspecialchars($article['date']) ?></span>
                            </p>

                            <h2 class="clip-headline">
                                <a href="/stable/<?= htmlspecialchars($article['id']) ?>"
                                    <?php if (!empty($article['summary'])): ?>title="<?= htmlspecialchars($article['summary']) ?>"<?php endif; ?>>
                                    <?= htmlspecialchars($article['title']) ?>
                                </a>
                            </h2>
                            <hr class="clip-dinkus">

                            <?php if ($article['card_scan']):
                                // Cards with a scan split down the middle: text on the left, scan on the right
                                $style = "background-image: url('" . htmlspecialchars($article['card_scan']) . "')";
                                if (!empty($article['card_position'])) {
                                    $style .= '; background-position: ' . htmlspecialchars(preg_replace('/[^0-9a-z% .-]/i', '', $article['card_position']));
                                } ?>
                                <div class="clip-split">
                                    <?php if (!empty($body)): ?>
                                        <p class="clip-body <?= empty($article['excerpt']) ? 'is-summary' : '' ?>">
                                            <?= htmlspecialchars($body) ?>
                                        </p>
                                    <?php else: ?>
                                        <div class="clip-body"></div>
                                    <?php endif; ?>
                                    <div class="clip-scan" aria-hidden="true" style="<?= $style ?>"></div>
                                </div>
                            <?php elseif (!empty($body)): ?>
                                <p class="clip-body <?= empty($article['excerpt']) ? 'is-summary' : '' ?>">
                                    <?= htmlspecialchars($body) ?>
                                </p>
                            <?php else: ?>
                                <div class="clip-body"></div>
                            <?php endif; ?>

                            <p class="clip-foot sans">
                                <?php if (!empty($article['is_collection'])): ?>
                                    <span><?= $article['parts'] ?> parts &middot; <?php if ($article['scans_total']): ?><?= scans_transcribed($article) ?> &middot; <?php endif; ?><?= $minutes ?> min read</span>
                                <?php elseif ($article['words'] > 0): ?>
                                    <span><?= $minutes ?> min read</span>
                                <?php else: ?>
                                    <span class="pending-tag">Transcription pending</span>
                                <?php endif; ?>
                                <span class="read-more" aria-hidden="true">Read &rarr;</span>
                            </p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="no-results" id="no-results" hidden>No titles or summaries match. Press Enter to search the full text.</p>
        </section>
    </article>
    <?php include __DIR__ . '/partials/footer.php'; ?>

    <script src="<?= asset('js/catalogue.js') ?>"></script>
    <script src="<?= asset('style/tufte/theme.js') ?>" data-key="pot-theme" data-cookie-domain="vjbe.net"></script>
</body>
</html>
