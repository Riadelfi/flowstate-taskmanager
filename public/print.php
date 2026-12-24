<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Core\Helpers;
use App\Core\Session;
use App\Repositories\TaskRepository;

$taskRepo = new TaskRepository();

$filters = $_GET !== [] ? $_GET : (is_array(Session::get('dashboard_filters')) ? Session::get('dashboard_filters') : []);
$tasks = $taskRepo->findFiltered($filters);
$summary = $taskRepo->getDashboardSummary();
$appName = (string) ($appConfig['app_name'] ?? 'FlowState TaskManager');
$appAuthor = (string) ($appConfig['app_author'] ?? 'Riad Rahimbayov');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Printable Task Summary &middot; <?= Helpers::e($appName) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background: #ffffff;
        }
        .print-shell {
            max-width: 1080px;
            margin: 1.5rem auto;
            padding: 0 1.25rem 2.5rem;
        }
        .print-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            padding: 0.9rem 1.1rem;
            background: var(--surface-muted);
            border: 1px solid var(--hairline);
            border-radius: var(--radius-md);
            margin-bottom: 1.5rem;
        }
        .print-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-bottom: 2px solid var(--ink);
            padding-bottom: 0.85rem;
            margin-bottom: 1.25rem;
            gap: 1rem;
        }
        .print-meta {
            text-align: right;
            font-size: 0.85rem;
            color: var(--ink-secondary);
        }
        .print-summary-strip {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.75rem;
            margin-bottom: 1.25rem;
        }
        .print-stat {
            border: 1px solid var(--hairline);
            border-radius: var(--radius-sm);
            padding: 0.7rem 0.85rem;
        }
        .print-stat small {
            display: block;
            text-transform: uppercase;
            font-size: 0.72rem;
            color: var(--ink-muted);
            font-weight: 700;
        }
        .print-stat strong {
            font-size: 1.25rem;
        }
        @media print {
            .print-shell {
                margin: 0;
                padding: 0;
                max-width: 100%;
            }
            .print-toolbar {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="print-shell">
        <div class="print-toolbar no-print">
            <a href="index.php" class="btn btn-secondary btn-sm">&larr; Back to Dashboard</a>
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Print / Save as PDF</button>
        </div>

        <header class="print-header">
            <div>
                <h1 class="page-title" style="margin-bottom: 0.15rem;"><?= Helpers::e($appName) ?> &mdash; Task Summary Report</h1>
                <p class="page-subtitle">Prepared for <?= Helpers::e($appAuthor) ?></p>
            </div>
            <div class="print-meta">
                <div>Generated: <strong><?= date('M j, Y · H:i') ?></strong></div>
                <div>Tasks Listed: <strong><?= count($tasks) ?></strong></div>
            </div>
        </header>

        <section class="print-summary-strip" aria-label="Overall KPIs">
            <div class="print-stat">
                <small>Active Tasks</small>
                <strong><?= (int) $summary['active_total'] ?></strong>
            </div>
            <div class="print-stat">
                <small>Completed</small>
                <strong><?= (int) $summary['completed_total'] ?></strong>
            </div>
            <div class="print-stat">
                <small>Overdue</small>
                <strong><?= (int) $summary['overdue_total'] ?></strong>
            </div>
            <div class="print-stat">
                <small>Completion Rate</small>
                <strong><?= number_format((float) $summary['completion_rate'], 1) ?>%</strong>
            </div>
        </section>

        <?php if ($tasks === []): ?>
            <p>No tasks match the selected filters.</p>
        <?php else: ?>
            <table class="task-table" style="border: 1px solid var(--hairline);">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title &amp; Tags</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Due Date</th>
                        <th>Progress</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tasks as $task): ?>
                        <tr>
                            <td>#<?= $task->getId() ?></td>
                            <td>
                                <strong><?= Helpers::e($task->getTitle()) ?></strong>
                                <?php if ($task->getDescription()): ?>
                                    <div style="font-size: 0.8rem; color: var(--ink-muted); margin-top: 2px;">
                                        <?= Helpers::e($task->getDescription()) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($task->getTags() !== []): ?>
                                    <div style="font-size: 0.75rem; color: var(--ink-secondary); margin-top: 3px;">
                                        Tags:
                                        <?= Helpers::e(implode(', ', array_map(static fn ($t): string => '#' . $t->getName(), $task->getTags()))) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?= Helpers::e($task->getCategory()?->getName()) ?></td>
                            <td><?= Helpers::e($task->getPriority()?->getName()) ?></td>
                            <td><?= Helpers::e($task->getStatus()?->getName()) ?></td>
                            <td><?= Helpers::e(Helpers::formatDate($task->getDueDate())) ?></td>
                            <td><?= $task->getCompletionPct() ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
