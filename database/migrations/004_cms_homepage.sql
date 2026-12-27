-- Run once, on the selected website database. MySQL has no ADD COLUMN IF NOT EXISTS, so a second run stops with a duplicate column error.
ALTER TABLE cms_articles
    ADD COLUMN homepage_position INT UNSIGNED NULL,
    ADD COLUMN in_action_position INT UNSIGNED NULL,
    ADD INDEX idx_cms_homepage_position (show_on_homepage, homepage_position),
    ADD INDEX idx_cms_in_action_position (show_in_action, in_action_position);
