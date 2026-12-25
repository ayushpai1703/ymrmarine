-- Phase 1 for the existing local XAMPP website schema.
USE `ymr_marine`;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cms_categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(191) NOT NULL,
    slug VARCHAR(191) NOT NULL,
    description TEXT NULL,
    display_order INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cms_categories_slug (slug),
    KEY idx_cms_categories_active_order (is_active, display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cms_media (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    original_filename VARCHAR(255) NOT NULL,
    stored_filename VARCHAR(255) NOT NULL,
    file_path VARCHAR(512) NOT NULL,
    mime_type VARCHAR(127) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    alt_text VARCHAR(255) NOT NULL DEFAULT '',
    caption TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cms_media_file_path (file_path)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cms_articles (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(191) NOT NULL,
    summary TEXT NOT NULL,
    content LONGTEXT NOT NULL COMMENT 'JSON array of heading and text objects in reading order',
    featured_image_id INT UNSIGNED NULL,
    author_name VARCHAR(191) NOT NULL DEFAULT '',
    status ENUM('draft', 'scheduled', 'published', 'archived') NOT NULL DEFAULT 'draft',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    show_on_homepage TINYINT(1) NOT NULL DEFAULT 0,
    show_in_action TINYINT(1) NOT NULL DEFAULT 0,
    display_order INT UNSIGNED NOT NULL DEFAULT 0,
    source_name VARCHAR(255) NULL,
    source_url VARCHAR(2048) NULL,
    published_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cms_articles_slug (slug),
    KEY idx_cms_articles_category (category_id, status, published_at),
    KEY idx_cms_articles_publication (status, published_at),
    KEY idx_cms_articles_homepage (show_on_homepage, status, display_order, published_at),
    KEY idx_cms_articles_in_action (show_in_action, status, display_order, published_at),
    KEY idx_cms_articles_media (featured_image_id),
    CONSTRAINT fk_cms_articles_category FOREIGN KEY (category_id)
        REFERENCES cms_categories (id) ON DELETE RESTRICT,
    CONSTRAINT fk_cms_articles_media FOREIGN KEY (featured_image_id)
        REFERENCES cms_media (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cms_regulatory_events (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    article_id INT UNSIGNED NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    regulatory_authority VARCHAR(255) NOT NULL,
    effective_date DATE NOT NULL,
    deadline_date DATE NULL,
    source_url VARCHAR(2048) NOT NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'draft',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_cms_regulatory_events_article (article_id),
    KEY idx_cms_regulatory_events_calendar (status, effective_date),
    CONSTRAINT fk_cms_regulatory_events_article FOREIGN KEY (article_id)
        REFERENCES cms_articles (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO cms_categories (name, slug, display_order)
SELECT defaults.name, defaults.slug, defaults.display_order
FROM (
    SELECT 'What''s New at YMR' AS name, 'whats-new' AS slug, 10 AS display_order
    UNION ALL SELECT 'YMR in Action', 'in-action', 20
    UNION ALL SELECT 'Events & Partnerships', 'events-partnerships', 30
    UNION ALL SELECT 'Company Milestones', 'milestones', 40
    UNION ALL SELECT 'Case Studies', 'case-studies', 50
    UNION ALL SELECT 'Regulatory Tracker', 'regulatory-tracker', 60
    UNION ALL SELECT 'Maritime Industry News', 'industry-news', 70
) AS defaults
WHERE NOT EXISTS (
    SELECT 1 FROM cms_categories AS existing WHERE existing.slug = defaults.slug
);
