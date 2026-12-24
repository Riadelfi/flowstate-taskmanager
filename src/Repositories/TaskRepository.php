<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Helpers;
use App\Models\Task;
use PDO;
use Throwable;

/**
 * Data access layer for Task CRUD, multi-table SQL filtering/sorting, inline status updates, and KPI counts.
 */
final class TaskRepository
{
    private PDO $pdo;
    private MetaRepository $metaRepo;

    public function __construct(?PDO $pdo = null, ?MetaRepository $metaRepo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
        $this->metaRepo = $metaRepo ?? new MetaRepository($this->pdo);
    }

    /**
     * Retrieve tasks using pure SQL JOINs, WHERE filters, and allow-listed ORDER BY clauses.
     *
     * @param array<string, mixed> $filters
     * @return Task[]
     */
    public function findFiltered(array $filters = []): array
    {
        $sql = 'SELECT
                    t.id, t.title, t.description, t.category_id, t.priority_id, t.status_id,
                    t.due_date, t.completion_pct, t.is_archived,
                    t.created_at, t.updated_at, t.completed_at,
                    c.name AS category_name, c.color AS category_color,
                    p.name AS priority_name, p.level AS priority_level, p.color AS priority_color,
                    s.name AS status_name, s.slug AS status_slug, s.sort_order AS status_sort_order, s.color AS status_color
                FROM tasks t
                INNER JOIN categories c ON c.id = t.category_id
                INNER JOIN priorities p ON p.id = t.priority_id
                INNER JOIN statuses   s ON s.id = t.status_id';

        $where = [];
        $params = [];

        $archivedMode = (string) ($filters['archived'] ?? 'active');
        if ($archivedMode === 'active') {
            $where[] = 't.is_archived = 0';
        } elseif ($archivedMode === 'archived') {
            $where[] = 't.is_archived = 1';
        }

        if (!empty($filters['search']) && is_string($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $where[] = '(t.title LIKE :search_title OR COALESCE(t.description, \'\') LIKE :search_desc)';
            $params[':search_title'] = $term;
            $params[':search_desc'] = $term;
        }

        if ((int) ($filters['category_id'] ?? 0) > 0) {
            $where[] = 't.category_id = :category_id';
            $params[':category_id'] = (int) $filters['category_id'];
        }

        if ((int) ($filters['priority_id'] ?? 0) > 0) {
            $where[] = 't.priority_id = :priority_id';
            $params[':priority_id'] = (int) $filters['priority_id'];
        }

        if ((int) ($filters['status_id'] ?? 0) > 0) {
            $where[] = 't.status_id = :status_id';
            $params[':status_id'] = (int) $filters['status_id'];
        }

        if ((int) ($filters['tag_id'] ?? 0) > 0) {
            $where[] = 'EXISTS (SELECT 1 FROM task_tags tt WHERE tt.task_id = t.id AND tt.tag_id = :tag_id)';
            $params[':tag_id'] = (int) $filters['tag_id'];
        }

        if (!empty($filters['due_from']) && Helpers::isValidDate((string) $filters['due_from'])) {
            $where[] = 't.due_date >= :due_from';
            $params[':due_from'] = (string) $filters['due_from'];
        }

        if (!empty($filters['due_to']) && Helpers::isValidDate((string) $filters['due_to'])) {
            $where[] = 't.due_date <= :due_to';
            $params[':due_to'] = (string) $filters['due_to'];
        }

        if (!empty($filters['quick'])) {
            if ($filters['quick'] === 'overdue') {
                $where[] = "s.slug <> 'completed' AND t.due_date IS NOT NULL AND t.due_date < CURDATE()";
            } elseif ($filters['quick'] === 'upcoming') {
                $where[] = "s.slug <> 'completed' AND t.due_date IS NOT NULL AND t.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
            }
        }

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $dir = strtoupper((string) ($filters['dir'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $sort = (string) ($filters['sort'] ?? 'due_date');

        $orderClause = match ($sort) {
            'priority' => "p.level {$dir}, (t.due_date IS NULL) ASC, t.due_date ASC",
            'status' => "s.sort_order {$dir}, p.level DESC, t.id DESC",
            'title' => "t.title {$dir}, t.id DESC",
            'completion' => "t.completion_pct {$dir}, p.level DESC",
            'created_at' => "t.created_at {$dir}, t.id {$dir}",
            default => "(t.due_date IS NULL) ASC, t.due_date {$dir}, p.level DESC, t.id DESC",
        };

        $sql .= ' ORDER BY ' . $orderClause;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        if ($rows === []) {
            return [];
        }

        $tasks = array_map(static fn (array $r): Task => Task::fromJoinedRow($r), $rows);
        $taskIds = array_map(static fn (Task $t): int => $t->getId(), $tasks);
        $tagsByTask = $this->metaRepo->getTagsForTaskIds($taskIds);

        foreach ($tasks as $task) {
            $task->setTags($tagsByTask[$task->getId()] ?? []);
        }

        return $tasks;
    }

    public function findById(int $id): ?Task
    {
        $sql = 'SELECT
                    t.id, t.title, t.description, t.category_id, t.priority_id, t.status_id,
                    t.due_date, t.completion_pct, t.is_archived,
                    t.created_at, t.updated_at, t.completed_at,
                    c.name AS category_name, c.color AS category_color,
                    p.name AS priority_name, p.level AS priority_level, p.color AS priority_color,
                    s.name AS status_name, s.slug AS status_slug, s.sort_order AS status_sort_order, s.color AS status_color
                FROM tasks t
                INNER JOIN categories c ON c.id = t.category_id
                INNER JOIN priorities p ON p.id = t.priority_id
                INNER JOIN statuses   s ON s.id = t.status_id
                WHERE t.id = :id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $task = Task::fromJoinedRow($row);
        $tagsMap = $this->metaRepo->getTagsForTaskIds([$task->getId()]);
        $task->setTags($tagsMap[$task->getId()] ?? []);

        return $task;
    }

    /**
     * Create a new task and its many-to-many tag associations inside a transaction.
     *
     * @param array<string, mixed> $data
     * @param int[] $tagIds
     */
    public function create(array $data, array $tagIds = []): int
    {
        $status = $this->metaRepo->getStatusById((int) $data['status_id']);
        $isCompleted = $status !== null && $status->isCompleted();

        $completionPct = $isCompleted ? 100 : max(0, min(100, (int) ($data['completion_pct'] ?? 0)));
        if (!$isCompleted && $completionPct === 100) {
            $completionPct = 95;
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO tasks
                    (title, description, category_id, priority_id, status_id, due_date, completion_pct, is_archived, completed_at)
                 VALUES
                    (:title, :description, :category_id, :priority_id, :status_id, :due_date, :completion_pct, :is_archived, :completed_at)'
            );

            $stmt->execute([
                ':title' => (string) $data['title'],
                ':description' => ($data['description'] ?? '') !== '' ? (string) $data['description'] : null,
                ':category_id' => (int) $data['category_id'],
                ':priority_id' => (int) $data['priority_id'],
                ':status_id' => (int) $data['status_id'],
                ':due_date' => !empty($data['due_date']) ? (string) $data['due_date'] : null,
                ':completion_pct' => $completionPct,
                ':is_archived' => !empty($data['is_archived']) ? 1 : 0,
                ':completed_at' => $isCompleted ? date('Y-m-d H:i:s') : null,
            ]);

            $taskId = (int) $this->pdo->lastInsertId();
            $this->syncTaskTags($taskId, $tagIds);

            $this->pdo->commit();
            return $taskId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Update an existing task and synchronize its tags transactionally.
     *
     * @param array<string, mixed> $data
     * @param int[] $tagIds
     */
    public function update(int $id, array $data, array $tagIds = []): bool
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            return false;
        }

        $status = $this->metaRepo->getStatusById((int) $data['status_id']);
        $isCompleted = $status !== null && $status->isCompleted();

        $completionPct = $isCompleted ? 100 : max(0, min(100, (int) ($data['completion_pct'] ?? 0)));
        if (!$isCompleted && $completionPct === 100) {
            $completionPct = 95;
        }

        $completedAt = $existing->getCompletedAt();
        if ($isCompleted && $completedAt === null) {
            $completedAt = date('Y-m-d H:i:s');
        } elseif (!$isCompleted) {
            $completedAt = null;
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE tasks
                 SET title = :title,
                     description = :description,
                     category_id = :category_id,
                     priority_id = :priority_id,
                     status_id = :status_id,
                     due_date = :due_date,
                     completion_pct = :completion_pct,
                     is_archived = :is_archived,
                     completed_at = :completed_at
                 WHERE id = :id'
            );

            $stmt->execute([
                ':id' => $id,
                ':title' => (string) $data['title'],
                ':description' => ($data['description'] ?? '') !== '' ? (string) $data['description'] : null,
                ':category_id' => (int) $data['category_id'],
                ':priority_id' => (int) $data['priority_id'],
                ':status_id' => (int) $data['status_id'],
                ':due_date' => !empty($data['due_date']) ? (string) $data['due_date'] : null,
                ':completion_pct' => $completionPct,
                ':is_archived' => !empty($data['is_archived']) ? 1 : 0,
                ':completed_at' => $completedAt,
            ]);

            $this->syncTaskTags($id, $tagIds);

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Update a task's status directly from the summary dashboard with consistent business rules.
     */
    public function updateStatus(int $taskId, int $statusId): bool
    {
        $existing = $this->findById($taskId);
        $newStatus = $this->metaRepo->getStatusById($statusId);

        if ($existing === null || $newStatus === null) {
            return false;
        }

        $pct = $existing->getCompletionPct();
        $completedAt = $existing->getCompletedAt();

        if ($newStatus->isCompleted()) {
            $pct = 100;
            $completedAt = $completedAt ?? date('Y-m-d H:i:s');
        } elseif ($newStatus->getSlug() === 'in_progress') {
            $completedAt = null;
            if ($pct === 0 || $pct === 100) {
                $pct = 50;
            }
        } else {
            $completedAt = null;
            if ($pct === 100) {
                $pct = 0;
            }
        }

        $stmt = $this->pdo->prepare(
            'UPDATE tasks
             SET status_id = :status_id,
                 completion_pct = :completion_pct,
                 completed_at = :completed_at
             WHERE id = :id'
        );

        return $stmt->execute([
            ':id' => $taskId,
            ':status_id' => $statusId,
            ':completion_pct' => $pct,
            ':completed_at' => $completedAt,
        ]);
    }

    public function setArchived(int $taskId, bool $archived): bool
    {
        $stmt = $this->pdo->prepare('UPDATE tasks SET is_archived = :archived WHERE id = :id');
        $stmt->execute([
            ':id' => $taskId,
            ':archived' => $archived ? 1 : 0,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $taskId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM tasks WHERE id = :id');
        $stmt->execute([':id' => $taskId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Compute SQL-backed KPI counts and status breakdown for the dashboard header.
     *
     * @return array<string, mixed>
     */
    public function getDashboardSummary(): array
    {
        $statusSql = 'SELECT s.id, s.name, s.slug, s.color, COUNT(t.id) AS task_count
                      FROM statuses s
                      LEFT JOIN tasks t ON t.status_id = s.id AND t.is_archived = 0
                      GROUP BY s.id, s.name, s.slug, s.color, s.sort_order
                      ORDER BY s.sort_order ASC';
        $statusCounts = $this->pdo->query($statusSql)->fetchAll();

        $kpiSql = "SELECT
                       SUM(CASE WHEN t.is_archived = 0 THEN 1 ELSE 0 END) AS active_total,
                       SUM(CASE WHEN t.is_archived = 1 THEN 1 ELSE 0 END) AS archived_total,
                       SUM(CASE WHEN t.is_archived = 0 AND s.slug = 'completed' THEN 1 ELSE 0 END) AS completed_total,
                       SUM(CASE WHEN t.is_archived = 0 AND s.slug <> 'completed' AND t.due_date IS NOT NULL AND t.due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue_total,
                       SUM(CASE WHEN t.is_archived = 0 AND s.slug <> 'completed' AND t.due_date IS NOT NULL AND t.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS upcoming_total,
                       ROUND(COALESCE(AVG(CASE WHEN t.is_archived = 0 THEN t.completion_pct END), 0), 1) AS avg_completion_pct
                   FROM tasks t
                   INNER JOIN statuses s ON s.id = t.status_id";
        $kpi = $this->pdo->query($kpiSql)->fetch() ?: [];

        $activeTotal = (int) ($kpi['active_total'] ?? 0);
        $completedTotal = (int) ($kpi['completed_total'] ?? 0);
        $completionRate = $activeTotal > 0 ? round(($completedTotal / $activeTotal) * 100, 1) : 0.0;

        return [
            'active_total' => $activeTotal,
            'archived_total' => (int) ($kpi['archived_total'] ?? 0),
            'completed_total' => $completedTotal,
            'overdue_total' => (int) ($kpi['overdue_total'] ?? 0),
            'upcoming_total' => (int) ($kpi['upcoming_total'] ?? 0),
            'avg_completion_pct' => (float) ($kpi['avg_completion_pct'] ?? 0),
            'completion_rate' => $completionRate,
            'status_counts' => $statusCounts,
        ];
    }

    /**
     * Fetch active overdue tasks ordered by most overdue first (for the dashboard alert widget).
     *
     * @return Task[]
     */
    public function getOverdueTasks(int $limit = 6): array
    {
        $sql = "SELECT
                    t.id, t.title, t.description, t.category_id, t.priority_id, t.status_id,
                    t.due_date, t.completion_pct, t.is_archived,
                    t.created_at, t.updated_at, t.completed_at,
                    c.name AS category_name, c.color AS category_color,
                    p.name AS priority_name, p.level AS priority_level, p.color AS priority_color,
                    s.name AS status_name, s.slug AS status_slug, s.sort_order AS status_sort_order, s.color AS status_color
                FROM tasks t
                INNER JOIN categories c ON c.id = t.category_id
                INNER JOIN priorities p ON p.id = t.priority_id
                INNER JOIN statuses   s ON s.id = t.status_id
                WHERE t.is_archived = 0
                  AND s.slug <> 'completed'
                  AND t.due_date IS NOT NULL
                  AND t.due_date < CURDATE()
                ORDER BY t.due_date ASC, p.level DESC
                LIMIT :limit_rows";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit_rows', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static fn (array $r): Task => Task::fromJoinedRow($r), $stmt->fetchAll());
    }

    /**
     * Fetch active tasks due today or within the next N days (for the dashboard alert widget).
     *
     * @return Task[]
     */
    public function getUpcomingTasks(int $days = 7, int $limit = 6): array
    {
        $safeDays = max(1, min(365, $days));
        $sql = "SELECT
                    t.id, t.title, t.description, t.category_id, t.priority_id, t.status_id,
                    t.due_date, t.completion_pct, t.is_archived,
                    t.created_at, t.updated_at, t.completed_at,
                    c.name AS category_name, c.color AS category_color,
                    p.name AS priority_name, p.level AS priority_level, p.color AS priority_color,
                    s.name AS status_name, s.slug AS status_slug, s.sort_order AS status_sort_order, s.color AS status_color
                FROM tasks t
                INNER JOIN categories c ON c.id = t.category_id
                INNER JOIN priorities p ON p.id = t.priority_id
                INNER JOIN statuses   s ON s.id = t.status_id
                WHERE t.is_archived = 0
                  AND s.slug <> 'completed'
                  AND t.due_date IS NOT NULL
                  AND t.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL {$safeDays} DAY)
                ORDER BY t.due_date ASC, p.level DESC
                LIMIT :limit_rows";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit_rows', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static fn (array $r): Task => Task::fromJoinedRow($r), $stmt->fetchAll());
    }

    /**
     * @param int[] $tagIds
     */
    private function syncTaskTags(int $taskId, array $tagIds): void
    {
        $del = $this->pdo->prepare('DELETE FROM task_tags WHERE task_id = :task_id');
        $del->execute([':task_id' => $taskId]);

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $tagIds), static fn (int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            return;
        }

        // Verify valid tag IDs against the database before inserting
        $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
        $validStmt = $this->pdo->prepare("SELECT id FROM tags WHERE id IN ({$placeholders})");
        $validStmt->execute($cleanIds);
        $validIds = $validStmt->fetchAll(PDO::FETCH_COLUMN);

        $ins = $this->pdo->prepare('INSERT INTO task_tags (task_id, tag_id) VALUES (:task_id, :tag_id)');
        foreach ($validIds as $tagId) {
            $ins->execute([
                ':task_id' => $taskId,
                ':tag_id' => (int) $tagId,
            ]);
        }
    }
}
