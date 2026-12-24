<?php
declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;

/**
 * Shared escaping (XSS), date formatting, validation, and URL utilities.
 */
final class Helpers
{
    /**
     * Escape untrusted text before rendering into HTML to prevent XSS.
     */
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function isValidDate(?string $date): bool
    {
        if ($date === null || $date === '') {
            return false;
        }

        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }

    public static function isValidHexColor(string $color): bool
    {
        return preg_match('/^#[0-9A-Fa-f]{6}$/', $color) === 1;
    }

    public static function formatDate(?string $date, string $format = 'M j, Y'): string
    {
        if (!self::isValidDate($date)) {
            return 'No due date';
        }

        $dt = DateTimeImmutable::createFromFormat('Y-m-d', (string) $date);
        return $dt ? $dt->format($format) : 'No due date';
    }

    public static function formatDateTime(?string $dateTime, string $format = 'M j, Y · H:i'): string
    {
        if ($dateTime === null || $dateTime === '') {
            return '—';
        }

        try {
            return (new DateTimeImmutable($dateTime))->format($format);
        } catch (\Throwable) {
            return self::e($dateTime);
        }
    }

    /**
     * Compute human-friendly due date badge metadata.
     *
     * @return array{state: string, label: string}
     */
    public static function dueBadgeInfo(?string $dueDate, string $statusSlug): array
    {
        if (!self::isValidDate($dueDate)) {
            return ['state' => 'none', 'label' => 'No deadline'];
        }

        if ($statusSlug === 'completed') {
            return ['state' => 'done', 'label' => self::formatDate($dueDate)];
        }

        $today = new DateTimeImmutable('today');
        $due = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $dueDate);
        if (!$due) {
            return ['state' => 'none', 'label' => 'No deadline'];
        }

        $diffDays = (int) $today->diff($due)->format('%r%a');

        if ($diffDays < 0) {
            $days = abs($diffDays);
            return [
                'state' => 'overdue',
                'label' => $days === 1 ? '1 day overdue' : "{$days} days overdue",
            ];
        }

        if ($diffDays === 0) {
            return ['state' => 'today', 'label' => 'Due today'];
        }

        if ($diffDays <= 7) {
            return [
                'state' => 'soon',
                'label' => $diffDays === 1 ? 'Due tomorrow' : "In {$diffDays} days",
            ];
        }

        return ['state' => 'upcoming', 'label' => self::formatDate($dueDate)];
    }

    /**
     * Build a query string omitting empty parameters.
     *
     * @param array<string, mixed> $params
     */
    public static function buildQueryString(array $params): string
    {
        $filtered = array_filter(
            $params,
            static fn (mixed $v): bool => $v !== null && $v !== '' && $v !== []
        );

        return http_build_query($filtered);
    }

    public static function redirect(string $location): never
    {
        header('Location: ' . $location, true, 303);
        exit;
    }
}
