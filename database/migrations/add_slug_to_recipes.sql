-- Add slug column to recipes table
ALTER TABLE recipes ADD COLUMN slug VARCHAR(255) NULL AFTER name;

-- Create index for slug
CREATE INDEX idx_slug_user ON recipes(slug, user_id);

-- Generate slugs for existing recipes
UPDATE recipes r
SET slug = LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(
    name, ' ', '-'), '.', ''), ',', ''), '(', ''), ')', ''), '[', ''), ']', ''), '{', ''), '}', ''), '/', '-'))
WHERE slug IS NULL;

-- Make slug unique per user (add counter if duplicate)
UPDATE recipes r1
SET slug = CONCAT(r1.slug, '-', (
    SELECT COUNT(*) 
    FROM recipes r2 
    WHERE r2.user_id = r1.user_id 
    AND r2.slug = r1.slug 
    AND r2.id < r1.id
))
WHERE EXISTS (
    SELECT 1 
    FROM recipes r2 
    WHERE r2.user_id = r1.user_id 
    AND r2.slug = r1.slug 
    AND r2.id < r1.id
);

-- Make slug NOT NULL after generating all slugs
ALTER TABLE recipes MODIFY COLUMN slug VARCHAR(255) NOT NULL;






