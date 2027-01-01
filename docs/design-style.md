# Finance Fact Library: design style guide

How the site looks and how to build to it. This covers visual design only. For writing rules (spelling, dates, money,
tone) see `docs/house-style/`. Written 25 November 2026 from the live code: `src/input.css` (theme and custom classes),
`includes/header.php`, `includes/footer.php`, `public/fact.php` and `renderExplanation()` in `includes/functions.php`.
If this file and the code disagree, the code wins: fix this file.

**Restyle complete (25 to 27 November 2026, `docs/archive/restyle-plan.md`):** the public site and the admin editor are on daisyUI
with light and dark themes, checked as listed under "Checks" below. From now on this guide is updated in the same commit as
any change to how the site looks.

## Principles

*Rewritten for the restyle (Step 1, 25 November 2026).*

- **A reference library.** Calm, plain and easy to scan. Standard daisyUI components, used as they come, with no custom
  component CSS unless a pattern can't be built from daisyUI and Tailwind layout classes. Anything custom is named, commented
  and listed in this guide.
- **The figure is the hero.** A number is the biggest thing on its card, with its source and dates small underneath. Trust
  comes from showing the source, "since" date and "checked" date on every figure.
- **Theme tokens only.** Colour comes from daisyUI tokens, never fixed hex values or `bg-white`, so the palette can be
  changed in one place later and light and dark both work.
- **Fully responsive.** Mobile first, from a 320px phone up to a wide desktop. No horizontal page scroll, tap targets at
  least 44px, wide tables scroll inside their own container.
- **Light and dark.** Both are first-class. Every component is checked in both.
- **Same on every country page.** Country pages differ in content, never in layout or colour.

## Stack

*Rewritten for the restyle. Applied in the code in Step 2 (25 November 2026).*

Tailwind CSS 4 plus daisyUI 5, compiled by the Tailwind CLI.

- Source: `src/input.css`. Output: `public/assets/css/tailwind.css` (minified, committed).
- After any change to a template class or `src/input.css`, run `npm run build` and commit the compiled CSS. Tailwind only
  includes classes it can see in the templates, so a class that isn't in the compiled file will not show.
- `assetUrl()` adds the file's modified time to the CSS and JS addresses, so a rebuild is never missed by caches.
- **Themes: daisyUI's `light` and `dark`**, loaded as `themes: light --default, dark --prefersdark`, with their colours replaced (see Colour). The device
  setting picks the theme on a first visit, and a toggle in the header lets the visitor override it and remembers the choice.
- **No `data-theme` on `<html>`** by default: with none set, daisyUI follows the device. The script in `<head>` of
  `includes/header.php` adds `data-theme="light"` or `"dark"` only when the visitor has chosen one (stored in `localStorage`
  under `ffl-theme`, in try/catch, applied before first paint so there is no flash). Any button with the attribute
  `data-theme-toggle` switches to the other theme and keeps its accessible name (`aria-label`, "Switch to dark mode") right. Don't hard-code a
  `data-theme` anywhere else.
- **Changing the palette:** the colours are set in two `@plugin "daisyui/theme"` blocks in `src/input.css`, named `light`
  (`default: true`) and `dark` (`prefersdark: true`), using standard Tailwind colour variables. Change a token there, rebuild,
  and re-run the checks. Templates need no edits, because they only use tokens. Both flags matter: without them the stock
  daisyUI colours still apply on a first visit.
- **Changing fonts later:** the three families are mapped in the `@theme` block in `src/input.css` and loaded in
  `includes/header.php`. Change them in those two places only.

## Colour

*Rewritten 27 November 2026. The palette is now daisyUI's `light` and `dark` with every colour token replaced by a standard
Tailwind colour, set in `src/input.css`.*

Use tokens only (`bg-base-100`, `text-base-content`, `btn-primary`, `border-base-300`). Each colour has a `-content` token for
text that sits on it. Never use a raw hex value, `bg-white` or `text-black`.

| Token | Light | Dark | Use |
|---|---|---|---|
| `base-100` | white | slate-800 | Page and card surface |
| `base-200` | slate-50 | slate-900 | Footer |
| `base-300` | slate-200 | slate-950 | Rules and borders |
| `base-content` | slate-900 | slate-100 | Body text and headings; soften with opacity |
| `primary` / `-content` | indigo-600 / white | indigo-400 / slate-950 | Main buttons, key highlights |
| `secondary` / `-content` | pink-600 / white | pink-400 / slate-950 | Second brand colour |
| `accent` / `-content` | teal-700 / white | teal-400 / slate-950 | Occasional emphasis |
| `neutral` / `-content` | slate-800 / slate-50 | slate-700 / slate-50 | Dark UI surfaces such as a tooltip |
| `info` / `-content` | sky-700 / white | sky-400 / slate-950 | Informational alerts |
| `success` / `-content` | green-700 / white | green-400 / slate-950 | Success alerts |
| `warning` / `-content` | amber-400 / amber-950 | amber-400 / amber-950 | Warnings and the preview banner |
| `error` / `-content` | red-600 / white | red-400 / slate-950 | Errors and problem badges |

Rules:
- **Fill and text pairs are chosen for contrast** (4.5:1 or better, WCAG AA). Light mode puts white on a darker fill; dark mode
  puts near-black on a lighter fill. When changing a colour, change its `-content` with it and re-run the checks.
- **Change a colour in `src/input.css` only** (the `light` and `dark` blocks; the colours there are Tailwind variables such as
  `var(--color-indigo-600)`). Use standard Tailwind palette colours. Rebuild and re-check.
- **Don't give a hue a meaning.** The palette can change again, so never write "the pink one" in a template or rely on a colour
  to mean something. Use the role (`primary`, `secondary`) instead.
- Don't put a coloured badge or button inside text that has an `opacity-*` class: opacity fades the badge as well and lowers its
  contrast. Put the faded text in its own `<span>`.
- Red and green are only for errors and success, never to say a number rose or fell: pages state facts, not judgements.
- Meaning is never carried by colour alone.
- Body text is `text-base-content`. `text-primary` is the brand colour, not the text colour. Text links are plain `link`.

## Typography

*Rewritten for the restyle (Step 1). Fonts are unchanged from the old design and may change later.*

Three families, **self-hosted** (since 1 Dec 2026; no Google Fonts request). The files are in `public/assets/fonts/` (woff2, Latin and
Latin-extended subsets, licences in `LICENSES.txt`), declared with `@font-face` in `src/input.css`, and mapped in the `@theme` block
there. `includes/header.php` preloads the Latin files for Fraunces and IBM Plex Sans. Fraunces and IBM Plex Sans are variable fonts
(one file for all weights). To change a font, replace the files and the `@font-face` rules; to add a weight to Plex Mono, add a rule
with the new weight range and a file that contains it:

