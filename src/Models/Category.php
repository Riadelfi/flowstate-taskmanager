<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Category business entity (1:N with Task).
 */
class Category
{
    private int $id;
    private string $name;
    private string $color;
    private ?string $description;
    private ?string $createdAt;
    private int $taskCount;

    public function __construct(
        int $id,
        string $name,
        string $color = '#6366F1',
        ?string $description = null,
        ?string $createdAt = null,
        int $taskCount = 0
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->color = $color;
        $this->description = $description;
        $this->createdAt = $createdAt;
        $this->taskCount = $taskCount;
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            (int) ($row['id'] ?? 0),
            (string) ($row['name'] ?? ''),
            (string) ($row['color'] ?? '#6366F1'),
            isset($row['description']) ? (string) $row['description'] : null,
            isset($row['created_at']) ? (string) $row['created_at'] : null,
            (int) ($row['task_count'] ?? 0)
        );
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getTaskCount(): int
    {
        return $this->taskCount;
    }
}
