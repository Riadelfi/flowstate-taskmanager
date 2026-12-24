<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Core\Helpers;
use App\Core\Session;
use App\Repositories\TaskRepository;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Helpers::redirect('index.php');
}

if (!Session::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    Session::setFlash('error', 'Invalid security token. Action was blocked.');
    Helpers::redirect('index.php');
}

$action = (string) ($_POST['action'] ?? '');
$taskId = (int) ($_POST['task_id'] ?? 0);
$taskRepo = new TaskRepository();

if ($action === 'clear_log') {
    Session::clearActivityLog();
    Session::setFlash('info', 'Session activity log cleared.');
    $returnQuery = trim((string) ($_POST['return_query'] ?? ''));
    Helpers::redirect($returnQuery !== '' ? 'index.php?' . ltrim($returnQuery, '?') : 'index.php');
}

if ($taskId <= 0) {
    Session::setFlash('error', 'Invalid task identifier.');
    Helpers::redirect('index.php');
}

$existingTask = $taskRepo->findById($taskId);
$taskLabel = $existingTask !== null ? $existingTask->getTitle() : "Task #{$taskId}";

switch ($action) {
    case 'update_status':
        $statusId = (int) ($_POST['status_id'] ?? 0);
        if ($statusId > 0 && $taskRepo->updateStatus($taskId, $statusId)) {
            $updated = $taskRepo->findById($taskId);
            $newStatusName = $updated?->getStatus()?->getName() ?? 'updated';
            Session::logActivity('Status', "\"{$taskLabel}\" → {$newStatusName}");
            Session::setFlash('success', "Status for \"{$taskLabel}\" updated to {$newStatusName}.");
        } else {
            Session::setFlash('error', 'Unable to update task status.');
        }
        break;

    case 'archive':
        if ($taskRepo->setArchived($taskId, true)) {
            Session::logActivity('Archive', "Archived \"{$taskLabel}\"");
            Session::setFlash('info', 'Task moved to archive.');
        } else {
            Session::setFlash('error', 'Unable to archive task.');
        }
        break;

    case 'restore':
        if ($taskRepo->setArchived($taskId, false)) {
            Session::logActivity('Restore', "Restored \"{$taskLabel}\"");
            Session::setFlash('success', 'Task restored from archive.');
        } else {
            Session::setFlash('error', 'Unable to restore task.');
        }
        break;

    case 'delete':
        if ($taskRepo->delete($taskId)) {
            Session::logActivity('Delete', "Deleted \"{$taskLabel}\"");
            Session::setFlash('success', 'Task permanently deleted.');
        } else {
            Session::setFlash('error', 'Task could not be found or deleted.');
        }
        break;

    default:
        Session::setFlash('error', 'Unknown action requested.');
        break;
}

// Preserve active dashboard filters when returning via Post-Redirect-Get
$returnQuery = trim((string) ($_POST['return_query'] ?? ''));
$destination = $returnQuery !== '' ? 'index.php?' . ltrim($returnQuery, '?') : 'index.php';

Helpers::redirect($destination);
