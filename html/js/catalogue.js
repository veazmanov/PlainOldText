// ./html/js/catalogue.js
// Catalogue search, the Filters toggle, category, tag and author filters and sort links; keeps the query, category,
// tag and author in the URL.
// Enter submits the search to the full-text search (/search).
(function () {
    var input = document.getElementById('catalogue-search');
    var items = Array.prototype.slice.call(document.querySelectorAll('#clip-grid > li'));
    var count = document.getElementById('result-count');
    var fullText = document.getElementById('full-text-link');
    var empty = document.getElementById('no-results');
    var spotlight = Array.prototype.slice.call(document.querySelectorAll('.spotlight'));
    var sortLinks = document.querySelectorAll('.sort-link');
    var categoryButtons = Array.prototype.slice.call(document.querySelectorAll('.category-filter button[data-category]'));
    var tagButtons = Array.prototype.slice.call(document.querySelectorAll('.category-filter button[data-tag]'));
    var authorButtons = Array.prototype.slice.call(document.querySelectorAll('.category-filter button[data-author]'));
    var filterToggle = document.getElementById('filter-toggle');
    var filterPanel = document.getElementById('filter-panel');
    var filterBadge = document.getElementById('filter-badge');
    var sort = new URLSearchParams(location.search).get('sort') || 'newest';
    var category = new URLSearchParams(location.search).get('category') || '';
    var author = new URLSearchParams(location.search).get('author') || '';
    var tag = new URLSearchParams(location.search).get('tag') || '';
    var total = items.length;

    var normalise = function (s) {
        return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    };
    items.forEach(function (li) {
        li._haystack = normalise(li.getAttribute('data-search') || '');
        li._authors = (li.getAttribute('data-authors') || '').split('|');
        li._tags = (li.getAttribute('data-tags') || '').split('|');
    });

    function apply() {
        var q = input.value.trim();
        var terms = normalise(q).split(/\s+/).filter(Boolean);
        var shown = 0;

        items.forEach(function (li) {
            var match = (!category || li.getAttribute('data-category') === category)
                && (!tag || li._tags.indexOf(tag) !== -1)
                && (!author || li._authors.indexOf(author) !== -1)
                && terms.every(function (t) { return li._haystack.indexOf(t) !== -1; });
            li.hidden = !match;
            if (match) shown++;
        });

        categoryButtons.forEach(function (b) {
            b.setAttribute('aria-pressed', b.getAttribute('data-category') === category ? 'true' : 'false');
        });
        tagButtons.forEach(function (b) {
            b.setAttribute('aria-pressed', b.getAttribute('data-tag') === tag ? 'true' : 'false');
        });
        authorButtons.forEach(function (b) {
            b.setAttribute('aria-pressed', b.getAttribute('data-author') === author ? 'true' : 'false');
        });

        // Badge on "Filters": how many filters differ from the default, so they show while collapsed
        var active = (category ? 1 : 0) + (tag ? 1 : 0) + (author ? 1 : 0) + (sort === 'oldest' ? 1 : 0);
        filterBadge.textContent = active;
        filterBadge.hidden = active === 0;
        filterToggle.setAttribute('aria-label', active ? 'Filters, ' + active + ' active' : 'Filters');

        count.textContent = (terms.length || category || tag || author)
            ? shown + ' of ' + total + ' items'
            : total + ' items';
        empty.hidden = shown !== 0;
        // "Last edited" is for browsing; it would sit between a search and its results
        spotlight.forEach(function (a) { a.hidden = !!(terms.length || category || tag || author); });
        // The cards match titles and summaries; the full-text search (Enter) looks inside the texts
        fullText.hidden = !q;
        fullText.setAttribute('href', '/search' + (q ? '?q=' + encodeURIComponent(q) : ''));

        // Keep the query and filters in the URL and across sort changes
        var params = new URLSearchParams(location.search);
        if (q) params.set('q', q); else params.delete('q');
        if (category) params.set('category', category); else params.delete('category');
        if (tag) params.set('tag', tag); else params.delete('tag');
        if (author) params.set('author', author); else params.delete('author');
        var qs = params.toString();
        history.replaceState(null, '', location.pathname + (qs ? '?' + qs : ''));

        sortLinks.forEach(function (a) {
            var p = new URLSearchParams({ sort: a.getAttribute('data-sort') });
            if (q) p.set('q', q);
            if (category) p.set('category', category);
            if (tag) p.set('tag', tag);
            if (author) p.set('author', author);
            a.setAttribute('href', '?' + p.toString());
        });
    }

    filterToggle.addEventListener('click', function () {
        var open = filterToggle.getAttribute('aria-expanded') !== 'true';
        filterToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        filterPanel.hidden = !open;
    });

    categoryButtons.forEach(function (b) {
        b.addEventListener('click', function () {
            category = b.getAttribute('data-category');
            apply();
        });
    });

    tagButtons.forEach(function (b) {
        b.addEventListener('click', function () {
            tag = b.getAttribute('data-tag');
            apply();
        });
    });

    authorButtons.forEach(function (b) {
        b.addEventListener('click', function () {
            author = b.getAttribute('data-author');
            apply();
        });
    });

    input.addEventListener('input', apply);
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { input.value = ''; apply(); }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === '/' && document.activeElement !== input && !e.metaKey && !e.ctrlKey) {
            e.preventDefault();
            input.focus();
        }
    });

    apply();
})();
