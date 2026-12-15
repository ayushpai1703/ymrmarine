CREATE TABLE IF NOT EXISTS admin_access_permissions (
    user_id INT NOT NULL,
    permission_key VARCHAR(40) NOT NULL,
    is_allowed TINYINT(1) NOT NULL DEFAULT 1,
    updated_by INT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, permission_key),
    KEY idx_admin_access_updated_by (updated_by),
    CONSTRAINT fk_admin_access_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
