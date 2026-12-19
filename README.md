# Plain Old Text

A free archive of historical sources transcribed as plain text, each with scans of the original pages, a link to the digital source and a Chicago-style citation. Live at <https://sources.vjbe.net>.

This repo holds both the transcriptions (`articles/`) and the PHP site that serves them (`html/`). The code and the transcriptions are public domain (`LICENSE`, `articles/UNLICENSE`).

## Requirements

- PHP 8 (the GD extension is optional; without it, catalogue cards link to the full scan instead of a cropped one)
- [pandoc](https://pandoc.org), to build the articles
- Bash 4+ on `PATH` for `deploy` and `build-articles.sh`

## Layout

- `articles/<slug>/` — one folder per source, with the transcription as `main.md` and its metadata in `data.json`.
- `html/` — the site. `index.php` is the front controller; `data.php` loads the articles and holds the site settings; `sources.php` reads them from `index.json`; `citation.php` builds citations; `search.php` is the full-text search at `/search`; `commentary.php` shows the commentary; `card_scan.php` makes the catalogue-card images.
- `commentary/` — essays on the articles (see Commentary).
- `scripts/` — `new-article.sh`, `assign-ids.php`, `build-articles.sh`, `build-index.php`, `sync_scans.php` and `tcp-to-articles.php`, with its configs and TCP texts in `scripts/tcp/` (see Workflow).

## Articles

A source with several transcriptions has one `.md` per edition instead of `main.md`, e.g. `reading.md` and `diplomatic.md`. The reading edition is the default; others are at `?edition=<name>`.

When transcribing, mark where each page of the source begins with `[]{.page n=10}` in the running text, before the word that begins the page (or the word divided across the two pages); add `.unprinted` when the source doesn't print that number (`[]{.page .unprinted n=1}`). Take the numbers from the scan, not by counting. The number shows in the left margin, and a paragraph's citation gives its own pages. A translation carries the same markers at the closest matching point, so they are approximate there.

A diagram or other figure in the source is shown as a photograph of it, cropped from the scan, not redrawn: save it as a `.webp` under `html/img/<collection or slug>/` (named by page, e.g. `p42-1.webp`) and put it in the text where it stands on the page, `![](/img/stereometria/p42-1.webp){alt="…"}`, with an `alt` describing it; the marker beside the text calls it "Diagram", or "Schema XIV" when the `alt` begins so, or whatever `data-label` gives (`{alt="…" data-label="Januarius"}`). Typeset tables are transcribed as Markdown tables, not photographed. On wide screens with room beside the text, the diagram for the passage being read stays in view to the right of it, and the text keeps a small marker in its place; on phones each diagram is folded behind a "Show" button (`html/js/figures.js`). Not on articles with editor's sidenotes, which use that margin.

A source in another language can have an English translation as `translation.md` beside its transcription. It is not an edition: the article page shows the translation instead of the text, and a switch (English · Latin · Both) shows the text alone (`?view=original`) or the two side by side (`?view=both`), paragraph by paragraph, so keep the transcription's paragraphing; the language comes from `language` in `data.json`. Side by side, the translation's title is dropped. In the translation view, each paragraph of 12 words or more, without line breaks, has "Latine" (or "Show German") and "Cite" beside it, in the left margin on wide screens; they open the text's paragraph or a citation of that paragraph under it (`paragraph_tools()` in `index.php`), and the text alone has "Cite" too. A paragraph's link is `#p<its position among the blocks>`, so it changes if blocks are added or removed before it. The views pair by position, so run `php scripts/check-translations.php` after adding a translation; a translation with a different number of blocks loses the links. The translation and side-by-side views also say, under the switch, that the translation is machine translated and unchecked (`translation_note()` in `data.php`). Each view shows `source` from `data.json` at the top of its editorial note, then the notes of the files it shows: the translation alone leaves out `transcribed_from` and the text's own note, which are about the transcription. Editor's notes on the translation have `"edition": "translation"`. A "Hide marginalia" button under the title clears the page numbers, the paragraph tools and the sidenotes, on any article that has them, and is remembered between pages.

`data.json` (see `articles/data.example.json`) has:

- `id` — a permanent 5-character id. The article's canonical URL is `/stable/<id>`, with `/stable/<id>/scans` (scans open) and `/stable/<id>/markdown` (the plain-text source). Old `/<slug>` and `/photocopy/<slug>` URLs redirect there. Never edit an `id`, and never reuse one, even for a deleted article.
- `title`, `summary`, `source_url` (the digitised original), `page`.
- `category` — `newspaper`, `letter`, `book-chapter`, `journal` or `document` (anything else: an agenda, a printed notice, a folder cover). A sixth, `archive`, is for collections only, set in `collections.json` (see Collections): letters and papers transcribed from an archive's inventory number.
- `newspaper`, or `publication` for books and other sources.
- `year`, `month`, `day` — a full date, or just `year` (e.g. for a book).
- `scans` — page images on oldnews-photos.vjbe.net, written by `sync_scans.php`; or `scans_pdf`, the URL of a single PDF.
- Optional: `featured` (highlighted in the catalogue) and `card_position` (the CSS `background-position` of the first scan on its catalogue card).
- Citation fields: `author`, `place` (the city, for newspapers whose title doesn't name it), `full_title`, `translator` and `printer` for books, `volume` and `issue` for journals. A book transcribed from a later edition keeps its original `year` (shown under the title and used to sort the catalogue) and gives the edition's in `edition_year`, which the citation uses with the edition's `place` and `printer`. Every citation ends with `source_url`, where the text was found (`citation_links()` in `citation.php`); it does not link to this site, which is not the source.
- Optional: `language` — the language of the text, e.g. `Latin`, for an article with an English translation.
- Optional: `source` — where the text comes from (the manuscript, where it was first printed), and `transcribed_from` — the copy transcribed, e.g. "the page images of the 1927 printing." Both are shown at the top of the editorial note, before the `::: {.editorial-note}` block of the `.md`, which then needs only the transcription's conventions. Markdown *italics* and links allowed.
- Optional: `collection` — the key of the collection the article is a part of (see Collections).
- Optional: `status` — how far the transcription has been checked: `draft` (not yet checked against the scans), `checked` (checked against the scans) or `proofread` (checked again by a second reader). Shown under the dateline, and counted in its collection's panel; an article without one says nothing.
- Optional: `tags` — a list of tag keys (see Tags), e.g. `["oeuvres-completes"]`.
- Optional: `from` and `to` — who wrote the text and who it was addressed to, as lists of keys in `articles/people.json` (see People), e.g. `"from": ["bosscha"], "to": ["treub"]`. `author` and `recipient` stay as the text gives them ("J. Bosscha (draft)"), for the dateline and the citation.
- Optional: `notes` — editor's notes, shown as lettered sidenotes (a, b, c…) beside the text. Each has `edition` (the `.md` file name without extension), `type` (`explanatory`, `sic` for a misprint kept in the text, or `query` for a likely transcription error), `on` (the exact phrase the note follows, which must occur once in the text as a reader sees it) and `note` (Markdown *italics* and `[links](https://…)` allowed). `php scripts/check-notes.php` checks every anchor.
- Optional: `references` — the works the editor's notes cite, e.g. "(Eisenstein, 1980, p. 691)", as a list of Chicago-style bibliography entries (Markdown *italics* and links allowed), shown under the text as References.

## Collections

A work in several parts, such as the chapters of a book, is a collection: each part is an ordinary article whose `data.json` has `"collection": "<key>"`, and `articles/collections.json` gives each key an `id`, a `title` and a `summary`. The catalogue shows a collection as one card, linking to its contents page at `/stable/<id>`; each part links to the contents and to the parts before and after it. Parts are in folder order, so number their folders (e.g. `hume-1779-dialogues-01-part-i`). A collection's card in the catalogue takes the category most of its parts have, unless the collection sets its own `category`, as the archive collections do (`"category": "archive"`, for letters and papers transcribed from an archive's inventory number), which also give their `toegang` and `inventory` (strings, e.g. `"64"` and `"246"`, shown as "Toegang 64 · inv.nr. 246" in place of the author on the card and contents page) and, where known, `scans_total`, the number of scans of the whole inventory number (shown as "19 of 252 scans transcribed", counting the distinct `scans` of its parts); its parts keep their own (`letter`), which their citations and the date order go by. The byline and date come from the first part, unless the collection gives its own `author`; add `"author_is_editor": true` when that person edited the book rather than wrote it, and it is cited as "Jacob Bartsch, ed., *Admonitio…*". `php scripts/assign-ids.php` (with no arguments) gives new collections their ids, from the same pool as articles'. A collection whose parts were all transcribed the same way can state its `conventions` once (spelling, line breaks, the marks used); they are shown in each part's note, after its source, so the parts' `.md` files hold only what is particular to them. A collection's `source_url`, the whole book, is cited on its contents page; without one, the first part's is used. A collection of letters can be listed by date instead of in the edition's order: give it `"order": "date"`, a `short_title` for the edition ("NK 4", shown with each part's page: "NK 4, p. 97"), and a `method` explaining the dating (shown as "Method" in its "i" panel). Each letter then has a `recipient` (shown as "Bartsch → Müller"), a `date_written` (as the letter gives it, e.g. "17/27 October 1629") and a `date_sort` (the new-style date as ISO, or just "1622-09" or "1628", which sort at the start of the month or year), with a `date_note` (shown as "Method" in its panel) wherever the date needed a judgement, and a `date_to_check` (shown as "To check", and listed in the collection's panel) wherever it is still unsure; delete it once settled. Parts that aren't letters and have no `date_sort` come first, undated letters last; `?order=edition` lists the edition's order, and previous/next follow the date order. The day, month and year fields stay as the letter gives them, for its dateline and citation.

## Tags

A tag follows a thread that runs across collections, such as the making of the Huygens edition, through letters in several archives. An article names its tags in `"tags"` in its `data.json`; a collection's `"tags"` in `collections.json` apply to every part. `articles/tags.json` gives each tag key a `title` and a `summary`. The catalogue's Filters panel filters its cards by tag (`?tag=<key>`; a collection's card has its own tags and its parts'). `/tags` lists the tags and `/tags/<key>` a tag's articles in date order (a letter's `date_sort`, otherwise its date), with the collection each comes from; an article shows its tags under its dateline (`html/tags.php`). A tag missing from `tags.json` still works, titled from its key, and is logged.

