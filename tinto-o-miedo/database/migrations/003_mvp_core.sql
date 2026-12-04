-- 003: núcleo MVP local (cuenta endurecida, perfil, ciudad, disponibilidad,
-- solicitudes, conexiones, planes, avisos, seguridad y moderación).
-- Escrita para MariaDB 10.11+ (hosting reportado: 11.8). El migrador ejecuta
-- sentencia por sentencia separando por punto y coma: no usar ese carácter
-- dentro de textos o comentarios de esta migración.

-- Los nombres de perfil pueden repetirse (D-029). El prototipo tenía un índice único.
ALTER TABLE profiles DROP INDEX IF EXISTS uq_profiles_display_name;
ALTER TABLE profiles DROP COLUMN IF EXISTS city;
ALTER TABLE profiles DROP COLUMN IF EXISTS interests_text;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS adult_confirmed_at DATETIME NULL AFTER password_hash,
    ADD COLUMN IF NOT EXISTS terms_version VARCHAR(20) NULL,
    ADD COLUMN IF NOT EXISTS terms_accepted_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS status ENUM('active','suspended','banned','closed') NOT NULL DEFAULT 'active',
    ADD COLUMN IF NOT EXISTS suspended_until DATETIME NULL,
    ADD COLUMN IF NOT EXISTS closed_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS role ENUM('member','moderator') NOT NULL DEFAULT 'member',
    ADD COLUMN IF NOT EXISTS email_reminders TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS session_version INT UNSIGNED NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS updated_at DATETIME NULL;

