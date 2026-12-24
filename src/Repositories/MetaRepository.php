<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Category;
use App\Models\Priority;
use App\Models\Status;
use App\Models\Tag;
use PDO;

/**
 * Data access layer for lookup/metadata tables: categories, priorities, statuses, and tags.
 */
final class MetaRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * @return Category[]
     */
    public function getAllCategories(bool $withTaskCounts = false): array
    {
        if ($withTaskCounts) {
            $sql = 'SELECT c.id, c.name, c.color, c.description, c.created_at, COUNT(t.id) AS task_count
                    FROM categories c
                    LEFT JOIN tasks t ON t.category_id = c.id
                    GROUP BY c.id, c.name, c.color, c.description, c.created_at
                    ORDER BY c.name ASC';
        } else {
            $sql = 'SELECT id, name, color, description, created_at FROM categories ORDER BY name ASC';
        }

        $rows = $this->pdo->query($sql)->fetchAll();
        return array_map(static fn (array $r): Category => Category::fromArray($r), $rows);
    }

    public function getCategoryById(int $id): ?Category
    {
        $stmt = $this->pdo->prepare('SELECT id, name, color, description, created_at FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? Category::fromArray($row) : null;
    }

    public function categoryNameExists(string $name, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->pdo->prepare('SELECT 1 FROM categories WHERE LOWER(name) = LOWER(:name) AND id <> :id LIMIT 1');
            $stmt->execute([':name' => $name, ':id' => $excludeId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT 1 FROM categories WHERE LOWER(name) = LOWER(:name) LIMIT 1');
            $stmt->execute([':name' => $name]);
        }

        return (bool) $stmt->fetchColumn();
    }

    public function createCategory(string $name, string $color, ?string $description): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO categories (name, color, description) VALUES (:name, :color, :description)'
        );
        $stmt->execute([
            ':name' => $name,
            ':color' => $color,
            ':description' => $description !== '' ? $description : null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateCategory(int $id, string $name, string $color, ?string $description): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE categories SET name = :name, color = :color, description = :description WHERE id = :id'
        );

        return $stmt->execute([
            ':id' => $id,
            ':name' => $name,
            ':color' => $color,
            ':description' => $description !== '' ? $description : null,
        ]);
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function deleteCategory(int $id): array
    {
        $check = $this->pdo->prepare('SELECT COUNT(*) FROM tasks WHERE category_id = :id');
        $check->execute([':id' => $id]);
        $usedBy = (int) $check->fetchColumn();

        if ($usedBy > 0) {
            return [
                'ok' => false,
                'message' => "Cannot delete this category because {$usedBy} task(s) still belong to it. Reassign those tasks first.",
            ];
        }

        $stmt = $this->pdo->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return [
            'ok' => $stmt->rowCount() > 0,
            'message' => $stmt->rowCount() > 0 ? 'Category deleted.' : 'Category not found.',
        ];
    }

    /**
     * @return Priority[]
     */
    public function getAllPriorities(): array
    {
        $rows = $this->pdo->query('SELECT id, name, level, color FROM priorities ORDER BY level ASC')->fetchAll();
        return array_map(static fn (array $r): Priority => Priority::fromArray($r), $rows);
    }

    public function getPriorityById(int $id): ?Priority
    {
        $stmt = $this->pdo->prepare('SELECT id, name, level, color FROM priorities WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? Priority::fromArray($row) : null;
    }

    /**
     * @return Status[]
     */
    public function getAllStatuses(): array
    {
        $rows = $this->pdo->query('SELECT id, name, slug, sort_order, color FROM statuses ORDER BY sort_order ASC')->fetchAll();
        return array_map(static fn (array $r): Status => Status::fromArray($r), $rows);
    }

    public function getStatusById(int $id): ?Status
    {
        $stmt = $this->pdo->prepare('SELECT id, name, slug, sort_order, color FROM statuses WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? Status::fromArray($row) : null;
    }

    /**
     * @return Tag[]
     */
    public function getAllTags(bool $withTaskCounts = false): array
    {
        if ($withTaskCounts) {
            $sql = 'SELECT tg.id, tg.name, tg.color, tg.created_at, COUNT(tt.task_id) AS task_count
                    FROM tags tg
                    LEFT JOIN task_tags tt ON tt.tag_id = tg.id
                    GROUP BY tg.id, tg.name, tg.color, tg.created_at
                    ORDER BY tg.name ASC';
        } else {
            $sql = 'SELECT id, name, color, created_at FROM tags ORDER BY name ASC';
        }

        $rows = $this->pdo->query($sql)->fetchAll();
        return array_map(static fn (array $r): Tag => Tag::fromArray($r), $rows);
    }

    public function getTagById(int $id): ?Tag
    {
        $stmt = $this->pdo->prepare('SELECT id, name, color, created_at FROM tags WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? Tag::fromArray($row) : null;
    }

    public function tagNameExists(string $name, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->pdo->prepare('SELECT 1 FROM tags WHERE LOWER(name) = LOWER(:name) AND id <> :id LIMIT 1');
            $stmt->execute([':name' => $name, ':id' => $excludeId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT 1 FROM tags WHERE LOWER(name) = LOWER(:name) LIMIT 1');
            $stmt->execute([':name' => $name]);
        }

        return (bool) $stmt->fetchColumn();
    }

    public function createTag(string $name, string $color): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO tags (name, color) VALUES (:name, :color)');
        $stmt->execute([':name' => $name, ':color' => $color]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateTag(int $id, string $name, string $color): bool
    {
        $stmt = $this->pdo->prepare('UPDATE tags SET name = :name, color = :color WHERE id = :id');
        return $stmt->execute([':id' => $id, ':name' => $name, ':color' => $color]);
    }

    public function deleteTag(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM tags WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Bulk-fetch tags for multiple task IDs in a single query to avoid N+1 queries.
     *
     * @param int[] $taskIds
     * @return array<int, Tag[]>
     */
    public function getTagsForTaskIds(array $taskIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $taskIds), static fn (int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
        $sql = "SELECT tt.task_id, tg.id, tg.name, tg.color, tg.created_at
                FROM task_tags tt
                INNER JOIN tags tg ON tg.id = tt.tag_id
                WHERE tt.task_id IN ({$placeholders})
                ORDER BY tg.name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($cleanIds);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $taskId = (int) $row['task_id'];
            $map[$taskId][] = Tag::fromArray($row);
        }

        return $map;
    }
}
