<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Priority business entity (1:N with Task).
 */
class Priority
{
    private int $id;
    private string $name;
    private int $level;
    private string $color;

    public function __construct(int $id, string $name, int $level, string $color = '#64748B')
    {
        $this->id = $id;
        $this->name = $name;
        $this->level = $level;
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
            (int) ($row['level'] ?? 1),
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

    public function getLevel(): int
    {
        return $this->level;
    }

    public function getColor(): string
    {
        return $this->color;
    }
}
