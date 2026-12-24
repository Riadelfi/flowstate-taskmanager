<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Core\Helpers;
use App\Core\Session;
use App\Repositories\MetaRepository;
use App\Repositories\TaskRepository;

$metaRepo = new MetaRepository();
$taskRepo = new TaskRepository(null, $metaRepo);

// Default dashboard filter & sort configuration
$defaultFilters = [
    'search' => '',
    'category_id' => '',
    'priority_id' => '',
    'status_id' => '',
    'tag_id' => '',
    'due_from' => '',
    'due_to' => '',
    'archived' => 'active',
    'quick' => '',
    'sort' => 'due_date',
    'dir' => 'ASC',
];

$sessionFilterKey = 'dashboard_filters';

if (isset($_GET['reset'])) {
    Session::remove($sessionFilterKey);
    Session::logActivity('Filter', 'Cleared dashboard filters');
    Helpers::redirect('index.php');
}

$filterKeys = array_keys($defaultFilters);
$hasQueryFilters = false;
foreach ($filterKeys as $key) {
    if (array_key_exists($key, $_GET)) {
        $hasQueryFilters = true;
        break;
    }
}

$usingSessionFilters = false;
if ($hasQueryFilters) {
    $filters = $defaultFilters;
    $filters['search'] = trim((string) ($_GET['search'] ?? ''));
    $filters['category_id'] = (string) ($_GET['category_id'] ?? '');
    $filters['priority_id'] = (string) ($_GET['priority_id'] ?? '');
    $filters['status_id'] = (string) ($_GET['status_id'] ?? '');
    $filters['tag_id'] = (string) ($_GET['tag_id'] ?? '');
    $filters['due_from'] = trim((string) ($_GET['due_from'] ?? ''));
    $filters['due_to'] = trim((string) ($_GET['due_to'] ?? ''));
    $filters['archived'] = in_array((string) ($_GET['archived'] ?? 'active'), ['active', 'archived', 'all'], true)
        ? (string) ($_GET['archived'] ?? 'active')
        : 'active';
    $filters['quick'] = in_array((string) ($_GET['quick'] ?? ''), ['', 'overdue', 'upcoming'], true)
        ? (string) ($_GET['quick'] ?? '')
        : '';
    $filters['sort'] = in_array((string) ($_GET['sort'] ?? 'due_date'), ['due_date', 'priority', 'status', 'title', 'completion', 'created_at'], true)
        ? (string) ($_GET['sort'] ?? 'due_date')
        : 'due_date';
    $filters['dir'] = strtoupper((string) ($_GET['dir'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

    Session::set($sessionFilterKey, $filters);
} else {
    $saved = Session::get($sessionFilterKey);
    if (is_array($saved)) {
        $filters = array_merge($defaultFilters, $saved);
        $usingSessionFilters = true;
    } else {
        $filters = $defaultFilters;
    }
}

$hasActiveFilters = (
    $filters['search'] !== ''
    || $filters['category_id'] !== ''
    || $filters['priority_id'] !== ''
    || $filters['status_id'] !== ''
    || $filters['tag_id'] !== ''
    || $filters['due_from'] !== ''
    || $filters['due_to'] !== ''
    || $filters['archived'] !== 'active'
    || $filters['quick'] !== ''
);

// Query MySQL exclusively via PHP/PDO repositories
$summary = $taskRepo->getDashboardSummary();
$tasks = $taskRepo->findFiltered($filters);
$overdueTasks = $taskRepo->getOverdueTasks(5);
$upcomingTasks = $taskRepo->getUpcomingTasks(7, 5);
$activityLog = Session::getActivityLog();
$categories = $metaRepo->getAllCategories();
$priorities = $metaRepo->getAllPriorities();
$statuses = $metaRepo->getAllStatuses();
$tags = $metaRepo->getAllTags();

$currentQuery = Helpers::buildQueryString($filters);
$csrfToken = Session::getCsrfToken();

$sortUrl = static function (string $column) use ($filters): string {
    $nextDir = ($filters['sort'] === $column && $filters['dir'] === 'ASC') ? 'DESC' : 'ASC';
    return 'index.php?' . Helpers::buildQueryString(array_merge($filters, [
        'sort' => $column,
        'dir' => $nextDir,
    ]));
};

$sortIndicator = static function (string $column) use ($filters): string {
    if ($filters['sort'] !== $column) {
        return '';
    }
    return $filters['dir'] === 'ASC' ? ' &#9650;' : ' &#9660;';
};

$pageTitle = 'Task Board';
$activeNav = 'dashboard';
require APP_ROOT . '/templates/header.php';
?>

<section class="page-header">
    <div>
        <span class="page-eyebrow"><?= date('l · F j, Y') ?></span>
        <h1 class="page-title">Personal Task Board</h1>
        <p class="page-subtitle">
            Stay on top of your priorities, deadlines, and daily progress in one calm workspace.
        </p>
    </div>
    <div class="page-actions">
        <a href="export_csv.php<?= $currentQuery !== '' ? '?' . Helpers::e($currentQuery) : '' ?>" class="btn btn-secondary btn-sm">
            Export CSV
        </a>
        <a href="print.php<?= $currentQuery !== '' ? '?' . Helpers::e($currentQuery) : '' ?>" class="btn btn-secondary btn-sm" target="_blank" rel="noopener">
            Print Summary
        </a>
        <a href="task_form.php" class="btn btn-primary btn-sm">
            + Create Task
        </a>
    </div>
</section>

<!-- Overdue / Upcoming Notice Strip -->
<?php if ($summary['overdue_total'] > 0 || $summary['upcoming_total'] > 0): ?>
    <aside class="alert-strip" aria-label="Deadline notices">
        <div class="alert-strip-items">
            <?php if ($summary['overdue_total'] > 0): ?>
                <span><?= (int) $summary['overdue_total'] ?> overdue task<?= $summary['overdue_total'] === 1 ? '' : 's' ?> require attention</span>
            <?php endif; ?>
            <?php if ($summary['upcoming_total'] > 0): ?>
                <span><?= (int) $summary['upcoming_total'] ?> deadline<?= $summary['upcoming_total'] === 1 ? '' : 's' ?> due in the next 7 days</span>
            <?php endif; ?>
        </div>
        <div class="page-actions">
            <?php if ($summary['overdue_total'] > 0): ?>
                <a href="index.php?quick=overdue&amp;archived=active" class="btn btn-danger-outline btn-xs">Filter Overdue</a>
            <?php endif; ?>
            <?php if ($summary['upcoming_total'] > 0): ?>
                <a href="index.php?quick=upcoming&amp;archived=active" class="btn btn-secondary btn-xs">Filter Upcoming</a>
            <?php endif; ?>
        </div>
    </aside>
<?php endif; ?>

<!-- Unified Bento Metrics Strip -->
<section class="metrics-strip" aria-label="Workspace key metrics">
    <a href="index.php?reset=1" class="metric-cell <?= !$hasActiveFilters ? 'is-selected' : '' ?>">
        <span class="metric-label">
            <span class="metric-dot" style="background: var(--accent);"></span>
            Active Tasks
        </span>
        <span class="metric-number"><?= (int) $summary['active_total'] ?></span>
        <span class="metric-foot"><?= (int) $summary['archived_total'] ?> in archive</span>
    </a>

    <a href="index.php?quick=overdue&amp;archived=active" class="metric-cell <?= $filters['quick'] === 'overdue' ? 'is-selected' : '' ?>">
        <span class="metric-label">
            <span class="metric-dot" style="background: var(--terracotta);"></span>
            Overdue
        </span>
        <span class="metric-number"><?= (int) $summary['overdue_total'] ?></span>
        <span class="metric-foot"><?= (int) $summary['upcoming_total'] ?> due within 7d</span>
    </a>

    <a href="stats.php" class="metric-cell">
        <span class="metric-label">
            <span class="metric-dot" style="background: var(--forest);"></span>
            Completion Rate
        </span>
        <span class="metric-number"><?= number_format((float) $summary['completion_rate'], 0) ?>%</span>
        <span class="metric-foot"><?= (int) $summary['completed_total'] ?> completed</span>
    </a>

    <a href="stats.php" class="metric-cell">
        <span class="metric-label">
            <span class="metric-dot" style="background: var(--ochre);"></span>
            Mean Progress
        </span>
        <span class="metric-number"><?= number_format((float) $summary['avg_completion_pct'], 0) ?>%</span>
        <span class="metric-foot">Across active tasks</span>
    </a>
</section>

<!-- Interactive Status Breakdown Bar (PHP/SQL Counts + One-Click Filter) -->
<section class="panel status-bar-panel" aria-label="Tasks per status">
    <div class="status-bar-top">
        <div class="status-pill-row">
            <a href="index.php?reset=1" class="status-pill-link <?= $filters['status_id'] === '' && $filters['quick'] === '' ? 'is-active' : '' ?>">
                All Active (<?= (int) $summary['active_total'] ?>)
            </a>
            <?php foreach ($summary['status_counts'] as $st): ?>
                <?php $isStActive = ((string) $filters['status_id'] === (string) $st['id']) && $filters['quick'] === ''; ?>
                <a href="index.php?status_id=<?= (int) $st['id'] ?>&amp;archived=active" class="status-pill-link <?= $isStActive ? 'is-active' : '' ?>">
                    <span class="badge-dot" style="background: <?= Helpers::e((string) $st['color']) ?>;" aria-hidden="true"></span>
                    <?= Helpers::e((string) $st['name']) ?>: <?= (int) $st['task_count'] ?>
                </a>
            <?php endforeach; ?>
        </div>
        <span class="mono-stamp">Showing <?= count($tasks) ?> matching</span>
    </div>

    <div class="stacked-bar" aria-hidden="true">
        <?php if ($summary['active_total'] > 0): ?>
            <?php foreach ($summary['status_counts'] as $st): ?>
                <?php $pct = ((int) $st['task_count'] / $summary['active_total']) * 100; ?>
                <?php if ($pct > 0): ?>
                    <div
                        class="stacked-segment"
                        style="width: <?= number_format($pct, 2) ?>%; background: <?= Helpers::e((string) $st['color']) ?>;"
                        title="<?= Helpers::e((string) $st['name']) ?>: <?= (int) $st['task_count'] ?>"
                    ></div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- Server-Side PHP / SQL Filter, Search & Sort Panel -->
<section class="panel filter-panel" aria-label="Filter and sort tasks">
    <form method="get" action="index.php">
        <div class="filter-grid">
            <div class="form-group filter-search">
                <label for="search" class="form-label">Search Keyword</label>
                <input
                    type="search"
                    id="search"
                    name="search"
                    class="form-control"
                    placeholder="Title or description..."
                    value="<?= Helpers::e($filters['search']) ?>"
                >
            </div>

            <div class="form-group">
                <label for="category_id" class="form-label">Category</label>
                <select id="category_id" name="category_id" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat->getId() ?>" <?= (string) $cat->getId() === $filters['category_id'] ? 'selected' : '' ?>>
                            <?= Helpers::e($cat->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="priority_id" class="form-label">Priority</label>
                <select id="priority_id" name="priority_id" class="form-select">
                    <option value="">All Priorities</option>
                    <?php foreach ($priorities as $pri): ?>
                        <option value="<?= $pri->getId() ?>" <?= (string) $pri->getId() === $filters['priority_id'] ? 'selected' : '' ?>>
                            <?= Helpers::e($pri->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="status_id" class="form-label">Status</label>
                <select id="status_id" name="status_id" class="form-select">
                    <option value="">All Statuses</option>
                    <?php foreach ($statuses as $st): ?>
                        <option value="<?= $st->getId() ?>" <?= (string) $st->getId() === $filters['status_id'] ? 'selected' : '' ?>>
                            <?= Helpers::e($st->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="tag_id" class="form-label">Tag</label>
                <select id="tag_id" name="tag_id" class="form-select">
                    <option value="">All Tags</option>
                    <?php foreach ($tags as $tg): ?>
                        <option value="<?= $tg->getId() ?>" <?= (string) $tg->getId() === $filters['tag_id'] ? 'selected' : '' ?>>
                            #<?= Helpers::e($tg->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="due_from" class="form-label">Due From</label>
                <input type="date" id="due_from" name="due_from" class="form-control" value="<?= Helpers::e($filters['due_from']) ?>">
            </div>

            <div class="form-group">
                <label for="due_to" class="form-label">Due To</label>
                <input type="date" id="due_to" name="due_to" class="form-control" value="<?= Helpers::e($filters['due_to']) ?>">
            </div>

            <div class="form-group">
                <label for="archived" class="form-label">Scope</label>
                <select id="archived" name="archived" class="form-select">
                    <option value="active" <?= $filters['archived'] === 'active' ? 'selected' : '' ?>>Active Only</option>
                    <option value="archived" <?= $filters['archived'] === 'archived' ? 'selected' : '' ?>>Archived Only</option>
                    <option value="all" <?= $filters['archived'] === 'all' ? 'selected' : '' ?>>All Tasks</option>
                </select>
            </div>

            <div class="form-group">
                <label for="sort" class="form-label">Sort By</label>
                <select id="sort" name="sort" class="form-select">
                    <option value="due_date" <?= $filters['sort'] === 'due_date' ? 'selected' : '' ?>>Due Date</option>
                    <option value="priority" <?= $filters['sort'] === 'priority' ? 'selected' : '' ?>>Priority</option>
                    <option value="status" <?= $filters['sort'] === 'status' ? 'selected' : '' ?>>Status</option>
                    <option value="completion" <?= $filters['sort'] === 'completion' ? 'selected' : '' ?>>Progress %</option>
                    <option value="title" <?= $filters['sort'] === 'title' ? 'selected' : '' ?>>Title</option>
                    <option value="created_at" <?= $filters['sort'] === 'created_at' ? 'selected' : '' ?>>Created Date</option>
                </select>
            </div>

            <div class="form-group">
                <label for="dir" class="form-label">Direction</label>
                <select id="dir" name="dir" class="form-select">
                    <option value="ASC" <?= $filters['dir'] === 'ASC' ? 'selected' : '' ?>>Asc</option>
                    <option value="DESC" <?= $filters['dir'] === 'DESC' ? 'selected' : '' ?>>Desc</option>
                </select>
            </div>
        </div>

        <div class="filter-footer">
            <div class="filter-footer-left">
                <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
                <a href="index.php?reset=1" class="btn btn-secondary btn-sm">Reset</a>
                <?php if ($usingSessionFilters && $hasActiveFilters): ?>
                    <span class="session-tag">Saved filters active</span>
                <?php endif; ?>
                <?php if ($filters['quick'] === 'overdue'): ?>
                    <span class="badge" style="background: var(--terracotta-soft); color: var(--terracotta-ink);">Overdue Only</span>
                <?php elseif ($filters['quick'] === 'upcoming'): ?>
                    <span class="badge" style="background: var(--ochre-soft); color: var(--ochre-ink);">Next 7 Days</span>
                <?php endif; ?>
            </div>
            <div class="filter-footer-right">
                <span class="mono-stamp"><?= count($tasks) ?> task<?= count($tasks) === 1 ? '' : 's' ?> listed</span>
            </div>
        </div>
    </form>
</section>

<!-- Editorial Task Table / Mobile Card List -->
<section class="panel table-panel" aria-label="Task list">
    <?php if ($tasks === []): ?>
        <div class="empty-studio">
            <div class="empty-studio-glyph" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 20h9"></path>
                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                </svg>
            </div>
            <h3><?= $hasActiveFilters ? 'No tasks match these filters' : 'Your workspace starts clean' ?></h3>
            <p>
                <?= $hasActiveFilters
                    ? 'Try adjusting or resetting your filters to see other tasks.'
                    : 'Your workspace is clear — create your first task to start tracking deadlines, tags, and progress.' ?>
            </p>
            <div style="display: flex; justify-content: center; gap: 0.6rem; flex-wrap: wrap;">
                <?php if ($hasActiveFilters): ?>
                    <a href="index.php?reset=1" class="btn btn-secondary">Reset Filters</a>
                <?php endif; ?>
                <a href="task_form.php" class="btn btn-primary">+ Create Your First Task</a>
            </div>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="task-table">
                <thead>
                    <tr>
                        <th><a href="<?= Helpers::e($sortUrl('title')) ?>">Task &amp; Tags<?= $sortIndicator('title') ?></a></th>
                        <th>Category</th>
                        <th><a href="<?= Helpers::e($sortUrl('priority')) ?>">Priority<?= $sortIndicator('priority') ?></a></th>
                        <th><a href="<?= Helpers::e($sortUrl('due_date')) ?>">Due Date<?= $sortIndicator('due_date') ?></a></th>
                        <th><a href="<?= Helpers::e($sortUrl('completion')) ?>">Progress<?= $sortIndicator('completion') ?></a></th>
                        <th><a href="<?= Helpers::e($sortUrl('status')) ?>">Status<?= $sortIndicator('status') ?></a></th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tasks as $task): ?>
                        <?php
                        $cat = $task->getCategory();
                        $pri = $task->getPriority();
                        $st = $task->getStatus();
                        $dueInfo = Helpers::dueBadgeInfo($task->getDueDate(), $st ? $st->getSlug() : '');
                        $rowClasses = [];
                        if ($task->isCompleted()) {
                            $rowClasses[] = 'row-completed';
                        }
                        if ($task->isArchived()) {
                            $rowClasses[] = 'row-archived';
                        }
                        ?>
                        <tr class="<?= Helpers::e(implode(' ', $rowClasses)) ?>">
                            <td class="task-title-cell">
                                <div class="task-title-line">
                                    <span class="task-id-mono">#<?= $task->getId() ?></span>
                                    <span class="task-title-text"><?= Helpers::e($task->getTitle()) ?></span>
                                    <?php if ($task->isArchived()): ?>
                                        <span class="badge badge-soft">Archived</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($task->getDescription()): ?>
                                    <span class="task-desc-preview"><?= Helpers::e($task->getDescription()) ?></span>
                                <?php endif; ?>
                                <?php if ($task->getTags() !== []): ?>
                                    <div class="task-tags-row">
                                        <?php foreach ($task->getTags() as $tag): ?>
                                            <a href="index.php?tag_id=<?= $tag->getId() ?>" class="tag-chip" title="Filter by #<?= Helpers::e($tag->getName()) ?>">
                                                <span class="badge-dot" style="background: <?= Helpers::e($tag->getColor()) ?>;" aria-hidden="true"></span>
                                                #<?= Helpers::e($tag->getName()) ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td data-label="Category">
                                <?php if ($cat !== null): ?>
                                    <span class="badge badge-soft">
                                        <span class="badge-dot" style="background: <?= Helpers::e($cat->getColor()) ?>;" aria-hidden="true"></span>
                                        <?= Helpers::e($cat->getName()) ?>
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td data-label="Priority">
                                <?php if ($pri !== null): ?>
                                    <span class="badge" style="background: <?= Helpers::e($pri->getColor()) ?>1A; color: <?= Helpers::e($pri->getColor()) ?>; border: 1px solid <?= Helpers::e($pri->getColor()) ?>44;">
                                        <?= Helpers::e($pri->getName()) ?>
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td data-label="Due Date">
                                <div class="due-badge">
                                    <?php if ($task->getDueDate() !== null): ?>
                                        <span class="due-date-raw"><?= Helpers::e($task->getDueDate()) ?></span>
                                    <?php endif; ?>
                                    <span class="due-state due-state-<?= Helpers::e($dueInfo['state']) ?>">
                                        <?= Helpers::e($dueInfo['label']) ?>
                                    </span>
                                </div>
                            </td>

                            <td data-label="Progress">
                                <div class="progress-wrap">
                                    <div class="progress-track" role="progressbar" aria-valuenow="<?= $task->getCompletionPct() ?>" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-fill <?= $task->getCompletionPct() >= 100 ? 'is-done' : '' ?>" style="width: <?= $task->getCompletionPct() ?>%;"></div>
                                    </div>
                                    <span class="progress-label"><?= $task->getCompletionPct() ?>%</span>
                                </div>
                            </td>

                            <td data-label="Status">
                                <form method="post" action="task_action.php" class="inline-status-form">
                                    <input type="hidden" name="csrf_token" value="<?= Helpers::e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="task_id" value="<?= $task->getId() ?>">
                                    <input type="hidden" name="return_query" value="<?= Helpers::e($currentQuery) ?>">

                                    <label for="status_task_<?= $task->getId() ?>" class="sr-only">
                                        Update status for <?= Helpers::e($task->getTitle()) ?>
                                    </label>
                                    <select
                                        id="status_task_<?= $task->getId() ?>"
                                        name="status_id"
                                        class="status-select-inline js-auto-submit"
                                        style="border-left: 3px solid <?= Helpers::e($st ? $st->getColor() : '#64748B') ?>;"
                                    >
                                        <?php foreach ($statuses as $statusOption): ?>
                                            <option value="<?= $statusOption->getId() ?>" <?= $task->getStatusId() === $statusOption->getId() ? 'selected' : '' ?>>
                                                <?= Helpers::e($statusOption->getName()) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <noscript>
                                        <button type="submit" class="btn btn-secondary btn-xs">Save</button>
                                    </noscript>
                                </form>
                            </td>

                            <td data-label="Actions">
                                <div class="row-actions">
                                    <a href="task_form.php?id=<?= $task->getId() ?>" class="btn btn-secondary btn-xs">Edit</a>

                                    <form method="post" action="task_action.php" class="inline-action-form">
                                        <input type="hidden" name="csrf_token" value="<?= Helpers::e($csrfToken) ?>">
                                        <input type="hidden" name="action" value="<?= $task->isArchived() ? 'restore' : 'archive' ?>">
                                        <input type="hidden" name="task_id" value="<?= $task->getId() ?>">
                                        <input type="hidden" name="return_query" value="<?= Helpers::e($currentQuery) ?>">
                                        <button type="submit" class="btn btn-ghost btn-xs">
                                            <?= $task->isArchived() ? 'Restore' : 'Archive' ?>
                                        </button>
                                    </form>

                                    <form
                                        method="post"
                                        action="task_action.php"
                                        class="inline-action-form"
                                        data-confirm="Delete task '<?= Helpers::e($task->getTitle()) ?>' permanently?"
                                    >
                                        <input type="hidden" name="csrf_token" value="<?= Helpers::e($csrfToken) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="task_id" value="<?= $task->getId() ?>">
                                        <input type="hidden" name="return_query" value="<?= Helpers::e($currentQuery) ?>">
                                        <button type="submit" class="btn btn-danger-outline btn-xs">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- 2-Column Editorial Bottom Split: Deadline Radar + Live PHP Session Timeline -->
<section class="studio-split" aria-label="Deadline radar and session timeline">
    <article class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Deadline Radar</h2>
            <span class="mono-stamp"><?= (int) $summary['overdue_total'] ?> overdue &middot; <?= (int) $summary['upcoming_total'] ?> soon</span>
        </div>

        <p class="radar-group-title">Overdue Tasks</p>
        <?php if ($overdueTasks === []): ?>
            <p class="insight-empty">No overdue deadlines.</p>
        <?php else: ?>
            <ul class="radar-list">
                <?php foreach ($overdueTasks as $ot): ?>
                    <?php $badge = Helpers::dueBadgeInfo($ot->getDueDate(), $ot->getStatus()?->getSlug() ?? ''); ?>
                    <li class="radar-item">
                        <div>
                            <a href="task_form.php?id=<?= $ot->getId() ?>" class="radar-item-title">
                                <?= Helpers::e($ot->getTitle()) ?>
                            </a>
                            <span class="radar-item-meta">
                                <?= Helpers::e($ot->getCategory()?->getName()) ?> &middot;
                                <strong style="color: var(--terracotta);"><?= Helpers::e($badge['label']) ?></strong>
                            </span>
                        </div>
                        <?php if ($ot->getPriority() !== null): ?>
                            <span class="badge" style="background: <?= Helpers::e($ot->getPriority()->getColor()) ?>1A; color: <?= Helpers::e($ot->getPriority()->getColor()) ?>;">
                                <?= Helpers::e($ot->getPriority()->getName()) ?>
                            </span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <p class="radar-group-title">Upcoming (Next 7 Days)</p>
        <?php if ($upcomingTasks === []): ?>
            <p class="insight-empty">No deadlines scheduled in the next 7 days.</p>
        <?php else: ?>
            <ul class="radar-list">
                <?php foreach ($upcomingTasks as $ut): ?>
                    <?php $badge = Helpers::dueBadgeInfo($ut->getDueDate(), $ut->getStatus()?->getSlug() ?? ''); ?>
                    <li class="radar-item">
                        <div>
                            <a href="task_form.php?id=<?= $ut->getId() ?>" class="radar-item-title">
                                <?= Helpers::e($ut->getTitle()) ?>
                            </a>
                            <span class="radar-item-meta">
                                <?= Helpers::e($ut->getCategory()?->getName()) ?> &middot;
                                <?= Helpers::e($ut->getDueDate()) ?> (<strong><?= Helpers::e($badge['label']) ?></strong>)
                            </span>
                        </div>
                        <?php if ($ut->getPriority() !== null): ?>
                            <span class="badge" style="background: <?= Helpers::e($ut->getPriority()->getColor()) ?>1A; color: <?= Helpers::e($ut->getPriority()->getColor()) ?>;">
                                <?= Helpers::e($ut->getPriority()->getName()) ?>
                            </span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </article>

    <article class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Recent Activity</h2>
            <div style="display: flex; align-items: center; gap: 0.45rem;">
                <?php if ($activityLog !== []): ?>
                    <form method="post" action="task_action.php" class="inline-action-form">
                        <input type="hidden" name="csrf_token" value="<?= Helpers::e($csrfToken) ?>">
                        <input type="hidden" name="action" value="clear_log">
                        <input type="hidden" name="return_query" value="<?= Helpers::e($currentQuery) ?>">
                        <button type="submit" class="btn btn-ghost btn-xs">Clear</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($activityLog === []): ?>
            <p id="sessionActivityEmpty" class="insight-empty">
                No recent activity yet. Tasks you create, update, or archive will appear here.
            </p>
        <?php endif; ?>

        <ul id="sessionActivityFeed" class="timeline-list">
            <?php foreach ($activityLog as $entry): ?>
                <li class="timeline-item">
                    <div>
                        <span class="timeline-action"><?= Helpers::e($entry['action']) ?></span>
                        <span class="timeline-detail"><?= Helpers::e($entry['detail']) ?></span>
                    </div>
                    <span class="mono-stamp"><?= Helpers::e($entry['time']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </article>
</section>

<?php require APP_ROOT . '/templates/footer.php'; ?>