## People

`articles/people.json` lists the people and organisations who wrote and received the texts, each under a key (`"bosscha"`), with a `name` ("J. Bosscha", as the texts give it), a `short` name for "Bosscha → Treub", a `kind` (`person` or `organisation`) and optionally a `description` and a `wikidata` id (shown as a link). Articles name them in `from` and `to`. Each has a page at `/people/<key>` with what they wrote and what was addressed to them, in date order across collections, and `/people` lists them all (`html/people.php`). An article shows "From J. Bosscha to M. Treub" (or "By David Hume") under its dateline; a collection's contents use the short names; the catalogue's author filter uses the names. A letter to an office ("the Secretary of the Société hollandaise") goes to the organisation, not to whoever held it.

## Commentary

Essays on the articles live apart from them, one Markdown file each in `commentary/` (e.g. `2026-10-31-kepler-press-at-sagan.md`), and are shown at `/commentary/<id>`, with a list at `/commentary`. The front matter names the articles a commentary is about by their stable URLs, on either domain; each of those articles links to it ("Commentary" beside the scans button), but the articles themselves record nothing about it.

```yaml
---
id: gfe6e             # from assign-ids.php, permanent like an article's
title: "Kepler buys a press"
author: Victor Azmanov
date: 2026-10-31
status: draft         # draft (shown only on the local dev server) or published
about:
  - https://plainoldtext.vjbe.net/stable/pqxke
---
```

