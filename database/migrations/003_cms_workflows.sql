-- Run once, on the selected website database. MySQL has no ADD COLUMN IF NOT EXISTS, so a second run stops with a duplicate column error.
ALTER TABLE cms_articles
    ADD COLUMN owner_id INT UNSIGNED NULL,
    ADD COLUMN edit_version INT UNSIGNED NOT NULL DEFAULT 1,
    ADD INDEX idx_cms_articles_owner (owner_id, status);

ALTER TABLE cms_media
    ADD COLUMN width INT UNSIGNED NULL,
    ADD COLUMN height INT UNSIGNED NULL,
    ADD COLUMN credit VARCHAR(255) NULL,
    ADD COLUMN variants LONGTEXT NULL,
    ADD COLUMN deleted_at DATETIME NULL;

ALTER TABLE cms_users
    ADD COLUMN auth_version INT UNSIGNED NOT NULL DEFAULT 1,
    ADD COLUMN reset_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD COLUMN reset_expires_at DATETIME NULL,
    ADD UNIQUE INDEX uq_cms_users_reset_hash (reset_hash);

ALTER TABLE cms_activity_logs
    ADD COLUMN subject_type VARCHAR(24) NULL,
    ADD COLUMN subject_id INT UNSIGNED NULL,
    ADD INDEX idx_cms_activity_subject (subject_type, subject_id);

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
