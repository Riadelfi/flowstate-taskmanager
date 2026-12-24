<?php
declare(strict_types=1);

use App\Core\Helpers;
use App\Core\Session;

/**
 * Shared semantic HTML5 App-Shell layout with fixed editorial sidebar & mobile drawer.
 * Expected optional variables:
 *   $pageTitle (string)
 *   $activeNav ('dashboard' | 'new_task' | 'stats' | 'meta')
 *   $extraHead (string)
 */
$appName = (string) ($appConfig['app_name'] ?? 'FlowState TaskManager');
$appShortName = (string) ($appConfig['app_short_name'] ?? 'FlowState');
$appAuthor = (string) ($appConfig['app_author'] ?? 'Riad Rahimbayov');
$pageTitle = isset($pageTitle) ? "{$pageTitle} · {$appName}" : $appName;
$activeNav = $activeNav ?? 'dashboard';
$theme = Session::getTheme();
$flashes = Session::consumeFlashes();
$csrfTokenHeader = Session::getCsrfToken();

$currentScript = basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php'));
$currentQueryStr = (string) ($_SERVER['QUERY_STRING'] ?? '');
$returnTarget = $currentScript . ($currentQueryStr !== '' ? '?' . $currentQueryStr : '');
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= Helpers::e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Helpers::e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&family=JetBrains+Mono:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <?= $extraHead ?? '' ?>
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to workspace content</a>

    <!-- Mobile Top Bar (hidden on desktop where persistent sidebar is shown) -->
    <header class="mobile-topbar no-print">
        <button
            type="button"
            class="icon-btn"
            id="sidebarToggle"
            aria-expanded="false"
            aria-controls="appSidebar"
            aria-label="Open navigation sidebar"
        >
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>

        <a href="index.php" class="mobile-brand">
            <span class="brand-glyph" aria-hidden="true"></span>
            <span><?= Helpers::e($appShortName) ?></span>
        </a>

        <a href="task_form.php" class="btn btn-primary btn-xs">+ Task</a>
    </header>

    <div class="sidebar-backdrop no-print" id="sidebarBackdrop" aria-hidden="true"></div>

    <div class="app-shell">
        <!-- Persistent Editorial Dark-Forest Sidebar -->
        <aside id="appSidebar" class="app-sidebar no-print" aria-label="Workspace navigation">
            <div class="sidebar-top">
                <div class="sidebar-brand-row">
                    <a href="index.php" class="sidebar-brand" aria-label="<?= Helpers::e($appName) ?> Home">
                        <span class="brand-glyph" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="12 2 22 8.5 22 15.5 12 22 2 15.5 2 8.5 12 2"></polygon>
                                <polyline points="8 12.5 11 15.5 16.5 9.5"></polyline>
                            </svg>
                        </span>
                        <span class="brand-lockup">
                            <span class="brand-name"><?= Helpers::e($appShortName) ?></span>
                            <span class="brand-kicker">TaskManager</span>
                        </span>
                    </a>
                    <button type="button" class="sidebar-close-btn" id="sidebarClose" aria-label="Close sidebar">&times;</button>
                </div>

                <a href="task_form.php" class="sidebar-cta <?= $activeNav === 'new_task' ? 'is-current' : '' ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>New Task</span>
                </a>
            </div>

            <nav class="sidebar-nav" aria-label="Primary sections">
                <p class="sidebar-section-label">Workspace</p>
                <ul class="sidebar-menu">
                    <li>
                        <a href="index.php" class="sidebar-link <?= $activeNav === 'dashboard' ? 'is-active' : '' ?>">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                                <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                                <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                                <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                            </svg>
                            <span>Task Board</span>
                        </a>
                    </li>
                    <li>
                        <a href="stats.php" class="sidebar-link <?= $activeNav === 'stats' ? 'is-active' : '' ?>">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="18" y1="20" x2="18" y2="10"></line>
                                <line x1="12" y1="20" x2="12" y2="4"></line>
                                <line x1="6" y1="20" x2="6" y2="14"></line>
                            </svg>
                            <span>Analytics Studio</span>
                        </a>
                    </li>
                    <li>
                        <a href="manage_meta.php" class="sidebar-link <?= $activeNav === 'meta' ? 'is-active' : '' ?>">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                                <line x1="7" y1="7" x2="7.01" y2="7"></line>
                            </svg>
                            <span>Categories &amp; Tags</span>
                        </a>
                    </li>
                </ul>

                <p class="sidebar-section-label">Quick Views</p>
                <ul class="sidebar-menu sidebar-menu-compact">
                    <li>
                        <a href="index.php?reset=1" class="sidebar-link">
                            <span class="view-dot" style="background: #2dd4bf;"></span>
                            <span>All Active</span>
                        </a>
                    </li>
                    <li>
                        <a href="index.php?quick=overdue&amp;archived=active" class="sidebar-link">
                            <span class="view-dot" style="background: #f97352;"></span>
                            <span>Overdue Focus</span>
                        </a>
                    </li>
                    <li>
                        <a href="index.php?quick=upcoming&amp;archived=active" class="sidebar-link">
                            <span class="view-dot" style="background: #eab308;"></span>
                            <span>Next 7 Days</span>
                        </a>
                    </li>
                    <li>
                        <a href="index.php?archived=archived" class="sidebar-link">
                            <span class="view-dot" style="background: #94a3b8;"></span>
                            <span>Archived Vault</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="sidebar-bottom">
                <!-- Zero-reload Segmented Theme Switch (Persisted in PHP $_SESSION) -->
                <form id="themeSwitchForm" method="post" action="toggle_theme.php" class="theme-switch-group" aria-label="Color theme">
                    <input type="hidden" name="csrf_token" value="<?= Helpers::e($csrfTokenHeader) ?>">
                    <input type="hidden" name="return_page" value="<?= Helpers::e($returnTarget) ?>">
                    <button
                        type="submit"
                        name="theme"
                        value="light"
                        data-theme-choice="light"
                        class="theme-segment <?= $theme === 'light' ? 'is-active' : '' ?>"
                        aria-pressed="<?= $theme === 'light' ? 'true' : 'false' ?>"
                    >
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="5"></circle>
                            <line x1="12" y1="1" x2="12" y2="3"></line>
                            <line x1="12" y1="21" x2="12" y2="23"></line>
                            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                            <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                            <line x1="1" y1="12" x2="3" y2="12"></line>
                            <line x1="21" y1="12" x2="23" y2="12"></line>
                            <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                            <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                        </svg>
                        <span>Light</span>
                    </button>
                    <button
                        type="submit"
                        name="theme"
                        value="dark"
                        data-theme-choice="dark"
                        class="theme-segment <?= $theme === 'dark' ? 'is-active' : '' ?>"
                        aria-pressed="<?= $theme === 'dark' ? 'true' : 'false' ?>"
                    >
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                        </svg>
                        <span>Dark</span>
                    </button>
                </form>

                <div class="sidebar-author">
                    <span class="author-badge" aria-hidden="true">RR</span>
                    <div class="author-meta">
                        <strong><?= Helpers::e($appAuthor) ?></strong>
                        <span>Personal Workspace</span>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Scrollable Editorial Workspace -->
        <div class="workspace-stage">
            <main id="main-content" class="workspace-main">
                <?php if ($flashes !== []): ?>
                    <section class="flash-stack" aria-live="polite" aria-label="Notifications">
                        <?php foreach ($flashes as $flash): ?>
                            <?php $type = in_array($flash['type'], ['success', 'error', 'warning', 'info'], true) ? $flash['type'] : 'info'; ?>
                            <div class="flash flash-<?= Helpers::e($type) ?>" role="status">
                                <span><?= Helpers::e($flash['message']) ?></span>
                                <button type="button" class="flash-close" aria-label="Dismiss notification">&times;</button>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php endif; ?>
