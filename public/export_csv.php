<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Core\Session;
use App\Repositories\TaskRepository;

$taskRepo = new TaskRepository();

// Use explicit query filters if supplied, otherwise reuse active session filters
$filters = $_GET !== [] ? $_GET : (is_array(Session::get('dashboard_filters')) ? Session::get('dashboard_filters') : []);
$tasks = $taskRepo->findFiltered($filters);

$filename = 'flowstate-export-' . date('Y-m-d_His') . '.csv';
Session::logActivity('Export', 'Downloaded CSV (' . count($tasks) . ' tasks)');

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'wb');
if ($out === false) {
    exit;
}

// UTF-8 BOM for seamless Excel compatibility
fwrite($out, "\xEF\xBB\xBF");

// Guard against CSV formula injection in spreadsheet software
$safeCsv = static function (?string $value): string {
    $v = (string) ($value ?? '');
    if ($v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $v;
    }
    return $v;
};

fputcsv($out, [
    'ID',
    'Title',
    'Description',
    'Category',
    'Priority',
    'Status',
    'Tags',
    'Due Date',
    'Completion (%)',
    'Archived',
    'Created At',
    'Updated At',
    'Completed At',
], ',', '"', '');

foreach ($tasks as $task) {
    $tagNames = array_map(static fn ($tg): string => $tg->getName(), $task->getTags());

    fputcsv($out, [
        $task->getId(),
        $safeCsv($task->getTitle()),
        $safeCsv($task->getDescription()),
        $safeCsv($task->getCategory()?->getName()),
        $safeCsv($task->getPriority()?->getName()),
        $safeCsv($task->getStatus()?->getName()),
        $safeCsv(implode(', ', $tagNames)),
        $task->getDueDate() ?? '',
        $task->getCompletionPct(),
        $task->isArchived() ? 'Yes' : 'No',
        $task->getCreatedAt() ?? '',
        $task->getUpdatedAt() ?? '',
        $task->getCompletedAt() ?? '',
    ], ',', '"', '');
}

fclose($out);
exit;
