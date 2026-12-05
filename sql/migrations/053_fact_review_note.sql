-- A note on a figure explaining why the checks flag it, and when to look again.
-- Shown on the admin Review page's "Needs a look" row. It changes nothing about the
-- flag itself: a figure that is correct but waiting on its source (e.g. Canada's capital
-- gains inclusion rate, which the CRA states only for 2025 until its 2026 page appears)
-- stays flagged, and the note says why. Both columns are optional.
--   review_note       a short explanation, up to 500 characters
--   review_note_date  the day to check again; once it passes the row says the check is due
ALTER TABLE facts
    ADD COLUMN review_note VARCHAR(500) NULL,
    ADD COLUMN review_note_date DATE NULL;
