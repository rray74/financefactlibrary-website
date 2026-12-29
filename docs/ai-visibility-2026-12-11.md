# AI visibility (Hostinger scan), 11 Dec 2026

Hostinger's hPanel has an AI visibility scan (Analytics > AI visibility): 26 checks, 100 points, "Agent-ready" at 90.
The first scan (30 Nov) scored 71. By the end of 11 Dec 2026 the score was **86**. The scan only reads the home page
and a few site-wide files, so most fixes are site-wide.

## What was added

| Check | What we did | Where |
|---|---|---|
| `llms.txt` | A generated Markdown map of every live country, category, published page and released guide. Built from the database on each request, same rules as the sitemap (no drafts, no countries that are not live). | `public/llms.php`, rewrite in `public/.htaccess` |
| Content Signals | `Content-Signal: search=yes, ai-input=yes, ai-train=yes` in robots.txt. **`ai-train=yes` was Richard's call to confirm; change it to `ai-train=no` in `public/robots.php` if that changes.** | `public/robots.php` |
| Link header | `Link: </llms.txt>; rel="describedby"; type="text/plain", </sitemap.xml>; rel="sitemap"; ...` on every response. The value is single-quoted in `.htaccess`: escaped double quotes came out as literal backslashes on Hostinger. MAMP has no `mod_headers`, so this can only be checked live. | `public/.htaccess` |
| Markdown for agents | A request with `Accept: text/markdown` gets the content inside `<main id="main">` of any page as Markdown (headings, paragraphs, lists, tables, links made absolute). Everyone else gets HTML. `Vary: Accept` is sent on every page. Started from `includes/header.php`. | `includes/markdown-negotiation.php`, `includes/header.php` |
| More schema types | The home page now also publishes a `CollectionPage` listing the live countries (inner pages already had WebPage, BreadcrumbList, Article and so on). | `public/index.php` |
| Contact link | A `/contact/` page (email only, no form, no phone or address). Linked from the footer, in the sitemap, `ContactPage` schema. The address is not in the HTML: it is base64 in a `data-e` attribute and a few lines of script build the `mailto:` link, so scrapers see "info [at] financefactlibrary [dot] com". The About page now links to `/contact/` instead of showing a `mailto:`. | `public/contact.php`, `obfuscatedEmailLink()` in `includes/functions.php`, `includes/footer.php` |
| WebMCP search tool | `search_finance_facts` registered with `navigator.modelContext.registerTool()` (retries for five seconds in case the API arrives late; does nothing in browsers without it), plus declarative `toolname`, `tooldescription` and `toolparamdescription` on the header search form. Search covers fact pages, guides and glossary terms (29 Dec 2026) and answers `?format=json` (type, title, address, country, topic, description; `X-Robots-Tag: noindex`) for the tool. | `public/assets/js/webmcp.js`, `includes/header.php`, `public/search.php` |

Commits: llms.txt and Content-Signal (4ba872d), Markdown, Link header, Contact and schema (89e39d3, quote fix 35a3633),
contact page (a5ec316), WebMCP (f692bf2, retry d628d1d).

## What is left, and why

- **WebMCP interaction (6 points): not credited.** The scan says "No WebMCP tools registered on page load (the rendered
  homepage returned an error)". The same wording appeared on the first scan, before any change. Hostinger's own agent
  confirmed the scan's normal HTTP checks pass and only its headless renderer failed, so it never looked for the tool; the
  scan record does not expose the browser error. A real headless Chrome loads the live home page with no errors, the
  server has no PHP errors, and the home page returns 200 to headless user agents. Treat it as Hostinger's renderer; the
  next scan may credit it without any change from us.
- **MCP Server Card (4 points): deliberately skipped.** We run no MCP server; a card would advertise one that does not
  exist.
- **Organization telephone and address (2 points): none to publish.** Do not invent them.
- **`sameAs` (2 points): no social media.** If `SITE_OWNER_URL` (`includes/site-info.php`) is ever filled in with an
  https address, it is already added as the founder's `sameAs`; a real profile link on the Organization would score here.

## Gotchas

- Do not put the contact email back in plain HTML. The Organization JSON-LD still carries it in plain text on purpose
  (agents read it there); removing it is a choice to make later.
- The Markdown path is a generic HTML-to-Markdown walk of `<main>`. If a new page type changes the main container's id
  or relies on script-built content, check it with `curl -H "Accept: text/markdown" <url>`.
- A fake Googlebot user agent gets a 403 from Hostinger's edge. That is the host, not the site.
- Hostinger's activity log and hPanel do not give SSH access to web-request logs (none under `~/domains`).