| Family | Tailwind | Weights | Use |
|---|---|---|---|
| Fraunces (serif) | `font-display` | 400, 600, 700 | Site name, page and section headings, figure values |
| IBM Plex Sans | `font-sans` (the body default) | 400, 500, 600 | Body text, navigation, tables, notes |
| IBM Plex Mono | `font-mono` | 500 | Small uppercase labels and dates |

*Rewritten through Step 5.* Type scale in use (don't invent new steps without a reason):

| Element | Classes |
|---|---|
| Wordmark | `font-display text-lg min-[340px]:text-base min-[360px]:text-lg sm:text-2xl font-semibold tracking-tight` |
| Page title (h1) | `font-display text-4xl font-semibold mb-3` (hero variant: `text-4xl sm:text-5xl leading-tight`) |
| Section heading (h2) | `font-display text-2xl font-semibold mb-3` |
| Sub-heading (h3, in explanations) | `font-display text-xl font-semibold mt-6 mb-2` |
| Intro / lead paragraph | `text-lg opacity-80 max-w-xl` |
| Body | default size, `leading-relaxed` in explanations |
| Small print and notes | `text-sm`; `text-xs opacity-70` for source lines |
| Section label | `font-mono text-xs uppercase tracking-wide opacity-70` |
| Figure value | `font-display text-3xl font-semibold tabular-nums break-words` (`text-2xl` in small cards) |

Rules:
- Every number that should line up uses `tabular-nums` (table cells, figure values, counts).
- Headings are semibold serif, sentence case. Don't use `font-bold` or all-caps headings. All-caps is for section labels only.
- Secondary text is made lighter with opacity, in steps: `opacity-80` (intro, supporting), `opacity-70` (captions, labels,
  source lines, empty states). Don't go below 70 for text people need to read.
- One h1 per page. Headings go in order (h1, h2, h3), not chosen for size.

## Layout and spacing

*Rewritten for the restyle (Steps 3 to 5).*

- Page width: `max-w-4xl mx-auto px-4 sm:px-6`, the same in the header, `<main>` and footer. `<main>` padding is
  `py-8 sm:py-10`. Side padding is 16px on a phone and 24px from `sm` up.
- Breakpoints used: `sm` (640px) for two-column grids and the wider footer; `md` (768px) for the header's desktop links.
- Check every page at 320, 375, 768, 1024 and 1440px. No horizontal page scroll at any width. Wide tables sit in
  `overflow-x-auto`.
- Touch targets are at least 44px: use the default button and input size, not `btn-sm`, for anything tapped on a phone.
  The default is 44px because both themes set `--size-field: 0.275rem` (daisyUI's own default gives 40px). For a text link
  on its own line use `inline-block` with `py-2.5` (body text) or `py-3.5` (`text-xs`). Links inside a sentence are exempt.
- Phone and touch rules in `src/input.css` (1 Jan 2027), so templates need no classes for them: menu links are 44px tall below
  `md` and on touch screens; dropdown menus scroll inside themselves on a short screen; inputs (not `input-sm` or `input-xs`)
  use 16px text, so iOS does not zoom on focus; h1 to h3 use `text-wrap: balance`.
- Dates never split over two lines: keep "since <date>" and "checked <date>" each in `whitespace-nowrap`.

- Reading width: prose and lists are capped, `max-w-2xl` for the explanation, `max-w-xl` for intros and short paragraphs.
  Never let body text run the full 4xl width. 
- Vertical rhythm between page sections: `mb-8` to `mb-14` (`mt-14` before the explanation, worked examples and "What's
  changed"). Between paragraphs: `mb-4`. Between a heading and its content: `mb-2` to `mb-4`.
- Figure grids: `grid sm:grid-cols-2 gap-4 sm:gap-5`. One column on a phone, two from `sm`.
- Borders are 1px, from tokens (`border-base-300`, or `border-base-content/20` where a border must be clearly visible). Use
  daisyUI's radii (`rounded-box`); don't set fixed corner sizes.

## Components

*Public components restyled in Steps 3 to 5; admin components in Step 6 (see Admin editor below).*

### Header
*Restyled in Step 3.* `includes/header.php`, a daisyUI `navbar` in a `bg-base-100` bar with a `border-b border-base-300`.
- Top row: the wordmark (`font-display`, from `SITE_NAME`) and the light and dark toggle. The toggle is a `btn btn-ghost btn-square`
  with a Lucide moon (shown in light mode) or sun (shown in dark mode) icon, swapped by the script in `<head>`; it is icon only at every width, and the accessible name
  ("Switch to dark mode") is always set. It is wired by the script in `<head>` through the `data-theme-toggle` attribute.
- Below `md`: a hamburger `btn btn-square` opens a daisyUI `dropdown` with a `menu` of the country's categories. It needs no
  JavaScript. Below `sm` that menu also holds Search and the "Dark mode" / "Light mode" item, and their two buttons leave the
  bar (country pages only), so the site name fits on one line at 320px (1 Jan 2027). From `md` up the same links sit on a second row (`menu menu-horizontal`), so any number of categories fits at
  any width. Links come from the country's categories, never typed into a page.
  Pages with no country (`/`, About, Privacy, search across all countries, errors, admin) have no menu and no hamburger,
  and the wordmark links to `/`.
  A country with a released article has a "Guides" link after the category links, in both menus.
- Hover and other states follow the site-wide rules under Motion and states.
- The wordmark is `text-lg` on a phone (`text-base` from 340px to 359px, where the logo joins it) and `text-2xl` from `sm`, so it fits on one line beside the
  hamburger and country switcher at 320px.
- Logo (1 Jan 2027): the brand mark, `favicon.svg`, sits left of the wordmark inside the same home link (`flex items-center gap-2`),
  `size-7` from 340px to 359px, `size-8` from 360px and `size-9` from `sm`, with `alt=""` because the name is beside it. It keeps its own colours in both themes. It is
  hidden below 340px (`hidden min-[340px]:block`), where it made the header look cluttered.
- Search (2 Dec 2026), in `navbar-end` first. From `md` up, a `form[role=search][aria-label="Site search"]` holding one box
  (1 Jan 2027): a `div.input w-56 lg:w-64 pr-0 gap-0` wrapping the field (`grow min-w-0`, visible placeholder, `sr-only` label) and a
  `btn btn-ghost btn-square` search icon button inside the border; below `md`, only an
  icon `btn btn-ghost btn-square` linking to the search page (a field would crowd the wordmark at 320px); on country pages below
  `sm` it is in the menu instead. Inside a country it searches
  that country; on pages with no country it searches all.
- Country switcher (2 Dec 2026), last in `navbar-end`, after search and the toggle, built by `countrySwitcher()` in
  `includes/country-switcher.php`. A `dropdown dropdown-end` (opens on focus, no JavaScript, like the mobile menu) whose button is
  `btn btn-ghost` with the current country's round flag (`size-6`), a Lucide `chevron-down`, and from `sm` up the short code
  (`font-mono text-sm uppercase`, from the URL prefix: "UK"). On a phone it is the flag and chevron only, with tighter padding
  (`px-1.5`) and the navbar's gaps set to `gap-0 sm:gap-1`, so the wordmark still fits on two lines at 320px (checked 2 Dec 2026).
  Its `aria-label` is "Country: <name>. Change country". The list is a `menu dropdown-content` (`w-56`) of every live country
  from `getActiveCountries()` (flag, name; the current one has `menu-active`, `aria-current` and a check icon) and goes to that
  country's home page. A last row, "All countries", below a menu divider, goes to the main home page. It shows only on pages that belong to a country: not on the landing page (the country cards do the job),
  About, Privacy or error pages. Hidden if only one country is live. Header only, not in the footer.

### Back button
`includes/header.php`, at the top of `<main>` (above any breadcrumb) on every public page: a `btn btn-ghost -ml-4` with a
Lucide `arrow-left` and the word "Back", which goes to the previous page. It is shown only when that page is on this site
(not on arrival from a search engine, in a new tab or without JavaScript). Not in admin, not printed.

### Footer
*Restyled in Step 3.* `includes/footer.php`, a daisyUI `footer` on `bg-base-200` with `border-t border-base-300`. It stacks on a
phone and sits in two columns from `sm` (`footer sm:footer-horizontal`). Column one is an "About this site" `footer-title`
and `link link-hover py-3 sm:pointer-fine:py-0` links (About, How we check our figures, Disclaimer, Privacy, Contact; 44px tall
on phones and touch screens, close together with a mouse, 1 Jan 2027); column two is the copyright line and the
independent-information statement. Both are on every page, and the disclaimer link must stay.

### Breadcrumb
*Restyled in Step 3.* daisyUI `breadcrumbs text-sm mb-2` around a `<ul>`, inside `<nav aria-label="Breadcrumb">`. Used on
the subject page (Category, Subcategory) and the subcategory page (Category, then the current page as plain text). The
component scrolls sideways inside itself if the trail is too wide for a phone. Don't build breadcrumbs by hand.

### Figure card
*Restyled in Step 4.* A daisyUI card on the page surface, in a `sm:grid-cols-2 gap-4 sm:gap-5` grid (one column on a phone):

```
<div class="card card-border border-base-content/20 bg-base-100">
  <div class="card-body p-4 sm:p-5 gap-1"> ... </div>
</div>
```

The source line and "More on" link sit together in a `mt-auto pt-2` block at the foot of the card, so cards in a row line up
(1 Jan 2027). daisyUI stretches every `<p>` in a `card-body`, so the value and context paragraphs carry `grow-0`.

Contents, in this order: label (`text-sm opacity-80`) with an optional region badge, the value
(`font-display text-3xl font-semibold tabular-nums break-words`), an optional context line (`text-sm opacity-80`), the source
line (`text-xs opacity-70`: linked source name, "since" date, "checked" date, separated by `&middot;`), then an optional
"More on ... &rarr;" link (`link link-hover text-xs`, underlined on hover only). The border is `base-content` at 20% so it shows in both themes.
Use `tabular-nums` on every figure that should line up. The old `.fact-card` class has been deleted from the CSS.

### Region badge
*Restyled in Step 4.* daisyUI `badge badge-outline badge-sm ml-1` next to the label of a figure that applies to one region.

### Links
*Restyled in Step 4.* daisyUI `link`. Source links and other inline links: `link`. Links that lead to another page of the
site, including those in the explanation text: plain `link` too. Don't use `link-primary` for text links: the stock dark
primary is only 3.4:1 against the dark page (below the 4.5:1 AA minimum), and a link that takes the text colour with an
underline passes whatever the palette becomes. Navigation links have no underline (menu items).
External source links open in a new tab with `target="_blank" rel="noopener"`.

### Tables (worked examples)
*Restyled in Step 4.* A daisyUI `table` inside `overflow-x-auto rounded-box border border-base-300 bg-base-100`. The wrapper
scrolls sideways on a phone, so a wide table never widens the page. The wrapper also has `scroll-table` (1 Jan 2027): the first
column stays in place while the rest scrolls, cells are tighter below `sm`, and when the table is wider than its box
`src/main.js` adds "Scroll the table sideways to see more." above it and makes the box keyboard-focusable. Header cells are
`sm:whitespace-nowrap`, so they wrap on a phone; the first column is
`font-semibold`, number columns `tabular-nums`. A `text-xs opacity-70` note sits under the table. No zebra striping.

### Change list ("What's changed")
*Restyled in Step 4.* daisyUI `timeline timeline-vertical timeline-compact max-w-2xl`. The list carries `[&_hr]:bg-base-content/40`, because the stock connecting line (`base-300`) is
nearly invisible in dark mode. Each `<li>` has an icon in
`timeline-middle px-2` (see Icons) and a `timeline-end mb-6` block: the date (`<time class="text-xs opacity-70 block">`) then one sentence with
old and new values in `font-semibold tabular-nums`. Don't add `timeline-snap-icon`: it breaks the compact layout.

### Explanation text
*Restyled in Step 4.* Built in PHP by `renderExplanation()` in `includes/functions.php`, so classes are set there, not in a
template: paragraphs `mb-4`, h2 `font-display text-2xl font-semibold mt-8 mb-3`, h3 `font-display text-xl font-semibold mt-6
mb-2`, lists `list-disc` or `list-decimal pl-6 mb-4 space-y-1`, links `link`. Wrapped in `max-w-2xl
leading-relaxed`. No images or callouts inside explanations. Tables are allowed in guides only (added 7 Dec 2026): rows written `| a | b |` become the Tables component below, built by `renderExplanationTable()`, with no glossary links in cells.

### Guides (articles, added 7 Dec 2026)
`public/guide.php` (one article) and `public/guides.php` (the index), at `/uk/guides/`. The article page is the glossary term page's layout: breadcrumb, `font-display text-4xl` h1 and a `text-lg opacity-80 max-w-xl` summary, the body in the explanation text style (`max-w-2xl leading-relaxed`), then a `Related pages` divided list, a `Figures used in this guide` grid of the same figure cards as fact pages (`card card-border`, with the region badge on a regional figure), a `Sources` list with external-link icons, and a `Reviewed` line. On a fact page, a "Further reading" section sits under the explanation when the page has released guides (`mt-14 max-w-2xl`, `font-display text-2xl` heading, a `divide-y divide-base-300` list of `link font-semibold` titles with `text-sm opacity-80` summaries); it is not drawn when there are none. The index is a `max-w-2xl divide-y divide-base-300` list of linked titles with summaries. A country with no released guide is `noindex` and out of the sitemap.

### Preview banner (admin and previews only)
*Restyled in Step 4.* A daisyUI `alert alert-warning` with `role="alert"`, because the view is not public. Don't
use it for anything a visitor sees.

### Link cards (home, category and subcategory pages)
*Restyled in Step 5.* The whole card is one link, so the whole card is the tap target:

```
<a href="..." class="card card-border border-base-content/20 bg-base-100 transition-colors">
  <div class="card-body p-5 gap-1"> <h3 class="card-title font-display text-xl">...</h3> <p class="text-sm opacity-80">...</p> </div>
</a>
```
In a `grid sm:grid-cols-2 gap-4 sm:gap-5`.

Category and subcategory pages (1 Jan 2027) add to this:
- **Category page:** the card is a plain `card`, not a link. Its h2 links to the subcategory, and under a
  `border-t border-base-300` rule it lists the published pages as `link inline-block py-2.5 sm:pointer-fine:py-1`.
- **Subcategory page:** one column of full-width link cards. Under the intro, a rule and a `dl grid sm:grid-cols-3` of the
  page's first three figures: label (with region badge), value `font-display text-2xl`, then source name and checked date in
  `text-xs opacity-70` (plain text, as the card is already a link). Last, "See the full page" and an `arrow-right` icon
  (a `span.link text-sm font-semibold`, not a second link), so it is clear the card opens the page, including on touch screens.
 The country picker on the main home page (1 Jan 2027) is a
`grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4` of the same card, `card-body p-4` with the flag above the name, and `card-title font-display text-lg`.

Above the picker, `/` can show one suggested country (29 Dec 2026): a full-width `card card-border border-primary bg-base-100`
(one row from `sm`, stacked on a phone) with one sentence ("Looks like you're in ..." from the time zone, or "Last time you chose ..." from the browser's storage)
and a `btn btn-primary h-auto min-h-12 py-2` (so a wrapped label has room) holding the flag (`size-5`), the link text and an arrow. Sent hidden and shown by an inline script,
so nothing shows without JavaScript or when there is no match. It never redirects.

### Country home page
*Rebuilt 29 Dec 2026.* In order: flag kicker, h1 and intro; below `md` a search form (`input` and `btn btn-primary`);
"Latest guides", up to three `card card-border` links in `grid md:grid-cols-3` with "All ... guides" (left out until
there is a released article); "Browse by topic", one closed `details.collapse.collapse-arrow` per category (h3 name with
the page count on the same line, then the description), holding each subcategory's mono label and `link link-hover inline-block py-2` page links in
`grid sm:grid-cols-2`, then a link to the category page. Under the closed box (1 Jan 2027), inside the same bordered wrapper, an "Often searched" label and
up to three `link text-sm` pages, ranked by Search Console clicks then impressions (`getSearchedPaths()`); a topic with no data has none; and last the recent changes and glossary links, side by side where they fit. Categories
with no published page are not listed. Section h2s are `font-display text-2xl font-semibold` over a
`border-b border-base-300` rule.

### Section label
*Restyled in Step 5.* The small uppercase label above a heading or list: `font-mono text-xs uppercase tracking-wide opacity-70`.
It's neutral text, not a brand colour, so it keeps its contrast whatever the palette becomes.

### Long-text pages (About, How we check, Disclaimer, Privacy)
*Restyled in Step 5.* One `article.max-w-2xl`: h1 `font-display text-4xl font-semibold mb-6`, a `text-lg opacity-80` lead, h2
`font-display text-2xl font-semibold mb-3`, paragraphs `mb-4` or `mb-8` before the next heading, lists `list-disc pl-6
space-y-1`, links `link`, and a `text-sm opacity-70` "Last updated" line. The live totals on How we check are a
daisyUI `stats stats-vertical sm:stats-horizontal` (stacked on a phone), and the publishers are one closed
`details.collapse.collapse-arrow` per country (flag and name as the title), each holding a `list` with `list-row py-2` and
`list-col-grow`. Sections are alphabetical, except that the reader's own country (last chosen, else from the time zone)
is moved to the top and opened.

### Article page
*Restyled in Step 5.* The body is stored HTML with no classes, so the wrapper styles its children with Tailwind arbitrary
variants (`max-w-2xl leading-relaxed [&_p]:mb-4 [&_h2]:font-display ...`). "Figures used" are the same daisyUI figure card as
the subject page, smaller (`card-body p-4`). The old `.article-body` CSS is deleted.

### Error pages
*Restyled in Step 5.* `showErrorPage()` in `includes/functions.php`: an h1 (`font-display text-4xl`), the message in
`opacity-80`, then (1 Jan 2027) a `btn btn-primary` to the home page and a `btn btn-outline` to search all countries. Still `noindex` and sent with the real 404 or 410 status.

## Admin editor

*Restyled in Step 6 (25 November 2026).* The admin pages (`public/admin/`, with `includes/admin-nav.php`) use the same theme
and the same rules as the public site: daisyUI components, tokens only, light and dark. Behaviour, form field names and the
job and AI flows are unchanged: classes and markup only.

- **Section nav:** daisyUI `tabs tabs-border` (Dashboard, Subjects, Review, Checks, Drip, Costs; the Lessons tab was retired on 5 Dec 2026), the current one `tab-active` with
  `aria-current="page"`, and Log out on its own right-aligned line ABOVE the tabs (`link link-hover`, `min-h-11`, `log-out` icon; moved 2 Dec 2026, so it is in the same place at every width). Each tab has a Lucide icon (`layout-dashboard`, `files`,
  `clipboard-check`, `lightbulb`, `log-out`). The tabs wrap onto two rows on a phone, where they use `text-sm` and tighter padding. There is no
  visible "Admin" label (removed 2 Dec 2026: with seven tabs plus Log out it pushed Log out onto its own line on a wide screen); the nav keeps `aria-label="Admin"`.
  Tabs wrap onto extra rows on a tablet or phone, which is fine now Log out is not in the row.
- **Checks page, Recently checked (10 Dec 2026):** a `table table-sm` in the same `overflow-x-auto rounded-box border border-base-300 bg-base-100` panel as the other lists; the state is a `badge badge-sm` (`badge-success` handled, `badge-warning` findings waiting, `badge-ghost` no findings, `badge-error` edited since and back in the queue).
- **Drip page (`/admin/drip.php`, 30 Nov 2026):** stat cards as on Checks; the timeline is one `rounded-box border border-base-300` panel per day with a `divide-y` list; country shown as a `badge badge-sm badge-ghost font-mono gap-1` holding the round flag (`size-3.5`) and the code (the per-country badge colours were dropped on 2 Dec 2026, because the flag tells countries apart); tier badges `badge-error` (pinned), `badge-warning` (urgent), `badge-info` (unlocks an article, added 10 Dec 2026), `badge-ghost` (scored); the score and its parts line (`font-mono text-xs`) show on scored and unlocks-an-article rows, the latter with a "closeness +0.15" part (11 Dec 2026); per-country progress uses daisyUI `progress progress-primary`, with the name and counts stacked on a phone (`flex-col sm:flex-row`). New icon `calendar-days` for the nav link.
- **Costs page (`/admin/costs.php`, 2 Dec 2026):** same stat cards as Drip and Checks (four across on a wide screen), one `table table-sm` in the usual `overflow-x-auto rounded-box border border-base-300 bg-base-100` panel with right-aligned `font-mono` money columns and a `badge badge-sm badge-ghost` on the unfinished day, a `alert alert-warning items-start` for a missing table or unpriced calls, and a one-line balance form. New nav icon `coins`. (`calendar-days` was in the Drip nav link but missing from `src/build-icons.js`, so the tab showed no icon until 2 Dec: it is in the build list now.)
- **Flash message:** a daisyUI `alert` (`alert-success`, `alert-info` or `alert-error`), set in `admin-nav.php`.
- **Panels:** the same card as the public site, `card card-border border-base-content/20 bg-base-100`, with `p-5` directly on
  it (admin panels don't use `card-body`). Whole-card links add `transition-colors` (the hover tint comes from the site-wide rules).
- **Tables:** daisyUI `table table-sm`, inside `overflow-x-auto rounded-box border border-base-300 bg-base-100`. Cells take
  their padding from the table, so don't add `py-*` or `pr-*` to `td` and `th`. Header cells keep the small mono label style.
  Wide tables scroll inside their box on a phone; the page itself never widens.
- **Status badges:** daisyUI `badge badge-sm whitespace-nowrap`: `badge-outline` for normal and live states, solid `badge-warning`
  for a draft (waiting), solid `badge-error` for a problem. Soft badges and plain red text are too faint on the page surface, so use the solid badge.
- **Review, due table (1 Jan 2027):** four columns (Figure, with its key, page and source in one cell; Current value; Last
  checked with the overdue badge; Action), so the Action buttons fit without sideways scrolling.
- **Review note (admin Review page, 5 December 2026):** under the problem text on a "Needs a look" row, a box `mt-2 rounded-box border p-2 border-base-content/20 bg-base-200` holding the note (`facts.review_note`) and, if set, a bold "Check again from <date>" line. Once the date has passed the box changes to `border-warning bg-warning/10` and the line reads "Check due since <date>". While its date is in the future the figure is not in this list at all: it moves to the "Waiting for new figures" box (below) with the note, and returns on that day. Set in the importer (`review_note`, `review_note_date` columns) or the figure form's "Review note" section.
- **Waiting for new figures (admin Review page, 6 December 2026):** a `collapse collapse-arrow border border-base-300 bg-base-100` `details` before the Due list, closed by default, title "Waiting for new figures (N)" in `font-display text-xl font-semibold`. Inside: one short line of explanation and a `table table-sm` (fact with flag and key, current value, why it waits in `text-xs max-w-sm`, "Look again from" date, and the same New value / date / Update form as Needs a look, no Still correct). A figure is listed here, and left out of the Needs a look count, the dashboard count and the alert email, when a note date is in the future, or when its tax year has ended and the following tax year started less than 30 days ago (`factWaitingUntil()` in `includes/functions.php`, `ADMIN_WAITING_LAG_DAYS`). The dashboard card says how many more are waiting. The explanation is written by the code unless the figure has its own note.
- **Couldn't be checked (admin Review page, 8 December 2026):** the same closed `collapse collapse-arrow` box as Waiting for new figures, placed before it, titled "Couldn't be checked (N)". It lists figures whose source site has blocked the automatic source check (its firewall, such as Incapsula on tenancy.govt.nz) or is down (HTTP 502, 503 or 504, such as ird.govt.nz on 11 Dec 2026) for fewer than 14 days (`ADMIN_BLOCKED_DAYS` in `includes/functions.php`): fact with flag, key and source link, current value, days blocked, and a Still correct button. They are left out of the Needs a look count, the dashboard count and the alert email until the block has lasted 14 days, when they move to Needs a look with the wording "The source site's firewall has blocked our automatic check for N days. Read it by hand". The dashboard card says how many could not be checked.
- **Content by country (admin dashboard, 11 December 2026):** under the Content cards, an `h3` (`font-display text-xl font-semibold`), one line of explanation (`text-sm opacity-80 max-w-xl`) and a `table table-sm` in `overflow-x-auto rounded-box border border-base-300 bg-base-100`: one row per country (flag, name, and a `badge badge-outline badge-sm` "not live" where the country is switched off), then Fact pages, Terms, Term pages and Articles as right-aligned "published / total" figures, with an All countries row in `tfoot` (`font-semibold`). Worked out live on every load by `getContentCountsByCountry()` in `includes/admin-queries.php`, so it needs no updating. The Drip page's "By country" list (14 December 2026) shows the same counts: under each country's progress bar a `text-xs opacity-70 mt-1` line reads "Terms published / total · term pages released / total · articles released / written".
- **Country tag (dashboard, 28 November 2026):** `badge badge-outline badge-sm font-mono ml-1` with the country code (GB, AU, CA,
  NZ, US) after a page name in the dashboard's Needs reviewing, Pages without an explanation and Google search tables
  (`printCountryBadge()` in `public/admin/index.php`). Category and subcategory pages in the search table show their name in
  plain semibold text, with no editor link.
- **Nightly check queue (`public/admin/checks.php`, 1 December 2026):** the same admin patterns, no new component. Four summary
  cards (`card card-border border-base-content/20 bg-base-100 p-5`, `lg:grid-cols-4`), a `table table-sm` in `overflow-x-auto
  rounded-box border border-base-300` for each list, `details` for a page's findings, and a `number input w-32` with a `btn-sm
  btn-primary` to save the nightly number. The Status column uses the status badge above, except that a **draft** is a solid
  `badge-warning` (a hidden page waiting to publish, not a problem, so not `badge-error`) with `circle-dashed`, and a published
  page is `badge-outline` with `circle-check`. A paused check shows a `alert alert-warning`. The page has a `Checks` tab (`clock`
  icon) in `includes/admin-nav.php`.
- **Forms:** daisyUI `input`, `textarea`, `select`, `radio`, `checkbox` and `btn` with their default borders (daisyUI 5 has no
  `-bordered` modifiers). A Save button beside a default-size box is default size too (1 Jan 2027). Sizes `input-sm`, `btn-sm` and `btn-xs` are allowed in the admin's dense tables and rows, because
  the editor is a desktop tool; use default sizes for anything that stands alone.
- **Confirmation dialog** (`ask()` in `subject.php`): a daisyUI `modal` built in JavaScript (`modal`, `modal-box`,
  `modal-action`, a solid `alert alert-warning` for the warning line), so it follows the theme. No inline colours.
- **Links and toggles:** `link` or `link link-hover`; `<summary>` toggles are `cursor-pointer link`.
- No hard-coded colours remain in the admin. Don't add `<style>` blocks or `style=` colours.

### Icons
*Added 29 Nov 2026 (icon rollout, Step 1: shared shell).* Icons are [Lucide](https://lucide.dev) (ISC licence), drawn as inline SVG by
`icon('name', 'size-5')` (`includes/icons-helper.php`, loaded by `functions.php`). No Lucide JavaScript, CDN or font.
- **Adding an icon:** add its name to the `ICONS` list in `src/build-icons.js`, run `npm run build:icons` (Node under nvm, as for
  CSS), then `npm run build:css`, and commit `includes/icons.php` (generated, don't hand-edit) and the CSS. Only the icons
  used are included, so the file stays small. Browse names at lucide.dev/icons.
- **Look:** 24px grid, 2px stroke, round caps, `currentColor`, so an icon takes its parent's text colour and follows both themes. Size
  with Tailwind: `size-4` beside small text, `size-5` default beside body text, `size-6` for a standalone button icon. Never set an
  icon's colour with a hex value.
- **Accessibility:** decorative by default (`aria-hidden="true"`), because words beside it carry the meaning. An icon-only button or
  link keeps its `aria-label` (the menu and the theme toggle do). Pass a third argument to `icon()` only for a stand-alone icon that
  needs its own name. Tap targets stay at least 40px: put the icon inside a `btn`, never make the icon itself the target.
- **Use sparingly:** an icon earns its place when it speeds recognition (menu, theme, external link, status). Not on every button.
- **Where used so far:**
  - Admin (icon rollout Step 3): tabs (above); flash and page alerts (`circle-check`, `circle-x`, `info`, `triangle-alert`), with `items-start`
    on alerts that can run to several lines so the icon stays level with the first line; primary buttons (`save`, `plus`, `check` for approve and
    apply, `x` for reject, `archive` for retire, `circle-check` for "Still correct", `refresh-cw` for Update, `log-in`); the AI action (Check with AI) uses `sparkles`; status badges (`circle-check` / `circle-dashed` on published or draft,
    `clock` on waiting or overdue, `triangle-alert` / `circle-check` on a scheduled job, `eye-off` on a fact that is not shown). Button icons are
    `size-3.5` in `btn-xs`, `size-4` in `btn-sm`, `size-5` in default buttons; badge icons are `size-3`. No icons on the
    placeholder-insert buttons or in the JavaScript-built dialog (it can't call `icon()`). The page's JavaScript replaces a button's text while a
    job runs ("Working…"), which also drops its icon; that is intended.
  - Header: the menu button and the theme toggle (moon or sun).
  - Subject page: `triangle-alert` in the preview banner; `external-link` after each source link (with "(opens in a new tab)" in `sr-only`
    text); `arrow-right` after "More on ..." links; the "What's changed" markers (`trending-up` or `trending-down` by direction,
    `circle-dot` when the change has no numeric direction), in a `timeline-middle px-2` cell.
  - Explanation text: `renderExplanation()` adds the same `external-link` mark (and `sr-only` words) to links that leave the site.
  - Small inline icons beside text use `size-3.5 inline ml-1 align-[-0.1em]` so they sit on the text baseline. Admin follows in Step 3.

### Glossary
*Added 2 Dec 2026.* Public pages `public/glossary.php` (A-Z page) and `public/glossary-term.php` (one term); helpers in
`includes/glossary.php`. Both follow the long-text page patterns: `header.mb-10` with a `font-display text-4xl` h1 and a
`text-lg opacity-80 max-w-xl` lead.
- **A-Z page:** a jump bar (1 Jan 2027: `nav sticky top-0 z-5 bg-base-100 border-b`, one row, `overflow-x-auto`; each letter a
  `btn btn-ghost w-11 px-0 md:pointer-fine:w-8 font-mono`), then a
  `section` per letter (`scroll-mt-16`, `font-display text-2xl` h2 with `border-b border-base-300`). Terms are a `dl max-w-2xl
  md:max-w-none md:columns-2 md:gap-10`, each term `mb-5 break-inside-avoid`: `dt font-semibold` (a `link` when the term has its own page), optional `dd text-sm opacity-70` aliases, and the
  short definition in a `dd`. Each term's wrapper has `id=<slug>` so text can link to `/uk/glossary/#slug`.
- **Term page:** daisyUI `breadcrumbs` (as subject pages), h1, aliases line, lead definition, the body in the same
  `max-w-2xl leading-relaxed` section as a page explanation, then "Where X is used" (`divide-y` list of links with the
  Category › Subcategory trail in `text-xs opacity-70`), "Related terms", and a `text-sm` source line with the external-link
  icon and `sr-only` "(opens in a new tab)".
- **Glossary links inside page text** (`glossaryLinkText()`): `link decoration-dotted underline-offset-4`, with the short
  definition as a `title` (a hover extra only: touch readers just tap through). First mention per page only; never in
  headings, cards or meta text.
- **Entry points:** a "Look up a <country> finance term" link on the country home (after Recent changes) and a "Glossary"
  footer column on every page of a country that has published terms. Not in the header (it is full at 320px).

- **Glossary drip timeline (`/admin/drip.php`, 6 Dec 2026):** the Glossary term pages section draws its queue exactly like the pages Timeline: one `rounded-box border border-base-300 bg-base-100` card per day (date and count in the header), one row per term (`font-mono` time, country badge, `font-semibold` term, `badge badge-sm badge-ghost` Scored, `font-mono text-xs` score, a reason line, then a `font-mono text-xs opacity-60` line of the parts: demand, country, links, plus the fact-page and related-term counts). No Priority form, because terms have no pins or needed-by dates.
- **Admin glossary page (`/admin/glossary.php`, 2 Dec 2026):** read-only, reached from a link on the Dashboard (the admin tab row is full, so there is no tab). A country picker of `btn btn-sm` links with flags and term counts (`btn-primary` for the chosen one), five small totals (`grid grid-cols-2 sm:grid-cols-5 gap-4`, the same cards as Checks and Drip; the fifth, Page waiting, counts terms that meet the quality bar but are waiting for the glossary drip), a `alert-warning` when the country is not live, then one `collapse collapse-arrow` per term inside a `max-w-3xl space-y-2` list. The summary line is the term and badges (`badge-outline` or `badge-error` for status, `badge-success` own page, `badge-info` page waiting for the drip or `badge-ghost` A-Z entry only, a `font-mono` pages-and-terms count, `badge-warning` not reviewed); the content shows the definition, aliases and link mode, the body rendered as on the public term page, the source link and the related pages and terms.

### Flags
*Added 2 Dec 2026.* Round country flags from [circle-flags](https://github.com/HatScripts/circle-flags) (MIT; credited in
`public/assets/fonts/LICENSES.txt`), one SVG per lowercase ISO code in `public/assets/img/flags/` (gb, au, ca, nz, us, ie, za, sg), drawn by
`flag($code, $class, $label)` in `includes/icons-helper.php` from a jurisdiction's `code`. They are `<img>` tags, not inline SVG,
because every file uses the same internal mask id and several inlined together would clash. Always round (`rounded-full`), sized
with Tailwind (`size-4` in small print, `size-5` beside text, `size-6` in the switcher button, `size-8` on landing cards).
- **Adding a country's flag:** copy its two-letter SVG (e.g. `ie.svg`, added 3 Dec 2026) into the folder; no code change. A missing file draws nothing
  (never a broken image), so a country can go live before its flag is added.
- **Accessibility:** decorative by default (empty `alt`), because the country's name is always written beside it. Pass the
  country name as `$label` only for a flag that stands alone. A flag is never the only signal.
- **Where they appear:** the country switcher, the landing page cards, a kicker line above the country home heading, the country in
  each all-country search result, and the "Browse by country" buttons on search. Not on the changes feed or subject pages
  (the URL and breadcrumbs already say the country). In admin (2 Dec 2026): the country tag beside page names on the dashboard (`printCountryBadge()`, a `badge badge-outline badge-sm`
  with flag and code), the Drip page's country tags and "By country" list, the Checks page's `flag, code, slug` line under each page name
  (`flex items-center gap-1`), the country in the page editor's breadcrumb, the dashboard's "Latest figure changes" (a `size-3.5` flag before each date line), the Subjects list (a flag before each page name, because a group mixes countries) and every page or fact name on the Review page (held changes, needs a look, due, overlaps; `size-4 inline-block align-[-0.2em] mr-1.5`). A `<select>` cannot hold an image, so the Subjects
  picker stays text only.

### Other daisyUI components
*Rewritten in Step 4.* Every component is a daisyUI component (card, badge, table, timeline, alert, navbar, menu, dropdown,
footer, breadcrumbs, link, btn, and the admin form controls). Plain Tailwind is for layout, spacing and type only. Use a
component's own modifiers (`btn-primary`, `alert-warning`) rather than recolouring it with utility classes, and check any new
component in light and dark and at 320px before using it.

## Motion and states

*Rewritten 29 Dec 2026.* One rule per kind of element, everywhere, public and admin. The rules are in `src/input.css`, so
templates need no hover classes; do not add `hover:` utilities.

| Element | Hover, pressed, open, current | Keyboard focus |
|---|---|---|
| Boxes and controls: link cards, `btn-ghost`, `btn-outline`, menu links, expandable headings, admin tabs | Soft tint (`base-content` at 10%), no border change or shadow. A current menu link is also `font-semibold` | The same, plus a 2px `base-content` outline |
| Text links | An underline appears (`link-hover`), or the existing underline gets thicker (`link`) | Browser and daisyUI default |
| Solid buttons (`btn-primary`) | daisyUI's darker shade | daisyUI default |
| Site name | No change | Default |

Hover rules apply only with a real pointer (`hover: hover`). The only movement is `transition-colors` on link cards. No
animation on load, no scroll effects, no carousels. Respect `prefers-reduced-motion` if anything else is ever added.

## Accessibility

*Rewritten in Step 5. The stock palette's contrast has not been measured: check it, in both themes, before relying on it,
and again after any palette override.*

- Body text is `base-content` on `base-100`. Check any new colour pairing, especially brand colours used as text or as a
  button fill, in both themes.
- Meaning is never carried by colour alone.
- Links are identifiable in body text (daisyUI `link` underlines). Keep visible focus outlines: don't remove them with
  `outline-none` unless a replacement is added.
- Icon-only buttons (the menu button and theme toggle) have an `aria-label`; decorative icons are `aria-hidden="true"`.
- Tap targets are at least 44px on a phone: default-size buttons, `py-2` on text links in lists, whole-card links.
- `<html lang>` comes from the country's locale (for example `en-GB`). Don't hard-code it.
- Navigation, breadcrumbs, tables and headings use real elements (`<nav aria-label>`, `<table>`, `<h1>` to `<h3>`), and
  pages carry breadcrumb JSON-LD.
- Print (1 Dec 2026): `@media print` in `src/input.css`. Printing always uses the light palette (the light theme's tokens are re-applied, so a
  device in dark mode or a saved dark theme still prints dark text on white), external links in `main` print their address after the text,
  headings stay with the text after them, and cards, table rows and list items are not split across pages. Things with no use on paper carry
  `print:hidden` in the templates (menu button, theme toggle, main nav, footer links, the feed and "recent changes" links, the 404 button). The
  wordmark stays. The footer has a print-only paragraph (`hidden print:block`) giving the page's address and saying figures change. When adding
  a control that only works on screen, give it `print:hidden`.
- Search results (2 Dec 2026), `public/search.php` at `/uk/search/` and `/search/` (all countries): `noindex`, not in the sitemap. A `<header>`
  (h1, one line saying which country is searched plus a `link` to widen or narrow it), a `form[role=search][aria-label="Search this page"]`
  (`label` `font-semibold`, `input flex-1 min-w-0` and `btn btn-primary` with the `search` icon, in a `max-w-xl` flex row), a `role="status"`
  count line (`opacity-80`), then one `<section class="mb-10">` per kind that has results (**Pages**, **Guides**, **Terms**; added 29 Dec
  2026. A query that is exactly a glossary term lifts that term into a **Definition** group at the top, and the rest become
  **Other terms**), with an h2 (`font-display text-2xl font-semibold mb-3`), a `text-sm opacity-70` "Showing the best N" line when the group is full,
  and a `ul.max-w-2xl.divide-y` list (1 Jan 2027; cards before): the title as a `link font-display text-lg font-semibold`,
  then a `text-xs opacity-70` trail and a `text-sm opacity-80` description. `break-words` keeps a long word inside 320px.
  browse instead of a dead end. Matching and ranking: `includes/search.php`.
- Recent changes (1 Dec 2026), `public/changes.php` at `/uk/changes/` (one per country) and an Atom feed at `/uk/changes/feed.xml`: a `<header>`
  (h1, intro `text-lg opacity-80 max-w-xl`, and a "Subscribe with an Atom feed" `link` with the `rss` icon and `min-h-11`), then one
  `<section class="mb-10">` per month with an h2 (`font-display text-2xl font-semibold mb-3`) and a `ul.max-w-2xl` with one item per
  page per day (1 Jan 2027), `py-3 border-b border-base-300`: a `<time class="text-xs opacity-70 block">`, the page as an h3 `link
  font-semibold`, then a `text-sm` list of its figures, each "label" left and "rose from **old** to **new**" right
  (`flex flex-wrap justify-between`). The country home links to it under the intro (`link`, `arrow-right` icon, `min-h-11`).
  The wording comes from `changeVerb()` in `includes/functions.php`, shared with each page's "What's changed" timeline.
- Page dates (1 Dec 2026): under a subject page's intro, `text-xs opacity-70 mt-3`: "Last updated <date> · Text reviewed <date>", each in a
  `<time datetime>`. They match `dateModified` and `lastReviewed` in the structured data; the review date appears only once a person has reviewed the text.
- Page outline (29 Nov 2026): headings never skip a level (h1, then h2, then h3). Category and subcategory cards are h2; on a subject
  page the figures sit in a section with a visually hidden h2 "Key figures", each figure is an `<li>` holding an `<article>`
  with its label as an h3. Page-title blocks are `<header>`. Dates use `<time datetime>`. The footer note is a `<div>`, not an `<aside>`.
- Skip link (29 Nov 2026): the first element in `<body>` is "Skip to main content", classes `sr-only focus:not-sr-only focus:fixed
  focus:top-2 focus:left-2 focus:z-50 focus:px-5 focus:py-3 focus:shadow-lg btn btn-primary`. It is hidden until keyboard focus
  and jumps to `<main id="main" tabindex="-1">`. The nav link for the current category carries `aria-current="true"`
  (set in `includes/header.php`). Worked-example tables have a visually hidden `<caption>`.
- The site has no photos or illustrations (only the brand mark and share image, see Brand assets). Add alt text if any are ever added. The share image's alt text is set in `includes/header.php`.

## Brand assets

*Added 28 November 2026.* The mark is a white "F" (for Fact) on an indigo-600 rounded square, with an amber-400 dot as the
data point: standard Tailwind colours, no font needed, so it stays sharp at 16px. If the primary colour changes (see Colour),
change the indigo here too, rebuild the images and re-check.

| File | Size | Used for |
|---|---|---|
| `public/assets/img/favicon.svg` | any | Browser tab icon (modern browsers) and the header logo. The source for the PNGs |
| `public/assets/img/favicon-32.png` | 32x32 | Tab icon where SVG isn't supported |
| `public/favicon.ico` | 48x48 (PNG inside) | Browsers that ask for `/favicon.ico` by default, so it lives in the web root |
| `public/assets/img/apple-touch-icon.png` | 180x180, opaque | iPhone and iPad "Add to Home Screen" (iOS rounds the corners itself) |
| `public/assets/img/og-default.png` | 1200x630 | Social share image for every public page. Source: `src/brand/og-default.html` |

- **Where they're linked:** `includes/header.php`. Icons and `theme-color` (white in light, slate-800 in dark, to match the page)
  go on every page. The Open Graph and `twitter:card` tags go only on public pages (not `noindex` ones such as admin and error
  pages). Page title, description and canonical address come from each page's own `$pageTitle`, `$metaDescription` and
  `$canonicalPath`; the image is the same default for every page. The icon links use `assetUrl()`, so a changed file is never
  missed by caches.
- **Rebuilding the share image** (from the project root; needs Google Chrome and an internet connection for the fonts):
  `"/Applications/Google Chrome.app/Contents/MacOS/Google Chrome" --headless=new --disable-gpu --hide-scrollbars
  --window-size=1200,630 --virtual-time-budget=15000 --screenshot=public/assets/img/og-default.png
  file://$PWD/src/brand/og-default.html`.
- **Rebuilding the icons:** edit `favicon.svg`, then render it at 32, 48 and 180px the same way (the 180px apple icon is the
  same drawing on a full-bleed indigo square, with no rounded corners). Pack the 48px PNG into `favicon.ico` with a one-image
  ICO header.
- Share previews are cached by Facebook, LinkedIn, X and messaging apps for days. After changing the image, use each
  service's own "refresh" tool, or add a version to the image address.

## Checks

Run these before shipping any visual change. Last full run: 27 November 2026, 21 pages (public and admin) at 320, 375, 768,
1024 and 1440px, with contrast measured in both themes at 320 and 1024px.

- **No horizontal page scroll** at any of those widths. Result: none on any page.
- **Contrast** of every piece of text against its real background, in light and dark (WCAG AA: 4.5:1, or 3:1 for large
  text). Result: all text passes, except the decorative breadcrumb separators noted below.
- **Tap targets** of block-level links and buttons at 375px on public pages are at least 40px. Result: none smaller. (Admin
  keeps small controls, see Admin editor.)
- **Palette fixed 27 November 2026:** the stock daisyUI palette failed in dark mode (primary button label 4.13:1, solid error
  badge 3.3:1). With the Tailwind palette in Colour, every text and fill pair on the checked pages passes in both themes. The
  one remaining report is the decorative "/" between admin breadcrumb levels (`aria-hidden`), which is not read.
- Test on MAMP with real pages: a long subject page, one with regional badges, one with a wide table, the error page, and
  the admin editor. A local admin session can be faked for testing without the real credentials by a throwaway PHP
  `auto_prepend_file` that sets `$_SESSION['admin_user']` and `$_SESSION['admin_last_seen']`; keep it out of the repo.
- Headless Chrome ignores window widths under about 500px, so test phone widths with a 375px or 320px `<iframe>`.

## Adding or changing design

1. Reuse a pattern above first. Most pages need no new classes.
2. If a pattern is missing, build it from daisyUI components first. Only if that can't be done, add a named class to
   `src/input.css` with a comment saying why, and list it in this guide.
3. Run `npm run build`, check the page at phone width and at desktop width on MAMP, and commit the compiled
   `public/assets/css/tailwind.css` with the change.
4. Update this file in the same commit.
5. Changing the palette or fonts is expected (see Stack) but affects every page: check each page type in both themes.
