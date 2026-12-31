-- Apply once to the SBCIS database. Existing domain tables are not changed.
CREATE TABLE IF NOT EXISTS admin_notifications (
    notification_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    recipient_admin_id INT UNSIGNED NOT NULL,
    event_key CHAR(64) NOT NULL,
    event_type VARCHAR(50) NOT NULL,
    category VARCHAR(20) NOT NULL,
    priority VARCHAR(10) NOT NULL,
    title VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    related_event VARCHAR(255) NULL,
    occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME NULL,
    UNIQUE KEY uq_admin_notification_event (recipient_admin_id, event_key),
    KEY idx_admin_notification_history (recipient_admin_id, occurred_at, notification_id),
    KEY idx_admin_notification_unread (recipient_admin_id, read_at),
    CONSTRAINT fk_admin_notification_recipient FOREIGN KEY (recipient_admin_id)
        REFERENCES admins(admin_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_notification_preferences (
    admin_id INT UNSIGNED NOT NULL,
    event_type VARCHAR(50) NOT NULL,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (admin_id, event_type),
    CONSTRAINT fk_admin_notification_preference_admin FOREIGN KEY (admin_id)
        REFERENCES admins(admin_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
