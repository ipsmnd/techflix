-- Only for a database already imported from the OLD ott_platform.sql. Back it up first.
-- A fresh import of the new ott_platform.sql does not need this file.
RENAME TABLE content_new TO content;
UPDATE content c JOIN content_with_videos v ON v.id = c.id
SET c.category_id = v.category_id,
    c.content_url = COALESCE(c.content_url, v.content_url),
    c.featured = v.featured;
ALTER TABLE subscription_plans ADD COLUMN IF NOT EXISTS features TEXT DEFAULT NULL AFTER duration_days;
