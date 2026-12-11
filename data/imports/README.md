# data/imports

Working folder for content CSVs.

- **Here:** CSVs not yet imported, templates (for example `mortgages-boe-2026-11.csv`), figure CSVs (`import-facts.php` has no dry run, so they were not checked against the database), and a few early page-text files whose text has since been edited.
- **`archive/`:** CSVs whose content was confirmed in the live database on 11 Dec 2026 (every importer's dry run reported no differences), plus older versions of page text that a newer file replaced. Kept for the record; git history has them too.
- Scripts that export (`export-page-text.php`, the bank-rate watch) still write new files here.
- When a CSV has been imported on the server and approved, move it into `archive/` with `git mv`.
