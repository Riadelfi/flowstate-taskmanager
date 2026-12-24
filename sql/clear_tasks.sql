-- ============================================================================
-- FlowState TaskManager - Clear All Tasks (Reset Task Board to Zero)
-- Run this in Alwaysdata phpMyAdmin if you previously imported sample tasks
-- and want to wipe all tasks while preserving Categories, Priorities, Statuses & Tags.
-- ============================================================================

DELETE FROM task_tags;
DELETE FROM tasks;
ALTER TABLE tasks AUTO_INCREMENT = 1;
