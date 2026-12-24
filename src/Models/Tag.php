<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Tag business entity (N:M with Task via task_tags).
 */
class Tag
{
    private int $id;
    private string $name;
    private string $color;
    private ?string $createdAt;
    private int $taskCount;

    public function __construct(
        int $id,
        string $name,
        string $color = '#0EA5E9',
        ?string $createdAt = null,
        int $taskCount = 0
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->color = $color;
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
            (string) ($row['color'] ?? '#0EA5E9'),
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

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getTaskCount(): int
    {
        return $this->taskCount;
    }
}
