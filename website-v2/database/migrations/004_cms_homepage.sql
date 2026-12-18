USE `ymr_marine`;

ALTER TABLE cms_articles
    ADD COLUMN IF NOT EXISTS homepage_position INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS in_action_position INT UNSIGNED NULL,
    ADD INDEX IF NOT EXISTS idx_cms_homepage_position (show_on_homepage, homepage_position),
    ADD INDEX IF NOT EXISTS idx_cms_in_action_position (show_in_action, in_action_position);
