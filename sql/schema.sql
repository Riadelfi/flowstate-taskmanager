-- ============================================================================
-- FlowState TaskManager - Back-End Task Manager (PHP & MySQL)
-- Chapter 2: Relational Database Schema (3NF, InnoDB, UTF-8mb4)
-- Compatible with MySQL 8.0+ and MariaDB 10.4+ (including Alwaysdata hosting)
-- ============================================================================
-- Note: On remote hosting (e.g., Alwaysdata), select your pre-created database
-- before importing this script. For local standalone setup, you may uncomment:
-- CREATE DATABASE IF NOT EXISTS flowstate CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE flowstate;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS task_tags;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS tags;
DROP TABLE IF EXISTS statuses;
DROP TABLE IF EXISTS priorities;
DROP TABLE IF EXISTS categories;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Categories (1:N with tasks)
-- ----------------------------------------------------------------------------
CREATE TABLE categories (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(60)  NOT NULL,
    color       CHAR(7)      NOT NULL DEFAULT '#6366F1',
    description VARCHAR(255) NULL DEFAULT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Priorities (1:N with tasks)
--    `level` provides natural numeric ordering (1 = Low ... 4 = Urgent)
-- ----------------------------------------------------------------------------
CREATE TABLE priorities (
    id    INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    name  VARCHAR(40)      NOT NULL,
    level TINYINT UNSIGNED NOT NULL,
    color CHAR(7)          NOT NULL DEFAULT '#64748B',
    PRIMARY KEY (id),
    UNIQUE KEY uq_priorities_name (name),
    UNIQUE KEY uq_priorities_level (level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Statuses (1:N with tasks)
--    `slug` decouples business rules from UI display labels
-- ----------------------------------------------------------------------------
CREATE TABLE statuses (
    id         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    name       VARCHAR(40)      NOT NULL,
    slug       VARCHAR(40)      NOT NULL,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 1,
    color      CHAR(7)          NOT NULL DEFAULT '#64748B',
    PRIMARY KEY (id),
    UNIQUE KEY uq_statuses_name (name),
    UNIQUE KEY uq_statuses_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tags (N:M with tasks via task_tags)
-- ----------------------------------------------------------------------------
CREATE TABLE tags (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(40)  NOT NULL,
    color      CHAR(7)      NOT NULL DEFAULT '#0EA5E9',
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tags_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tasks (Central entity)
-- ----------------------------------------------------------------------------
CREATE TABLE tasks (
    id             INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    title          VARCHAR(160)     NOT NULL,
    description    TEXT             NULL,
    category_id    INT UNSIGNED     NOT NULL,
    priority_id    INT UNSIGNED     NOT NULL,
    status_id      INT UNSIGNED     NOT NULL,
    due_date       DATE             NULL DEFAULT NULL,
    completion_pct TINYINT UNSIGNED NOT NULL DEFAULT 0,
    is_archived    TINYINT(1)       NOT NULL DEFAULT 0,
    created_at     TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    completed_at   TIMESTAMP        NULL DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT chk_tasks_completion_pct CHECK (completion_pct <= 100),
    CONSTRAINT fk_tasks_category FOREIGN KEY (category_id)
        REFERENCES categories (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tasks_priority FOREIGN KEY (priority_id)
        REFERENCES priorities (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tasks_status FOREIGN KEY (status_id)
        REFERENCES statuses (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_tasks_category (category_id),
    INDEX idx_tasks_priority (priority_id),
    INDEX idx_tasks_status (status_id),
    INDEX idx_tasks_due_date (due_date),
    INDEX idx_tasks_archived_status (is_archived, status_id),
    INDEX idx_tasks_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Task_Tags (Associative junction table for Many-to-Many: Tasks <-> Tags)
-- ----------------------------------------------------------------------------
CREATE TABLE task_tags (
    task_id INT UNSIGNED NOT NULL,
    tag_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (task_id, tag_id),
    CONSTRAINT fk_task_tags_task FOREIGN KEY (task_id)
        REFERENCES tasks (id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_task_tags_tag FOREIGN KEY (tag_id)
        REFERENCES tags (id) ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_task_tags_tag (tag_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
