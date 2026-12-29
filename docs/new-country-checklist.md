# New country checklist

What a new country needs, so no page is left behind. The content steps are in `content-creation-process.md` section 6;
this list covers the code, the shared pages and the launch.

## Before launch (on MAMP, committed)

- [ ] House style `docs/house-style/<cc>.md` (listed in `core.md`) and a content map `docs/content-maps/<cc>-content-map.md`.
- [ ] Migration for the `jurisdictions` row (`is_active` 0) and its source rows.
- [ ] Official domains on `FACT_SOURCE_ALLOWLIST` (`includes/fact-writer.php`). Ask Richard first.
- [ ] `includes/functions.php`, `COUNTRY_WORDING`: all of
  - `short` and `adjective` (how the name reads in a sentence)
  - `sources` (About page)
  - `not_licensed` (Disclaimer): the financial licence the site does not hold, confirmed on the regulator's own site
  - `privacy_regulator` (Privacy page): confirmed on the regulator's own site
  - `time_zones` (home page suggestion): must not overlap another country's
- [ ] `includes/placeholders.php`, `COUNTRY_TAX_YEARS`.
- [ ] `includes/text-checks.php`, `COUNTRY_TEXT_RULES`.
- [ ] Flag `public/assets/img/flags/<cc>.svg` (lower-case jurisdiction code, circle-flags), noted in
  `public/assets/fonts/LICENSES.txt` and `design-style.md`.
- [ ] Read the country's privacy and financial advice rules for anything the Disclaimer or Privacy page should add, then
  update the "Last updated" date on any page whose wording changed.

## Launch

- [ ] Migration setting `is_active` 1.
- [ ] `php scripts/check-site.php --base=https://financefactlibrary.com`. It names any live country with a detail
  missing from the list above (wording, time zones or flag).
- [ ] Look at `/`, `/disclaimer/`, `/privacy/`, `/about/` and `/how-we-check-our-figures/` on the live site.
  "How we check" lists a country's sources once it has a published figure.

## Yearly

Each December, re-read the Disclaimer, Privacy and "How we check" pages: regulator names, privacy laws and the review
schedule described can change, and no check notices. The date is in the key dates in `TODO.md`.

## Regions

A state, province or nation within a country needs nothing here: the pages word this generally. A territory with its
own financial or privacy regulator is treated as a new country.
