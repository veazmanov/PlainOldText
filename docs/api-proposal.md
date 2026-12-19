# Library API design proposal

Written 10 December 2026. **Status: on ice.** This is a design only; nothing here is implemented.

## Summary

Recommendation: a read-only JSON API at `/api/v1/`, modelled on Wikipedia's REST API, where every response except search is a static file written at build time beside `index.json`, and search is one small PHP endpoint reusing `search.php`. A build-time copyright gate decides which texts the API exposes, and it needs one new field: today the reasons texts are free are written only as prose, so a strict gate would admit nothing until they are recorded as data.

- **Fits the stack.** `scripts/build-index.php` already gathers every article's metadata into one file; the API is a second writer in the same build step, so `./deploy` ships it with no new moving parts.
- **Mirrors Wikipedia where it helps.** Summary, metadata, full text (HTML and plain), search and "random" map onto Wikipedia's `page/summary`, `page/html`, `search/page` and `page/random`. Things Wikipedia lacks but this library has (editions, translations, page markers, scans, collections, people, tags) get their own resources.
- **Keyed on the stable id.** `/api/v1/texts/{id}` uses the same 5-character id as `/stable/{id}`, so a link never breaks.
- **Citations as data.** Each text returns its Chicago citation as the site prints it, plus CSL-JSON, which Zotero imports directly.

## What the site has today

The site is a PHP 8 front controller (`html/index.php`) over Markdown transcriptions that pandoc builds to HTML; there is no database. Everything the API needs is already produced by the build.

| Already there | Where | What the API uses it for |
| --- | --- | --- |
| 230 articles, one folder each, with `data.json` and one `.md` per edition (plus `translation.md`) | `articles/<slug>/` | Metadata, full text, editions, translation |
| 12 collections, with summary, source and a `copyright` paragraph | `articles/collections.json` | Collection resources; the rights gate |
| 84 people, tags, added dates | `people.json`, `tags.json`, `added.json` | People and tag resources; `added` timestamps |
| One index of all metadata, excerpt and word count | `oldnews-articles-only/index.json`, written by `scripts/build-index.php` | The source the API files are generated from |
| Permanent 5-character ids and `/stable/<id>/markdown` | `data.json` `id`, `index.php` | API keys; plain-text output already exists |
| Chicago citations | `html/citation.php` | `citation.chicago` in responses |
| Spelling-tolerant full-text search | `html/search.php` | `/api/v1/search` |
| Page markers `[]{.page n=10}`, paragraph anchors `#p<n>` | the `.md` files | Page-level and paragraph-level access |

Two facts shape the design. First, 208 of the 230 articles belong to a collection, and every collection has a `copyright` paragraph; of the 22 standalone articles (mostly 1830s–1890s newspapers) only 1 has one. Second, 106 articles are marked `draft`, so the API should pass `status` through rather than hide drafts.

## Copyright gate

The API exposes a text only if the build can prove it is free under EU life+70; anything it cannot prove is left out entirely, not served with a warning. The proof comes from a new `rights` object, set once per collection in `collections.json` and overridable per article in `data.json`, sitting beside the existing `copyright` prose (which stays as the human explanation).

```json
"rights": {
  "basis": "author-death",
  "died": [
    {"name": "Johannes Kepler", "year": 1630},
    {"name": "Walther von Dyck", "year": 1934, "role": "editor"}
  ],
  "excludes": "Max Caspar's German translations and notes (d. 1956)"
}
```

The build computes `free_from` and compares it with the build date:

| `basis` | Rule | `free_from` |
| --- | --- | --- |
| `author-death` | Every person listed (authors, and editors or translators of the copy-text) died more than 70 years ago | 1 January of (latest `year` + 71) |
| `anonymous` | Anonymous or pseudonymous, published more than 70 years ago | 1 January of (publication year + 71) |
| `own-work` | Victor's own translation, summary or commentary | always; carries his licence instead |

Rules for the gate:

