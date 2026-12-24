<?php
declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * Central Task business entity with hydrated relational associations.
 */
class Task
{
    private int $id;
    private string $title;
    private ?string $description;
    private int $categoryId;
    private int $priorityId;
    private int $statusId;
    private ?string $dueDate;
    private int $completionPct;
    private bool $isArchived;
    private ?string $createdAt;
    private ?string $updatedAt;
    private ?string $completedAt;

    private ?Category $category = null;
    private ?Priority $priority = null;
    private ?Status $status = null;

    /** @var Tag[] */
    private array $tags = [];

    public function __construct(
        int $id,
        string $title,
        ?string $description,
        int $categoryId,
        int $priorityId,
        int $statusId,
        ?string $dueDate = null,
        int $completionPct = 0,
        bool $isArchived = false,
        ?string $createdAt = null,
        ?string $updatedAt = null,
        ?string $completedAt = null
    ) {
        $this->id = $id;
        $this->title = $title;
        $this->description = $description;
        $this->categoryId = $categoryId;
        $this->priorityId = $priorityId;
        $this->statusId = $statusId;
        $this->dueDate = $dueDate;
        $this->completionPct = max(0, min(100, $completionPct));
        $this->isArchived = $isArchived;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
        $this->completedAt = $completedAt;
    }

    /**
     * Hydrate a Task (and its joined Category, Priority, Status) from a SQL row.
     *
     * @param array<string, mixed> $row
     */
    public static function fromJoinedRow(array $row): self
    {
        $task = new self(
            (int) $row['id'],
            (string) $row['title'],
            isset($row['description']) ? (string) $row['description'] : null,
            (int) $row['category_id'],
            (int) $row['priority_id'],
            (int) $row['status_id'],
            !empty($row['due_date']) ? (string) $row['due_date'] : null,
            (int) ($row['completion_pct'] ?? 0),
            (bool) ($row['is_archived'] ?? false),
            isset($row['created_at']) ? (string) $row['created_at'] : null,
            isset($row['updated_at']) ? (string) $row['updated_at'] : null,
            isset($row['completed_at']) ? (string) $row['completed_at'] : null
        );

        if (isset($row['category_name'])) {
            $task->setCategory(new Category(
                (int) $row['category_id'],
                (string) $row['category_name'],
                (string) ($row['category_color'] ?? '#6366F1')
            ));
        }

        if (isset($row['priority_name'])) {
            $task->setPriority(new Priority(
                (int) $row['priority_id'],
                (string) $row['priority_name'],
                (int) ($row['priority_level'] ?? 1),
                (string) ($row['priority_color'] ?? '#64748B')
            ));
        }

        if (isset($row['status_name'])) {
            $task->setStatus(new Status(
                (int) $row['status_id'],
                (string) $row['status_name'],
                (string) ($row['status_slug'] ?? ''),
                (int) ($row['status_sort_order'] ?? 1),
                (string) ($row['status_color'] ?? '#64748B')
            ));
        }

        return $task;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getCategoryId(): int
    {
        return $this->categoryId;
    }

    public function getPriorityId(): int
    {
        return $this->priorityId;
    }

    public function getStatusId(): int
    {
        return $this->statusId;
    }

    public function getDueDate(): ?string
    {
        return $this->dueDate;
    }

    public function getCompletionPct(): int
    {
        return $this->completionPct;
    }

    public function isArchived(): bool
    {
        return $this->isArchived;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    public function getCompletedAt(): ?string
    {
        return $this->completedAt;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): void
    {
        $this->category = $category;
    }

    public function getPriority(): ?Priority
    {
        return $this->priority;
    }

    public function setPriority(?Priority $priority): void
    {
        $this->priority = $priority;
    }

    public function getStatus(): ?Status
    {
        return $this->status;
    }

    public function setStatus(?Status $status): void
    {
        $this->status = $status;
    }

    /**
     * @return Tag[]
     */
    public function getTags(): array
    {
        return $this->tags;
    }

    /**
     * @param Tag[] $tags
     */
    public function setTags(array $tags): void
    {
        $this->tags = $tags;
    }

    /**
     * @return int[]
     */
    public function getTagIds(): array
    {
        return array_map(static fn (Tag $t): int => $t->getId(), $this->tags);
    }

    public function isCompleted(): bool
    {
        return $this->status !== null && $this->status->isCompleted();
    }

    public function isOverdue(): bool
    {
        if ($this->isArchived || $this->isCompleted() || $this->dueDate === null) {
            return false;
        }

        $today = (new DateTimeImmutable('today'))->format('Y-m-d');
        return $this->dueDate < $today;
    }

    public function isDueSoon(int $days = 7): bool
    {
        if ($this->isArchived || $this->isCompleted() || $this->dueDate === null) {
            return false;
        }

        $today = new DateTimeImmutable('today');
        $limit = $today->modify("+{$days} days");

        return $this->dueDate >= $today->format('Y-m-d')
            && $this->dueDate <= $limit->format('Y-m-d');
    }
}
