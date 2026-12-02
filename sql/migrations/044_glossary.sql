-- 044_glossary.sql
--
-- The glossary: one per country (decided 2 Dec 2026), official terms only, definitions explain the concept and never
-- state a figure. See docs/TODO.md and docs/house-style/glossary.md. Nothing existing is changed.
--
-- glossary_terms: one row per term per country.
--   term              the term as the official source writes it, e.g. Personal Allowance
--   slug              the term's address, /uk/glossary/<slug>/ (unique within a country)
--   aliases           other ways the text writes it, separated by | (e.g. PAYE|Pay As You Earn). Used for auto-linking
--   short_definition  one or two sentences, shown on the A-Z page and at the top of the term page (no figures)
--   body              optional longer text for the term's own page (same format as a page explanation). A term page
--                     exists only when it has a body and at least two related pages or terms (the SEO quality bar);
--                     without them the term stays an entry on the A-Z page
--   source_url        the official page the definition rests on (domain must be on FACT_SOURCE_ALLOWLIST)
--   link_mode         auto = linked wherever the text says it, ignoring case; exact = only when the case matches (for
--                     acronyms and official names); off = never linked automatically (an ambiguous everyday word)
--   status            only published terms show or link
--   reviewed_at       when a person last reviewed the definition (never stamped by the importer on its own)
--
-- glossary_term_subjects: the fact pages a term relates to (shown on the term's page).
-- glossary_term_related: pairs of related terms. Stored once; shown from both sides.

CREATE TABLE IF NOT EXISTS glossary_terms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jurisdiction_id INT NOT NULL,
    term VARCHAR(120) NOT NULL,
    slug VARCHAR(120) NOT NULL,
    aliases VARCHAR(500) NULL,
    short_definition VARCHAR(400) NOT NULL,
    body MEDIUMTEXT NULL,
    source_url VARCHAR(500) NOT NULL,
    source_publisher VARCHAR(150) NULL,
    link_mode ENUM('auto','exact','off') NOT NULL DEFAULT 'auto',
    status ENUM('draft','published') NOT NULL DEFAULT 'draft',
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_glossary_term_slug (jurisdiction_id, slug),
    INDEX idx_glossary_status (jurisdiction_id, status),
    CONSTRAINT fk_glossary_terms_jurisdiction FOREIGN KEY (jurisdiction_id) REFERENCES jurisdictions (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS glossary_term_subjects (
    term_id INT NOT NULL,
    subject_id INT NOT NULL,
    PRIMARY KEY (term_id, subject_id),
    CONSTRAINT fk_glossary_ts_term FOREIGN KEY (term_id) REFERENCES glossary_terms (id) ON DELETE CASCADE,
    CONSTRAINT fk_glossary_ts_subject FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS glossary_term_related (
    term_id INT NOT NULL,
    related_term_id INT NOT NULL,
    PRIMARY KEY (term_id, related_term_id),
    CONSTRAINT fk_glossary_tr_term FOREIGN KEY (term_id) REFERENCES glossary_terms (id) ON DELETE CASCADE,
    CONSTRAINT fk_glossary_tr_related FOREIGN KEY (related_term_id) REFERENCES glossary_terms (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
