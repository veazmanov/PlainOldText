<?php $current_page = $current_page ?? ''; ?>
<div class="site-masthead">
    <p class="site-masthead-owner">Victor Azmanov&rsquo;s</p>
    <a class="site-logo" href="/">
        <span class="site-logo-name"><?= htmlspecialchars($site_name) ?></span>
    </a>
    <?php // Shown only in print: where the page came from and when (an article's stable URL, from its canonical
    // tag); the tufte fork's theme.js fills it in ?>
    <p class="print-source"></p>
</div>

<nav class="site-nav" aria-label="Primary">
    <ul>
        <?php foreach (['catalogue' => 'Catalogue', 'tags' => 'Tags', 'archives' => 'Archives', 'about' => 'About', 'contribute' => 'Contribute'] as $slug => $label): ?>
            <li>
                <a href="/<?= $slug === 'catalogue' ? '' : $slug ?>"<?= $current_page === $slug ? ' aria-current="page"' : '' ?>><?= $label ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
