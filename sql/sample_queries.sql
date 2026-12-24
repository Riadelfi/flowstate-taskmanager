-- ============================================================================
-- FlowState TaskManager - Sample Multi-Table JOIN & Aggregation SQL Queries
-- Demonstrates relational querying used across the PHP repositories
-- ============================================================================

-- 1. Full task list with joined Category, Priority, Status, and aggregated Tags
SELECT
    t.id,
    t.title,
    c.name  AS category_name,
    p.name  AS priority_name,
    p.level AS priority_level,
    s.name  AS status_name,
    t.due_date,
    t.completion_pct,
    GROUP_CONCAT(tg.name ORDER BY tg.name SEPARATOR ', ') AS tag_list
FROM tasks t
INNER JOIN categories c ON c.id = t.category_id
INNER JOIN priorities p ON p.id = t.priority_id
INNER JOIN statuses   s ON s.id = t.status_id
LEFT JOIN  task_tags tt ON tt.task_id = t.id
LEFT JOIN  tags      tg ON tg.id = tt.tag_id
WHERE t.is_archived = 0
GROUP BY t.id
ORDER BY p.level DESC, t.due_date ASC;

-- 2. Count of active tasks per Status (including statuses with 0 tasks)
SELECT
    s.id,
    s.name,
    s.slug,
    COUNT(t.id) AS task_count
FROM statuses s
LEFT JOIN tasks t ON t.status_id = s.id AND t.is_archived = 0
GROUP BY s.id, s.name, s.slug, s.sort_order
ORDER BY s.sort_order ASC;

-- 3. Overdue active tasks (not completed and due_date < CURDATE())
SELECT
    t.id,
    t.title,
    t.due_date,
    DATEDIFF(CURDATE(), t.due_date) AS days_overdue,
    p.name AS priority_name,
    c.name AS category_name
FROM tasks t
INNER JOIN priorities p ON p.id = t.priority_id
INNER JOIN categories c ON c.id = t.category_id
INNER JOIN statuses   s ON s.id = t.status_id
WHERE t.is_archived = 0
  AND s.slug <> 'completed'
  AND t.due_date IS NOT NULL
  AND t.due_date < CURDATE()
ORDER BY t.due_date ASC;

-- 4. Tasks filtered by a specific Tag (Many-to-Many query)
SELECT
    t.id,
    t.title,
    c.name AS category_name,
    s.name AS status_name
FROM tasks t
INNER JOIN categories c ON c.id = t.category_id
INNER JOIN statuses   s ON s.id = t.status_id
INNER JOIN task_tags tt ON tt.task_id = t.id
INNER JOIN tags      tg ON tg.id = tt.tag_id
WHERE tg.name = 'Deep Work'
  AND t.is_archived = 0
ORDER BY t.due_date ASC;

-- 5. Monthly productivity report (Tasks Created vs Completed per month)
SELECT
    m.month_key,
    COALESCE(created.cnt, 0)   AS tasks_created,
    COALESCE(completed.cnt, 0) AS tasks_completed
FROM (
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key FROM tasks
    UNION
    SELECT DATE_FORMAT(completed_at, '%Y-%m') AS month_key FROM tasks WHERE completed_at IS NOT NULL
) m
LEFT JOIN (
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key, COUNT(*) AS cnt
    FROM tasks
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
) created ON created.month_key = m.month_key
LEFT JOIN (
    SELECT DATE_FORMAT(completed_at, '%Y-%m') AS month_key, COUNT(*) AS cnt
    FROM tasks
    WHERE completed_at IS NOT NULL
    GROUP BY DATE_FORMAT(completed_at, '%Y-%m')
) completed ON completed.month_key = m.month_key
ORDER BY m.month_key ASC;
