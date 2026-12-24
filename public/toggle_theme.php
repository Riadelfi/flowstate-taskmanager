<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Core\Helpers;
use App\Core\Session;

$isAjax = (
    strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
    || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        http_response_code(405);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
        exit;
    }
    Helpers::redirect('index.php');
}

if (!Session::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    if ($isAjax) {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
        exit;
    }
    Session::setFlash('error', 'Security token mismatch.');
    Helpers::redirect('index.php');
}

$requestedTheme = $_POST['theme'] ?? null;
if (is_string($requestedTheme) && in_array($requestedTheme, ['light', 'dark'], true)) {
    $theme = Session::setTheme($requestedTheme);
} else {
    $theme = Session::toggleTheme();
}

// Instant zero-reload response for fetch() callers
if ($isAjax) {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'ok' => true,
        'theme' => $theme,
        'latest_activity' => Session::getActivityLog()[0] ?? null,
    ]);
    exit;
}

// Progressive-enhancement fallback when JavaScript is disabled
$allowedPages = ['index.php', 'task_form.php', 'stats.php', 'manage_meta.php'];
$returnPage = (string) ($_POST['return_page'] ?? 'index.php');
$base = strtok($returnPage, '?') ?: 'index.php';

if (!in_array($base, $allowedPages, true)) {
    $returnPage = 'index.php';
}

Helpers::redirect($returnPage);