Images are hosted elsewhere, e.g. on drive.vjbe.net, and linked as usual: `![Caption](https://drive.vjbe.net/commentary/sagan.jpg)`. Footnotes work as in the articles.

## Workflow

- `./scripts/new-article.sh` asks for the title, date and source, and creates `articles/<slug>/` with an `id`. After adding an article or a commentary by hand, run `php scripts/assign-ids.php` to give it one; the site skips articles without an `id`.
- After uploading scans to oldnews-photos.vjbe.net, run `php scripts/sync_scans.php [slug]` to record them in `data.json`.
- `php scripts/tcp-to-articles.php scripts/tcp/<id>.json scripts/tcp/<id>.xml` turns an EEBO-TCP text (XML from [github.com/textcreationpartnership](https://github.com/textcreationpartnership)) into articles, one per division named in the config, each with a `diplomatic.md` whose page markers link to a scan on the Internet Archive. It writes `data.json` only for a new article, so rerunning it keeps your edits there; run `assign-ids.php` after. It reports folio numbers out of sequence and pages TCP's copy lacks.
- `./scripts/build-articles.sh` converts the markdown to HTML with pandoc into `oldnews-articles-only/` (gitignored), which the site reads. It ends by writing `index.json` there (`scripts/build-index.php`): every article's `data.json`, its editions and its catalogue excerpt and word count, with the collections, tags and dates added, so that a request reads one file rather than every article's. Without it the site scans the folders, as before. Rebuild after changing an article. Only changed files are rebuilt, and built files whose source is gone are removed; `--force` rebuilds everything (e.g. after upgrading pandoc).
- To show an article you have just edited as "Last edited" above the catalogue, set `$last_edited` in `html/data.php` to its `id` (or `null` for none). "Newly added" picks itself: the article or collection added last, going by the commit that added each `data.json` (or, before it is committed, its modification time), which `build-articles.sh` records in `oldnews-articles-only/added.json`. A collection counts as added when its newest part was. To show something else, set `$newly_added` to its `id` (or `false` for none).
- The site is always running at <http://lib.localhost/>, served by Caddy (`/opt/homebrew/etc/Caddyfile`) through Homebrew's php-fpm; `./dev` opens it.
- `php scripts/check.php` checks the articles: ids, categories, collections, tags, people, dates, that each scan is in `~/Nextcloud/oldnews-photos` (or `$SCANS_DIR`), Markdown tables run together onto one line, and the editor's notes and translations. Errors exit 1; warnings are only printed.
- `./scripts/deploy-scans.sh` uploads `~/Nextcloud/oldnews-photos` to oldnews-photos.vjbe.net (new and changed files only; nothing is removed).
- `bash tests/build.sh` tests deployment safeguards in a temporary archive with a fake uploader and Pandoc stub.
- `./deploy` builds the articles, checks them (stopping on an error) and uploads the site and the built articles. It relies on a separate `deploy` command on your `PATH`; scans are uploaded separately, with `deploy-scans.sh`.
