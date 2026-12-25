-- Select the website CMS database before applying this additive migration.
-- The original cms_regulatory_events table remains available to article-based features.
CREATE TABLE IF NOT EXISTS cms_regulations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(100) NOT NULL,
    title VARCHAR(180) NOT NULL,
    category VARCHAR(80) NOT NULL,
    jurisdiction VARCHAR(80) NOT NULL,
    authority VARCHAR(120) NOT NULL,
    instrument VARCHAR(180) NOT NULL,
    legal_status ENUM('in-force','upcoming','proposed','amended') NOT NULL,
    summary TEXT NOT NULL,
    applicability TEXT NOT NULL,
    requirements TEXT NOT NULL,
    source_url VARCHAR(2048) NOT NULL,
    reviewed_on DATE NOT NULL,
    publication_status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cms_regulations_slug (slug),
    KEY idx_cms_regulations_public (publication_status, legal_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cms_regulation_milestones (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    regulation_id INT UNSIGNED NOT NULL,
    event_key VARCHAR(100) NOT NULL,
    title VARCHAR(180) NOT NULL,
    event_type ENUM('implementation','reporting','amendment','compliance') NOT NULL,
    event_date DATE NOT NULL,
    repeats_annually TINYINT(1) NOT NULL DEFAULT 0,
    description TEXT NOT NULL,
    source_url VARCHAR(2048) NULL,
    publication_status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cms_regulation_milestone (regulation_id, event_key),
    KEY idx_cms_regulation_milestones_public (publication_status, event_date),
    CONSTRAINT fk_cms_regulation_milestones_regulation FOREIGN KEY (regulation_id)
        REFERENCES cms_regulations (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