CREATE TABLE IF NOT EXISTS cities (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    geoname_id INT UNSIGNED NULL,
    name VARCHAR(160) NOT NULL,
    name_es VARCHAR(160) NULL,
    search_name VARCHAR(160) NOT NULL,
    country_code CHAR(2) NOT NULL,
    country_name VARCHAR(80) NOT NULL,
    admin1_name VARCHAR(120) NULL,
    timezone VARCHAR(64) NOT NULL,
    population INT UNSIGNED NOT NULL DEFAULT 0,
    source ENUM('seed','geonames') NOT NULL DEFAULT 'seed',
    active TINYINT(1) NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cities_geoname (geoname_id),
    KEY ix_cities_search (search_name),
    KEY ix_cities_country (country_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE profiles
    ADD COLUMN IF NOT EXISTS city_id INT UNSIGNED NULL AFTER display_name,
    ADD COLUMN IF NOT EXISTS city_opt_out TINYINT(1) NOT NULL DEFAULT 0 AFTER city_id,
    ADD COLUMN IF NOT EXISTS availability ENUM('paused','available') NOT NULL DEFAULT 'paused' AFTER city_opt_out,
    ADD COLUMN IF NOT EXISTS availability_updated_at DATETIME NULL AFTER availability,
    ADD CONSTRAINT fk_profiles_city FOREIGN KEY IF NOT EXISTS (city_id) REFERENCES cities (id);

CREATE TABLE IF NOT EXISTS interests (
    id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    label VARCHAR(60) NOT NULL,
    sort_order SMALLINT NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_interests_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_interests (
    user_id BIGINT UNSIGNED NOT NULL,
    interest_id SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, interest_id),
    KEY ix_user_interests_interest (interest_id),
    CONSTRAINT fk_user_interests_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_interests_interest FOREIGN KEY (interest_id) REFERENCES interests (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    expires_at DATETIME NOT NULL,
    consumed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_password_reset_token_hash (token_hash),
    KEY ix_password_reset_user (user_id, expires_at),
    CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS action_rate_limits (
    bucket_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    hits SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    window_started_at DATETIME NOT NULL,
    PRIMARY KEY (bucket_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS connection_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sender_id BIGINT UNSIGNED NOT NULL,
    receiver_id BIGINT UNSIGNED NOT NULL,
    mode ENUM('choose','surprise') NOT NULL,
    status ENUM('pending','accepted','rejected','withdrawn','expired') NOT NULL DEFAULT 'pending',
    active_pair VARCHAR(41) CHARACTER SET ascii COLLATE ascii_bin NULL,
    created_at DATETIME NOT NULL,
    expires_at DATETIME NOT NULL,
    responded_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_requests_active_pair (active_pair),
    KEY ix_requests_receiver (receiver_id, status),
    KEY ix_requests_sender (sender_id, status),
    KEY ix_requests_expiry (status, expires_at),
    CONSTRAINT fk_requests_sender FOREIGN KEY (sender_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_requests_receiver FOREIGN KEY (receiver_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS connections (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_low_id BIGINT UNSIGNED NOT NULL,
    user_high_id BIGINT UNSIGNED NOT NULL,
    request_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    closed_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_connections_pair (user_low_id, user_high_id),
    KEY ix_connections_high (user_high_id),
    CONSTRAINT fk_connections_low FOREIGN KEY (user_low_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_connections_high FOREIGN KEY (user_high_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plans (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    connection_id BIGINT UNSIGNED NOT NULL,
    proposer_id BIGINT UNSIGNED NOT NULL,
    kind ENUM('in_person','call') NOT NULL,
    call_provider ENUM('zoom','meet','teams') NULL,
    scheduled_at DATETIME NOT NULL COMMENT 'UTC',
    timezone VARCHAR(64) NOT NULL,
    city_id INT UNSIGNED NOT NULL,
    place_name VARCHAR(120) NULL,
    place_address VARCHAR(200) NULL,
    status ENUM('proposed','awaiting_link','confirmed','rejected','expired','cancelled','superseded','withdrawn') NOT NULL DEFAULT 'proposed',
    supersedes_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    expires_at DATETIME NOT NULL,
    responded_at DATETIME NULL,
    confirmed_at DATETIME NULL,
    cancelled_at DATETIME NULL,
    cancelled_by BIGINT UNSIGNED NULL,
    link_url VARCHAR(500) NULL,
    link_owner_id BIGINT UNSIGNED NULL,
    link_confirmed_at DATETIME NULL,
    reminder24_sent_at DATETIME NULL,
    reminder1_sent_at DATETIME NULL,
    feedback_nudge_sent_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY ix_plans_connection (connection_id, status),
    KEY ix_plans_status_time (status, scheduled_at),
    KEY ix_plans_expiry (status, expires_at),
    CONSTRAINT fk_plans_connection FOREIGN KEY (connection_id) REFERENCES connections (id) ON DELETE CASCADE,
    CONSTRAINT fk_plans_city FOREIGN KEY (city_id) REFERENCES cities (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plan_changes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    plan_id BIGINT UNSIGNED NOT NULL,
    requested_by BIGINT UNSIGNED NOT NULL,
    scheduled_at DATETIME NOT NULL COMMENT 'UTC',
    timezone VARCHAR(64) NOT NULL,
    city_id INT UNSIGNED NOT NULL,
    place_name VARCHAR(120) NULL,
    place_address VARCHAR(200) NULL,
    status ENUM('pending','awaiting_link','applied','rejected','expired','withdrawn') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL,
    expires_at DATETIME NOT NULL,
    responded_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY ix_plan_changes_plan (plan_id, status),
    KEY ix_plan_changes_expiry (status, expires_at),
    CONSTRAINT fk_plan_changes_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plan_feedback (
    plan_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    happened TINYINT(1) NULL,
    would_repeat TINYINT(1) NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (plan_id, user_id),
    CONSTRAINT fk_plan_feedback_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE CASCADE,
    CONSTRAINT fk_plan_feedback_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS favorites (
    user_id BIGINT UNSIGNED NOT NULL,
    favorite_user_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (user_id, favorite_user_id),
    CONSTRAINT fk_favorites_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_favorites_target FOREIGN KEY (favorite_user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blocks (
    blocker_id BIGINT UNSIGNED NOT NULL,
    blocked_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (blocker_id, blocked_id),
    KEY ix_blocks_blocked (blocked_id),
    CONSTRAINT fk_blocks_blocker FOREIGN KEY (blocker_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_blocks_blocked FOREIGN KEY (blocked_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reports (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reporter_id BIGINT UNSIGNED NOT NULL,
    reported_id BIGINT UNSIGNED NOT NULL,
    category ENUM('harassment','impersonation','minor','spam','meeting_conduct','other') NOT NULL,
    description VARCHAR(500) NULL,
    status ENUM('open','closed') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL,
    due_at DATETIME NOT NULL,
    overdue_notified_at DATETIME NULL,
    closed_at DATETIME NULL,
    reviewer_id BIGINT UNSIGNED NULL,
    outcome ENUM('no_action','warning','suspension','closure') NULL,
    internal_note VARCHAR(500) NULL,
    PRIMARY KEY (id),
    KEY ix_reports_status (status, due_at),
    KEY ix_reports_reported (reported_id),
    CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_id) REFERENCES users (id),
    CONSTRAINT fk_reports_reported FOREIGN KEY (reported_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS moderation_actions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    report_id BIGINT UNSIGNED NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    action ENUM('warning','suspension','closure') NOT NULL,
    suspended_until DATETIME NULL,
    moderator_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    appeal_deadline DATETIME NOT NULL,
    reverted_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY ix_moderation_actions_user (user_id),
    CONSTRAINT fk_moderation_actions_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_moderation_actions_report FOREIGN KEY (report_id) REFERENCES reports (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appeals (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    action_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    body VARCHAR(1000) NOT NULL,
    status ENUM('open','upheld','reverted') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL,
    due_at DATETIME NOT NULL,
    reviewer_id BIGINT UNSIGNED NULL,
    decided_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_appeals_action (action_id),
    CONSTRAINT fk_appeals_action FOREIGN KEY (action_id) REFERENCES moderation_actions (id),
    CONSTRAINT fk_appeals_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    kind VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    body VARCHAR(300) NOT NULL,
    link VARCHAR(200) NULL,
    dedupe_key VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NULL,
    created_at DATETIME NOT NULL,
    read_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_notifications_dedupe (dedupe_key),
    KEY ix_notifications_user (user_id, read_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_outbox (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    purpose VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    subject VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    status ENUM('pending','sent','failed','cancelled') NOT NULL DEFAULT 'pending',
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    next_attempt_at DATETIME NOT NULL,
    last_error VARCHAR(200) NULL,
    dedupe_key VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NULL,
    created_at DATETIME NOT NULL,
    sent_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_email_outbox_dedupe (dedupe_key),
    KEY ix_email_outbox_due (status, next_attempt_at),
    CONSTRAINT fk_email_outbox_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS security_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NULL,
    event VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY ix_security_events_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
