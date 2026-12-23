USE `ymr_marine`;

ALTER TABLE cms_articles
    ADD COLUMN IF NOT EXISTS owner_id INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS edit_version INT UNSIGNED NOT NULL DEFAULT 1,
    ADD INDEX IF NOT EXISTS idx_cms_articles_owner (owner_id, status);

ALTER TABLE cms_media
    ADD COLUMN IF NOT EXISTS width INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS height INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS credit VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS variants LONGTEXT NULL,
    ADD COLUMN IF NOT EXISTS deleted_at DATETIME NULL;

ALTER TABLE cms_users
    ADD COLUMN IF NOT EXISTS auth_version INT UNSIGNED NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS reset_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD COLUMN IF NOT EXISTS reset_expires_at DATETIME NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_cms_users_reset_hash (reset_hash);

ALTER TABLE cms_activity_logs
    ADD COLUMN IF NOT EXISTS subject_type VARCHAR(24) NULL,
    ADD COLUMN IF NOT EXISTS subject_id INT UNSIGNED NULL,
    ADD INDEX IF NOT EXISTS idx_cms_activity_subject (subject_type, subject_id);

CREATE TABLE IF NOT EXISTS cms_article_revisions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    article_id INT UNSIGNED NOT NULL,
    modified_by INT UNSIGNED NULL,
    snapshot LONGTEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_cms_revision_article (article_id, id),
    CONSTRAINT fk_cms_revision_article FOREIGN KEY (article_id) REFERENCES cms_articles (id) ON DELETE RESTRICT,
    CONSTRAINT fk_cms_revision_actor FOREIGN KEY (modified_by) REFERENCES cms_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cms_article_autosaves (
    article_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    base_version INT UNSIGNED NOT NULL,
    snapshot LONGTEXT NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (article_id, user_id),
    CONSTRAINT fk_cms_autosave_article FOREIGN KEY (article_id) REFERENCES cms_articles (id) ON DELETE CASCADE,
    CONSTRAINT fk_cms_autosave_user FOREIGN KEY (user_id) REFERENCES cms_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cms_settings (
    setting_key VARCHAR(64) NOT NULL PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
