<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Status business entity (1:N with Task).
 */
class Status
{
    private int $id;
    private string $name;
    private string $slug;
    private int $sortOrder;
    private string $color;

    public function __construct(
        int $id,
        string $name,
        string $slug,
        int $sortOrder = 1,
        string $color = '#64748B'
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->slug = $slug;
        $this->sortOrder = $sortOrder;
        $this->color = $color;
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            (int) ($row['id'] ?? 0),
            (string) ($row['name'] ?? ''),
            (string) ($row['slug'] ?? ''),
            (int) ($row['sort_order'] ?? 1),
            (string) ($row['color'] ?? '#64748B')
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

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function isCompleted(): bool
    {
        return $this->slug === 'completed';
    }
}
