-- Add creation_kind for category grouping in Studio (theme/genre/situation/emotion/purpose)
-- Safe to run multiple times

START TRANSACTION;

ALTER TABLE categories
    ADD COLUMN IF NOT EXISTS creation_kind VARCHAR(20) NOT NULL DEFAULT 'theme' AFTER level;

-- 1) Set top-level kinds by explicit slug/name/id pattern
UPDATE categories
SET creation_kind = CASE
    WHEN slug LIKE 'genre-%' OR name LIKE '%장르%' OR (id BETWEEN 1000 AND 8999) THEN 'genre'
    WHEN slug LIKE 'situation-%' OR name LIKE '%상황%' OR (id BETWEEN 9000 AND 19999) THEN 'situation'
    WHEN slug LIKE 'emotion-%' OR name LIKE '%감정%' OR (id BETWEEN 20000 AND 29999) THEN 'emotion'
    WHEN slug LIKE 'purpose-%' OR name LIKE '%목적%' OR (id BETWEEN 30000 AND 39999) THEN 'purpose'
    ELSE 'theme'
END
WHERE level IN ('top', 'main', 'root', 'parent', '1', 'level1', 'lv1');

-- 2) Inherit kind to direct children
UPDATE categories child
JOIN categories parent ON parent.id = child.parent_id
SET child.creation_kind = parent.creation_kind
WHERE child.creation_kind IS NULL OR child.creation_kind = '' OR child.creation_kind = 'theme';

-- 3) One more pass for deeper descendants
UPDATE categories child
JOIN categories parent ON parent.id = child.parent_id
SET child.creation_kind = parent.creation_kind
WHERE child.creation_kind IS NULL OR child.creation_kind = '';

CREATE INDEX IF NOT EXISTS idx_categories_creation_kind ON categories (creation_kind);

COMMIT;
