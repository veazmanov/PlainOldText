<?php
// ./html/partials/head.php
// Starts every page, through the opening <body> tag.
// Expects $head_title; optional $body_class (space-separated; 'page-article' also loads MathJax)
// and $canonical_url (set by render_article()).
$body_class = $body_class ?? '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($head_title) ?></title>
    <?php // A theme chosen with the toggle (theme.js, from the tufte fork), applied before the page draws so it doesn't flash. The cookie
    // is shared by plainoldtext.vjbe.net and sources.vjbe.net; localStorage holds choices made before it existed. ?>
    <script>try { var t = (document.cookie.match(/(?:^|; )pot-theme=(light|dark)/) || [])[1] || localStorage.getItem('pot-theme'); if (t === 'light' || t === 'dark') document.documentElement.dataset.theme = t; } catch (e) {}</script>
    <?php // Marginalia a reader has hidden (toggles.js), likewise before the page draws ?>
    <script>try { if (localStorage.getItem('pot-marginalia') === 'off') document.documentElement.dataset.marginalia = 'off'; } catch (e) {}</script>
    <?php if (!empty($canonical_url)): ?>
        <link rel="canonical" href="<?= htmlspecialchars($canonical_url) ?>">
    <?php endif; ?>
    <?php // The body font, so the text doesn't first appear in the fallback serif ?>
    <link rel="preload" href="/style/tufte/et-book/et-book-roman-line-figures/et-book-roman-line-figures.woff" as="font" type="font/woff" crossorigin>
    <link rel="stylesheet" href="<?= asset('style/tufte/tufte.css') ?>">
    <link rel="stylesheet" href="<?= asset('style/site.css') ?>">
    <?php if (in_array('page-article', explode(' ', $body_class))): ?>
        <script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
    <?php endif; ?>
</head>

<body<?= $body_class !== '' ? ' class="' . htmlspecialchars($body_class) . '"' : '' ?>>
<?php if (str_contains($body_class, 'scans-auto')): ?>
    <?php // A reader who closed the scans gets the text alone next time, without the panel flashing open ?>
    <script>try { if (localStorage.getItem('pot-scans') === 'hidden') document.body.classList.remove('scans-auto'); } catch (e) {}</script>
<?php endif; ?>
