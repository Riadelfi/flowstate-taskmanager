<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Helpers;
use PDO;

/**
 * Pure SQL aggregation queries feeding the Analytics & Chart.js dashboard.
 */
final class StatsRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Build a shared WHERE clause and bound parameter map for analytics filters.
     *
     * @param array<string, mixed> $filters
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilterSql(array $filters, string $alias = 't'): array
    {
        $where = [];
        $params = [];

        if (empty($filters['include_archived'])) {
            $where[] = "{$alias}.is_archived = 0";
        }

        if ((int) ($filters['category_id'] ?? 0) > 0) {
            $where[] = "{$alias}.category_id = :category_id";
            $params[':category_id'] = (int) $filters['category_id'];
        }

        if ((int) ($filters['priority_id'] ?? 0) > 0) {
            $where[] = "{$alias}.priority_id = :priority_id";
            $params[':priority_id'] = (int) $filters['priority_id'];
        }

        if ((int) ($filters['status_id'] ?? 0) > 0) {
            $where[] = "{$alias}.status_id = :status_id";
            $params[':status_id'] = (int) $filters['status_id'];
        }

        if ((int) ($filters['tag_id'] ?? 0) > 0) {
            $where[] = "EXISTS (SELECT 1 FROM task_tags tt_filter WHERE tt_filter.task_id = {$alias}.id AND tt_filter.tag_id = :filter_tag_id)";
            $params[':filter_tag_id'] = (int) $filters['tag_id'];
        }

        $dateColumn = ($filters['date_field'] ?? 'created_at') === 'due_date'
            ? "{$alias}.due_date"
            : "DATE({$alias}.created_at)";

        if (!empty($filters['date_from']) && Helpers::isValidDate((string) $filters['date_from'])) {
            $where[] = "{$dateColumn} >= :date_from";
            $params[':date_from'] = (string) $filters['date_from'];
        }

        if (!empty($filters['date_to']) && Helpers::isValidDate((string) $filters['date_to'])) {
            $where[] = "{$dateColumn} <= :date_to";
            $params[':date_to'] = (string) $filters['date_to'];
        }

        $whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';
        return [$whereSql, $params];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getOverviewKpis(array $filters = []): array
    {
        [$whereSql, $params] = $this->buildFilterSql($filters);

        $sql = "SELECT
                    COUNT(t.id) AS total_tasks,
                    SUM(CASE WHEN s.slug = 'completed' THEN 1 ELSE 0 END) AS completed_tasks,
                    SUM(CASE WHEN s.slug = 'in_progress' THEN 1 ELSE 0 END) AS in_progress_tasks,
                    SUM(CASE WHEN s.slug = 'pending' THEN 1 ELSE 0 END) AS pending_tasks,
                    SUM(CASE WHEN s.slug <> 'completed' AND t.due_date IS NOT NULL AND t.due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue_tasks,
                    SUM(CASE WHEN s.slug = 'completed' AND t.due_date IS NOT NULL AND t.completed_at IS NOT NULL AND DATE(t.completed_at) <= t.due_date THEN 1 ELSE 0 END) AS on_time_completed,
                    SUM(CASE WHEN s.slug = 'completed' AND t.due_date IS NOT NULL THEN 1 ELSE 0 END) AS completed_with_due,
                    SUM(CASE WHEN t.completed_at IS NOT NULL AND DATE_FORMAT(t.completed_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m') THEN 1 ELSE 0 END) AS completed_this_month,
                    ROUND(COALESCE(AVG(t.completion_pct), 0), 1) AS avg_completion_pct
                FROM tasks t
                INNER JOIN statuses s ON s.id = t.status_id
                {$whereSql}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];

        $total = (int) ($row['total_tasks'] ?? 0);
        $completed = (int) ($row['completed_tasks'] ?? 0);
        $completedWithDue = (int) ($row['completed_with_due'] ?? 0);
        $onTime = (int) ($row['on_time_completed'] ?? 0);

        return [
            'total_tasks' => $total,
            'completed_tasks' => $completed,
            'in_progress_tasks' => (int) ($row['in_progress_tasks'] ?? 0),
            'pending_tasks' => (int) ($row['pending_tasks'] ?? 0),
            'overdue_tasks' => (int) ($row['overdue_tasks'] ?? 0),
            'completed_this_month' => (int) ($row['completed_this_month'] ?? 0),
            'avg_completion_pct' => (float) ($row['avg_completion_pct'] ?? 0),
            'completion_rate' => $total > 0 ? round(($completed / $total) * 100, 1) : 0.0,
            'on_time_rate' => $completedWithDue > 0 ? round(($onTime / $completedWithDue) * 100, 1) : null,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getByStatus(array $filters = []): array
    {
        [$whereSql, $params] = $this->buildFilterSql($filters);

        $sql = "SELECT s.name AS label, s.color, COUNT(t.id) AS total
                FROM tasks t
                INNER JOIN statuses s ON s.id = t.status_id
                {$whereSql}
                GROUP BY s.id, s.name, s.color, s.sort_order
                ORDER BY s.sort_order ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getByPriority(array $filters = []): array
    {
        [$whereSql, $params] = $this->buildFilterSql($filters);

        $sql = "SELECT p.name AS label, p.color, COUNT(t.id) AS total
                FROM tasks t
                INNER JOIN priorities p ON p.id = t.priority_id
                {$whereSql}
                GROUP BY p.id, p.name, p.color, p.level
                ORDER BY p.level ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getByCategory(array $filters = []): array
    {
        [$whereSql, $params] = $this->buildFilterSql($filters);

        $sql = "SELECT
                    c.name AS label,
                    c.color,
                    COUNT(t.id) AS total,
                    SUM(CASE WHEN s.slug = 'completed' THEN 1 ELSE 0 END) AS completed_total,
                    ROUND(COALESCE(AVG(t.completion_pct), 0), 1) AS avg_pct
                FROM tasks t
                INNER JOIN categories c ON c.id = t.category_id
                INNER JOIN statuses   s ON s.id = t.status_id
                {$whereSql}
                GROUP BY c.id, c.name, c.color
                ORDER BY total DESC, c.name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getCompletionBuckets(array $filters = []): array
    {
        [$whereSql, $params] = $this->buildFilterSql($filters);

        $sql = "SELECT
                    CASE
                        WHEN t.completion_pct = 0 THEN '0% (Not Started)'
                        WHEN t.completion_pct < 50 THEN '1%–49% (Early)'
                        WHEN t.completion_pct < 100 THEN '50%–99% (Almost Done)'
                        ELSE '100% (Completed)'
                    END AS bucket_label,
                    CASE
                        WHEN t.completion_pct = 0 THEN 1
                        WHEN t.completion_pct < 50 THEN 2
                        WHEN t.completion_pct < 100 THEN 3
                        ELSE 4
                    END AS bucket_order,
                    COUNT(t.id) AS total
                FROM tasks t
                {$whereSql}
                GROUP BY bucket_label, bucket_order
                ORDER BY bucket_order ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $palette = [
            1 => '#94A3B8',
            2 => '#F59E0B',
            3 => '#3B82F6',
            4 => '#10B981',
        ];

        $result = [];
        foreach ($rows as $row) {
            $order = (int) $row['bucket_order'];
            $result[] = [
                'label' => (string) $row['bucket_label'],
                'total' => (int) $row['total'],
                'color' => $palette[$order] ?? '#6366F1',
            ];
        }

        return $result;
    }

    /**
     * Monthly productivity report: compares tasks created vs tasks completed per YYYY-MM bucket.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array{month: string, created: int, completed: int}>
     */
    public function getMonthlyProductivity(array $filters = []): array
    {
        [$whereSql, $params] = $this->buildFilterSql($filters);

        $createdSql = "SELECT DATE_FORMAT(t.created_at, '%Y-%m') AS month_key, COUNT(t.id) AS total
                       FROM tasks t
                       {$whereSql}
                       GROUP BY month_key
                       ORDER BY month_key ASC";
        $stmt1 = $this->pdo->prepare($createdSql);
        $stmt1->execute($params);

        $createdMap = [];
        foreach ($stmt1->fetchAll() as $row) {
            $createdMap[(string) $row['month_key']] = (int) $row['total'];
        }

        $completedWhere = $whereSql === ''
            ? 'WHERE t.completed_at IS NOT NULL'
            : ($whereSql . ' AND t.completed_at IS NOT NULL');

        $completedSql = "SELECT DATE_FORMAT(t.completed_at, '%Y-%m') AS month_key, COUNT(t.id) AS total
                         FROM tasks t
                         {$completedWhere}
                         GROUP BY month_key
                         ORDER BY month_key ASC";
        $stmt2 = $this->pdo->prepare($completedSql);
        $stmt2->execute($params);

        $completedMap = [];
        foreach ($stmt2->fetchAll() as $row) {
            $completedMap[(string) $row['month_key']] = (int) $row['total'];
        }

        $months = array_unique(array_merge(array_keys($createdMap), array_keys($completedMap)));
        sort($months);

        $series = [];
        foreach ($months as $month) {
            $series[] = [
                'month' => $month,
                'created' => $createdMap[$month] ?? 0,
                'completed' => $completedMap[$month] ?? 0,
            ];
        }

        return $series;
    }

    /**
     * Tag usage distribution across the many-to-many `task_tags` junction table.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getTagBreakdown(array $filters = []): array
    {
        [$whereSql, $params] = $this->buildFilterSql($filters);

        $sql = "SELECT tg.name AS label, tg.color, COUNT(DISTINCT t.id) AS total
                FROM tasks t
                INNER JOIN task_tags tt ON tt.task_id = t.id
                INNER JOIN tags      tg ON tg.id = tt.tag_id
                {$whereSql}
                GROUP BY tg.id, tg.name, tg.color
                ORDER BY total DESC, tg.name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
