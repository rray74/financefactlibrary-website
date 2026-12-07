-- 057_articles.sql
--
-- Articles (guides and explainers), planned 7 Dec 2026: docs/articles-plan.md, house style docs/house-style/articles.md.
-- An article goes further into one topic than a fact page can. It belongs to ONE country and never spans countries.
-- This turns the dormant article_templates table (no content, never linked) into a per-country table, and adds the link
-- table that says which fact pages an article supports. Nothing is shown anywhere until the page and importer are used.
--
-- article_templates, new columns:
--   jurisdiction_id   the country the article belongs to (required)
--   meta_title        the search-result headline (the house style says about 42 characters)
--   meta_description  the search-result snippet (140 to 155 characters, figures filled in)
--   source_list       the official pages the article rests on, one per line as "Publisher | https://address", shown in the
--                     article's Sources section. The importer checks each domain against FACT_SOURCE_ALLOWLIST.
--   reviewed_at       when a person reviewed the text (never stamped by the importer on its own)
--   released_at       when the articles drip let it out. Until then the article has no page, no sitemap entry and no
--                     "Further reading" link, so the release is slow like fact pages and glossary term pages
-- The old per-table unique slug becomes unique per country (/uk/guides/<slug>/). subject_id is no longer used (an article
-- can support many pages, see subject_articles); it stays, nullable, so nothing that referred to it breaks.
--
-- If this table already holds rows the NOT NULL column cannot be added and the statement stops with an error, which is the
-- safe outcome: nothing changes. The table had no content when this was written.
--
-- subject_articles: the fact pages an article supports, in the order "Further reading" lists the articles on a page.

ALTER TABLE article_templates
    ADD COLUMN jurisdiction_id INT NOT NULL AFTER id,
    ADD COLUMN meta_title VARCHAR(120) NULL AFTER summary,
    ADD COLUMN meta_description VARCHAR(255) NULL AFTER meta_title,
    ADD COLUMN source_list TEXT NULL AFTER body,
    ADD COLUMN reviewed_at DATETIME NULL AFTER status,
    ADD COLUMN released_at DATETIME NULL AFTER reviewed_at,
    DROP INDEX slug,
    ADD UNIQUE KEY uq_article_country_slug (jurisdiction_id, slug),
    ADD CONSTRAINT fk_article_jurisdiction FOREIGN KEY (jurisdiction_id) REFERENCES jurisdictions(id);

CREATE TABLE IF NOT EXISTS subject_articles (
    subject_id INT NOT NULL,
    article_id INT NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    PRIMARY KEY (subject_id, article_id),
    KEY idx_article (article_id),
    CONSTRAINT fk_subject_articles_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    CONSTRAINT fk_subject_articles_article FOREIGN KEY (article_id) REFERENCES article_templates(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
