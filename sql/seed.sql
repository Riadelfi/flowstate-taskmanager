-- ============================================================================
-- FlowState TaskManager - Back-End Task Manager (PHP & MySQL)
-- Chapter 2: Starter Lookup Seed Data (Starts with 0 Tasks)
-- Populates essential lookup tables (Categories, Priorities, Statuses, Tags)
-- so users start from a clean empty task board ready to create their own tasks.
-- ============================================================================

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- 1. Starter Categories (1:N with tasks — editable in Categories & Tags page)
-- ----------------------------------------------------------------------------
INSERT INTO categories (id, name, color, description) VALUES
    (1, 'Studies',  '#0F766E', 'University coursework, labs, exams, and reading'),
    (2, 'Work',     '#2563EB', 'Professional projects, coding deliverables, and meetings'),
    (3, 'Personal', '#7C3AED', 'Self-improvement, health, and personal milestones'),
    (4, 'Shopping', '#D97706', 'Groceries, supplies, and equipment purchases'),
    (5, 'Home',     '#059669', 'Household chores, maintenance, and errands');

-- ----------------------------------------------------------------------------
-- 2. Priorities (1:N with tasks — ordered naturally by `level`)
-- ----------------------------------------------------------------------------
INSERT INTO priorities (id, name, level, color) VALUES
    (1, 'Low',    1, '#64748B'),
    (2, 'Medium', 2, '#0284C7'),
    (3, 'High',   3, '#D97706'),
    (4, 'Urgent', 4, '#DC2626');

-- ----------------------------------------------------------------------------
-- 3. Statuses (1:N with tasks — business rules keyed by `slug`)
-- ----------------------------------------------------------------------------
INSERT INTO statuses (id, name, slug, sort_order, color) VALUES
    (1, 'Pending',     'pending',     1, '#C98A2E'),
    (2, 'In Progress', 'in_progress', 2, '#0F766E'),
    (3, 'Completed',   'completed',   3, '#15803D');

-- ----------------------------------------------------------------------------
-- 4. Starter Tags (N:M with tasks via task_tags — editable in Categories & Tags)
-- ----------------------------------------------------------------------------
INSERT INTO tags (id, name, color) VALUES
    (1, 'Exam',      '#DC2626'),
    (2, 'Deep Work', '#0F766E'),
    (3, 'Deadline',  '#D95D39'),
    (4, 'Quick Win', '#15803D'),
    (5, 'Reading',   '#7C3AED'),
    (6, 'Online',    '#0284C7'),
    (7, 'Errand',    '#CA8A04');

-- Tasks table intentionally left empty so users start fresh from zero.