1. No `rights`, an unknown `basis`, or `free_from` after the build date: the text is left out of every API file, the search results and the counts, and `/api/v1/texts/{id}` returns 404. The build prints what it left out and why.
2. The decision is recomputed on every build, so a text becomes available on its own date. Caspar's year (1956) gives 1 January 2027, and the de Broglie thesis (1987) would give 1 January 2058 without anyone touching it.
3. Each response says what is free and what is licensed: the transcription as public domain, Victor's translation and editorial notes under the site licence (CC BY 4.0, per the TODO), and scans only with their own `scan_licence`.
4. Scans: until the scan audit in the TODO is done, the API links to the scan only where its source and licence are recorded, and otherwise gives `source_url` alone.
5. `php scripts/check.php` warns on any article without `rights`, so the gap closes over time. For the 208 articles in collections the facts are already in the `copyright` prose, so filling in 12 `rights` objects covers them; the 22 standalone articles need one each.

## Endpoints

All endpoints are `GET` under `https://sources.vjbe.net/api/v1/`, return JSON (UTF-8) unless noted, and send `Access-Control-Allow-Origin: *` so other sites and notebooks can call them. `{id}` is the stable id; `?edition=` and `?view=` work as on the site.

| Endpoint | Returns | Wikipedia analogue | Built |
| --- | --- | --- | --- |
| `/texts` | Every exposed text: id, title, date, category, collection, status (the catalogue as data) | none | static |
| `/texts/{id}` | Metadata: dates, people, collection, editions, translation, rights, citations, links | `page/{title}` (Core API) | static |
| `/texts/{id}/summary` | Title, one-line description, `summary`, excerpt, thumbnail scan, URLs | `page/summary/{title}` | static |
| `/texts/{id}/html` | The built edition HTML, editorial note separate from the text | `page/html/{title}` | static |
| `/texts/{id}/text` | Plain text (`text/plain`) or Markdown (`?format=md`), page markers kept as `[p. 10]` | none | static |
| `/texts/{id}/paragraphs` | The text as an array of blocks with `#p` anchor, pages, and the paired translation | none | static |
| `/texts/{id}/notes` | Editor's notes and references | none | static |
| `/texts/{id}/citation` | Chicago (as on the site) and CSL-JSON (`?format=csl`) | `page/citation` (not in Wikipedia's REST API; Citoid does this) | static |
| `/collections` and `/collections/{id}` | Collection metadata and its parts in the collection's order (`?order=edition` for letters) | none | static |
| `/people` and `/people/{key}` | Person, with texts written and received, in date order | none | static |
| `/tags` and `/tags/{key}` | Tag and its texts in date order | none | static |
| `/search?q=&limit=&offset=` | Passages matching, grouped by text, with a link into the paragraph | `search/page?q=` | PHP |
| `/random` | A redirect to a random text's `/texts/{id}/summary` | `page/random/summary` | PHP |
| `/feed` | Recently added texts (Atom or JSON Feed), from `added.json` | `feed/featured` | static |
| `/` | API index: version, build time, counts, links to each resource | none | static |

Versioning is by path (`/v1/`). Fields can be added within v1; renaming or removing one means `/v2/`, with v1 kept for at least a year.

## JSON shapes

The examples use a real letter, Bosscha to Van den Berg, 21 September 1885 (`z422g`), with its `rights` filled in as proposed; the death year, timestamps and search counts are illustrative. Field names follow `data.json` where one exists, so the API is the site's own data with derived fields added; the editor-only fields (`card_position`, `featured`, `date_to_check`) are left out.

**`GET /api/v1/texts/z422g/summary`** follows Wikipedia's summary shape (`type`, `title`, `description`, `extract`, `thumbnail`, `content_urls`, `timestamp`) so existing Wikipedia preview code works with small changes.

```json
{
  "type": "text",
  "id": "z422g",
  "title": "Books go out of town only with the Directors' leave",
  "description": "Letter, J. Bosscha to J. C. van den Berg, 21 Sept. 1885",
  "extract": "Bosscha explains to Van den Berg that the library's books leave Haarlem only with the Directors' express authorisation and, as a rule, only to members.",
  "excerpt": "WelEdele Heer, In antwoord op Uw schrijven van den 10en September ll. moet ik U berichten, …",
  "language": "nl",
  "status": "draft",
  "thumbnail": {"source": "https://sources.vjbe.net/stable/z422g/card"},
  "content_urls": {
    "page": "https://sources.vjbe.net/stable/z422g",
    "scans": "https://sources.vjbe.net/stable/z422g/scans",
    "api": "https://sources.vjbe.net/api/v1/texts/z422g"
  },
  "timestamp": "2026-12-07T21:05:00Z"
}
```

**`GET /api/v1/texts/z422g`** is the full record. People are resolved from `people.json`; the collection is a short object with a link, not embedded.

```json
{
  "id": "z422g",
  "title": "Books go out of town only with the Directors' leave",
  "category": "letter",
  "summary": "Bosscha explains to Van den Berg …",
  "date": {"year": 1885, "month": 9, "day": 21, "written": "21 Sept. 1885", "sort": "1885-09-21"},
  "place": "Haarlem",
  "author": "J. Bosscha (draft)",
  "recipient": "J. C. van den Berg, teacher at the Gymnasium, Gorinchem",
  "from": [{"key": "bosscha", "name": "J. Bosscha", "api": "/api/v1/people/bosscha"}],
  "to": [{"key": "van-den-berg-jc", "name": "J. C. van den Berg", "api": "/api/v1/people/van-den-berg-jc"}],
  "collection": {"id": "ber9z", "title": "The Hollandsche Maatschappij's letters of 1885", "short_title": "HMW 165", "api": "/api/v1/collections/ber9z", "previous": "…", "next": "…"},
  "tags": [],
  "language": "Dutch",
  "status": "draft",
  "words": 100,
  "editions": [{"name": "main", "default": true, "html": "/api/v1/texts/z422g/html", "text": "/api/v1/texts/z422g/text"}],
  "translation": null,
  "source": "Manuscript in the Archief van de Hollandsche Maatschappij der Wetenschappen, …",
  "transcribed_from": "photographs taken by the editor at the Noord-Hollands Archief on 2 December 2026.",
  "source_url": null,
  "scans": [{"page": "photo 1", "url": "https://oldnews-photos.vjbe.net/hmw-444-165-1885-09-21-bosscha-to-van-den-berg/01_IMG_20261202_114557_809.webp", "licence": "editor's own photograph"}],
  "rights": {
    "text": "public-domain",
    "basis": "author-death",
    "latest_death": 1919,
    "free_from": "1990-01-01",
    "explanation": "The letters were written between 1884 and 1919 by authors who all died more than 70 years ago …",
    "editorial": "CC BY 4.0"
  },
  "citation": {
    "chicago": "J. Bosscha (draft) to J. C. van den Berg, …",
    "csl": "/api/v1/texts/z422g/citation?format=csl"
  },
  "notes": "/api/v1/texts/z422g/notes",
  "added": "2026-12-07T21:05:00Z"
}
```

**`GET /api/v1/texts`** is a list of compact records, one per exposed text, in catalogue order; at about 230 texts it is one file of roughly 100 KB, so no paging is needed yet.

```json
{"count": 230, "texts": [{"id": "z422g", "title": "…", "category": "letter", "date_sort": "1885-09-21", "collection": "ber9z", "status": "draft", "api": "/api/v1/texts/z422g"}]}
```

**`GET /api/v1/search?q=bibliotheek&limit=20`** groups passages by text, as the site's search page does, with a link that scrolls to the passage.

```json
{
  "query": "bibliotheek",
  "total": 7,
  "results": [{
    "id": "z422g",
    "title": "Books go out of town only with the Directors' leave",
    "passages": [{"edition": "main", "anchor": "p2", "pages": ["photo 1"], "text": "… boeken uit de Bibliotheek van de Hollandsche Maatschappij …", "url": "https://sources.vjbe.net/stable/z422g#p2"}]
  }]
}
```

Errors use one shape with the HTTP status: `{"error": {"status": 404, "code": "not_found", "message": "No text with id 'abcde'"}}`. A text held back by the copyright gate returns the same 404, so the API does not reveal what is in the repository but not yet free.

## How it is built and served

Yes, almost all of it can be static JSON written at build time: 13 of the 15 endpoints are files, and only search and random need PHP. The site already works this way for `index.json`, so the API adds one script to the same pipeline.

```
articles/, *.json ──> build-index.php ──> build-api.php ──> api/v1/ static files
                       (index.json)       (copyright gate)          │
                                               │                    v
                                               │  exposed ids   index.php route ──> readers, apps, Zotero
                                               └──────────────> search.php ──┘   (JSON, CORS)
                                                              (search, random)
```

The gate runs once per build; at request time PHP only serves files and runs search over the ids the build let through.

1. `./scripts/build-articles.sh` runs pandoc and `build-index.php` as today.
2. A new `scripts/build-api.php` reads `index.json`, applies the copyright gate, and writes `oldnews-articles-only/api/v1/…` as one file per resource (for example `texts/z422g.json`, `texts/z422g/summary.json`, `texts/z422g/text.txt`). Like `build-index.php`, it rewrites a file only when its content changes, so rsync uploads only what changed.
3. `php scripts/check.php` checks the API output too: every file parses, no gated id appears anywhere, and every `api` link points at a file that exists.
4. `./deploy` uploads `oldnews-articles-only/` as it does now; no change.
5. A short route in `html/index.php` (`^api/v1/(.*)`) serves the file with `Content-Type: application/json`, the CORS header, an `ETag` and `Cache-Control: public, max-age=3600`. Going through PHP rather than serving the folder directly keeps clean URLs without `.json`, works the same under Caddy locally and on the production server, and gives one place for 404s in the error shape.
6. `/api/v1/search` and `/api/v1/random` are handled in the same route by PHP: search calls the existing passage matcher in `search.php` and filters results through the list of exposed ids the build wrote (`api/v1/_exposed.json`).

Size: the built articles are 9.3 MB today, and the API would add roughly the same again (text and HTML for each exposed text, plus small metadata files), well within what rsync handles.

For bulk users, the build can also write `/api/v1/dump.zip` with every exposed text and record, so nobody has to crawl 230 × 6 URLs. Wikipedia does the same with its database dumps.

## Editing as a later option

The design is read-only, and editing can come later without changing any read endpoint. Wikipedia edits through a write API backed by a database; this site's source of truth is the git repository, so the closest fit is proposals rather than direct writes.

| Option | How it works | Fits when |
| --- | --- | --- |
| Read-only (proposed) | Static files and search only | Now |
| Corrections by proposal | `POST /api/v1/texts/{id}/corrections` with the passage, the suggested reading and an optional email; stored like the planned comments (locally to a JSON file, in production emailed to Victor), applied by hand and rebuilt | Readers start reporting transcription errors; matches the comments idea in the TODO |
| Corrections as pull requests | The same request opens a GitHub pull request against `main.md` with a bot token | The repository is public and others want to contribute regularly |
| Direct editing | Authenticated `PUT` writing `data.json` and `.md` on the server | Not recommended: the server copy would drift from git, and the static API would need a rebuild on each edit |

Any write path needs spam protection (a rate limit and a honeypot field at minimum), and accepted corrections should be credited in the text's editorial note.

## Open questions

- [ ] Which domain is canonical for the API? The README and `deploy` say sources.vjbe.net, `llm-context` says lib.vjbe.net, and commentary front matter uses plainoldtext.vjbe.net. The design assumes `$site_url` decides.
- [ ] Should commentary essays be in the API? They are Victor's own work, so they pass the gate as `own-work`, but drafts must stay out.
- [ ] Should `draft` transcriptions be exposed? The design exposes them with `status: "draft"`, as the site does.
- [ ] Which licence applies to translations and editorial notes? The TODO proposes CC0 for transcriptions and metadata and CC BY 4.0 for translations, summaries and notes; the API needs that decided before it can label them.
- [ ] Is a rate limit needed on search? At current traffic probably not; the static files can be cached by any CDN.

Suggested order of work, once agreed: add `rights` to the 12 collections and 22 standalone articles, then `build-api.php` with the summary, record and list endpoints, then search, then the citation and CSL-JSON output.
