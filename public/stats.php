<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Core\Helpers;
use App\Core\Session;
use App\Repositories\MetaRepository;
use App\Repositories\StatsRepository;

$metaRepo = new MetaRepository();
$statsRepo = new StatsRepository();

$defaultFilters = [
    'date_field' => 'created_at',
    'date_from' => '',
    'date_to' => '',
    'category_id' => '',
    'priority_id' => '',
    'status_id' => '',
    'tag_id' => '',
    'include_archived' => '',
];

$sessionKey = 'stats_filters';

if (isset($_GET['reset'])) {
    Session::remove($sessionKey);
    Session::logActivity('Analytics', 'Cleared analytics filters');
    Helpers::redirect('stats.php');
}

$hasQuery = false;
foreach (array_keys($defaultFilters) as $key) {
    if (array_key_exists($key, $_GET)) {
        $hasQuery = true;
        break;
    }
}

$usingSessionFilters = false;
if ($hasQuery) {
    $filters = $defaultFilters;
    $filters['date_field'] = ($_GET['date_field'] ?? 'created_at') === 'due_date' ? 'due_date' : 'created_at';
    $filters['date_from'] = trim((string) ($_GET['date_from'] ?? ''));
    $filters['date_to'] = trim((string) ($_GET['date_to'] ?? ''));
    $filters['category_id'] = (string) ($_GET['category_id'] ?? '');
    $filters['priority_id'] = (string) ($_GET['priority_id'] ?? '');
    $filters['status_id'] = (string) ($_GET['status_id'] ?? '');
    $filters['tag_id'] = (string) ($_GET['tag_id'] ?? '');
    $filters['include_archived'] = !empty($_GET['include_archived']) ? '1' : '';

    Session::set($sessionKey, $filters);
} else {
    $saved = Session::get($sessionKey);
    if (is_array($saved)) {
        $filters = array_merge($defaultFilters, $saved);
        $usingSessionFilters = true;
    } else {
        $filters = $defaultFilters;
    }
}

$hasActiveFilters = (
    $filters['date_from'] !== ''
    || $filters['date_to'] !== ''
    || $filters['category_id'] !== ''
    || $filters['priority_id'] !== ''
    || $filters['status_id'] !== ''
    || $filters['tag_id'] !== ''
    || $filters['include_archived'] !== ''
);

// Execute all SQL aggregations strictly in MySQL via StatsRepository
$kpis = $statsRepo->getOverviewKpis($filters);
$byStatus = $statsRepo->getByStatus($filters);
$byPriority = $statsRepo->getByPriority($filters);
$byCategory = $statsRepo->getByCategory($filters);
$completionBuckets = $statsRepo->getCompletionBuckets($filters);
$monthlySeries = $statsRepo->getMonthlyProductivity($filters);
$tagBreakdown = $statsRepo->getTagBreakdown($filters);

$categories = $metaRepo->getAllCategories();
$priorities = $metaRepo->getAllPriorities();
$statuses = $metaRepo->getAllStatuses();
$tags = $metaRepo->getAllTags();

// Datasets generated strictly by PHP from MySQL query results for Chart.js rendering
$chartPayload = [
    'byStatus' => [
        'labels' => array_map(static fn (array $r): string => (string) $r['label'], $byStatus),
        'values' => array_map(static fn (array $r): int => (int) $r['total'], $byStatus),
        'colors' => array_map(static fn (array $r): string => (string) $r['color'], $byStatus),
    ],
    'byPriority' => [
        'labels' => array_map(static fn (array $r): string => (string) $r['label'], $byPriority),
        'values' => array_map(static fn (array $r): int => (int) $r['total'], $byPriority),
        'colors' => array_map(static fn (array $r): string => (string) $r['color'], $byPriority),
    ],
    'byCategory' => [
        'labels' => array_map(static fn (array $r): string => (string) $r['label'], $byCategory),
        'totals' => array_map(static fn (array $r): int => (int) $r['total'], $byCategory),
        'completed' => array_map(static fn (array $r): int => (int) $r['completed_total'], $byCategory),
        'colors' => array_map(static fn (array $r): string => (string) $r['color'], $byCategory),
    ],
    'byTag' => [
        'labels' => array_map(static fn (array $r): string => '#' . (string) $r['label'], $tagBreakdown),
        'values' => array_map(static fn (array $r): int => (int) $r['total'], $tagBreakdown),
        'colors' => array_map(static fn (array $r): string => (string) $r['color'], $tagBreakdown),
    ],
    'completionBuckets' => [
        'labels' => array_map(static fn (array $r): string => (string) $r['label'], $completionBuckets),
        'values' => array_map(static fn (array $r): int => (int) $r['total'], $completionBuckets),
        'colors' => array_map(static fn (array $r): string => (string) $r['color'], $completionBuckets),
    ],
    'monthly' => [
        'labels' => array_map(static fn (array $r): string => (string) $r['month'], $monthlySeries),
        'created' => array_map(static fn (array $r): int => (int) $r['created'], $monthlySeries),
        'completed' => array_map(static fn (array $r): int => (int) $r['completed'], $monthlySeries),
    ],
];

$pageTitle = 'Analytics Studio';
$activeNav = 'stats';
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>'
    . "\n" . '<script src="assets/js/charts.js"></script>';

require APP_ROOT . '/templates/header.php';
?>

<section class="page-header">
    <div>
        <span class="page-eyebrow">Insights &amp; Reports</span>
        <h1 class="page-title">Analytics Studio</h1>
        <p class="page-subtitle">
            Track your completion rate, workload balance, and productivity trends over time.
        </p>
    </div>
    <div class="page-actions no-print">
        <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">Print Report</button>
        <a href="index.php" class="btn btn-secondary btn-sm">&larr; Task Board</a>
    </div>
</section>

<!-- Filtered Analytics Form -->
<section class="panel filter-panel no-print" aria-label="Filter statistics">
    <form method="get" action="stats.php">
        <div class="filter-grid">
            <div class="form-group">
                <label for="date_field" class="form-label">Date Target</label>
                <select id="date_field" name="date_field" class="form-select">
                    <option value="created_at" <?= $filters['date_field'] === 'created_at' ? 'selected' : '' ?>>Creation Date</option>
                    <option value="due_date" <?= $filters['date_field'] === 'due_date' ? 'selected' : '' ?>>Due Date</option>
                </select>
            </div>

            <div class="form-group">
                <label for="date_from" class="form-label">From Date</label>
                <input type="date" id="date_from" name="date_from" class="form-control" value="<?= Helpers::e($filters['date_from']) ?>">
            </div>

            <div class="form-group">
                <label for="date_to" class="form-label">To Date</label>
                <input type="date" id="date_to" name="date_to" class="form-control" value="<?= Helpers::e($filters['date_to']) ?>">
            </div>

            <div class="form-group">
                <label for="stats_category_id" class="form-label">Category</label>
                <select id="stats_category_id" name="category_id" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat->getId() ?>" <?= (string) $cat->getId() === $filters['category_id'] ? 'selected' : '' ?>>
                            <?= Helpers::e($cat->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="stats_priority_id" class="form-label">Priority</label>
                <select id="stats_priority_id" name="priority_id" class="form-select">
                    <option value="">All Priorities</option>
                    <?php foreach ($priorities as $pri): ?>
                        <option value="<?= $pri->getId() ?>" <?= (string) $pri->getId() === $filters['priority_id'] ? 'selected' : '' ?>>
                            <?= Helpers::e($pri->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="stats_status_id" class="form-label">Status</label>
                <select id="stats_status_id" name="status_id" class="form-select">
                    <option value="">All Statuses</option>
                    <?php foreach ($statuses as $st): ?>
                        <option value="<?= $st->getId() ?>" <?= (string) $st->getId() === $filters['status_id'] ? 'selected' : '' ?>>
                            <?= Helpers::e($st->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="stats_tag_id" class="form-label">Tag</label>
                <select id="stats_tag_id" name="tag_id" class="form-select">
                    <option value="">All Tags</option>
                    <?php foreach ($tags as $tg): ?>
                        <option value="<?= $tg->getId() ?>" <?= (string) $tg->getId() === $filters['tag_id'] ? 'selected' : '' ?>>
                            #<?= Helpers::e($tg->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="filter-footer">
            <div class="filter-footer-left">
                <button type="submit" class="btn btn-primary btn-sm">Update Reports</button>
                <a href="stats.php?reset=1" class="btn btn-secondary btn-sm">Reset Filters</a>
                <label class="checkbox-inline" style="margin-left: 0.35rem;">
                    <input type="checkbox" name="include_archived" value="1" <?= $filters['include_archived'] === '1' ? 'checked' : '' ?>>
                    <span>Include archived</span>
                </label>
            </div>
            <div class="filter-footer-right">
                <?php if ($usingSessionFilters && $hasActiveFilters): ?>
                    <span class="session-tag">Saved filters active</span>
                <?php endif; ?>
            </div>
        </div>
    </form>
</section>

<!-- Productivity KPI Strip -->
<section class="metrics-strip" aria-label="Productivity indicators">
    <div class="metric-cell">
        <span class="metric-label"><span class="metric-dot" style="background: var(--accent);"></span>Matching Tasks</span>
        <span class="metric-number"><?= (int) $kpis['total_tasks'] ?></span>
        <span class="metric-foot"><?= (int) $kpis['pending_tasks'] ?> pending &middot; <?= (int) $kpis['in_progress_tasks'] ?> active</span>
    </div>

    <div class="metric-cell">
        <span class="metric-label"><span class="metric-dot" style="background: var(--forest);"></span>Completion Rate</span>
        <span class="metric-number"><?= number_format((float) $kpis['completion_rate'], 1) ?>%</span>
        <span class="metric-foot"><?= (int) $kpis['completed_tasks'] ?> completed</span>
    </div>

    <div class="metric-cell">
        <span class="metric-label"><span class="metric-dot" style="background: var(--slate-info);"></span>Mean Progress</span>
        <span class="metric-number"><?= number_format((float) $kpis['avg_completion_pct'], 1) ?>%</span>
        <span class="metric-foot">Average across tasks</span>
    </div>

    <div class="metric-cell">
        <span class="metric-label"><span class="metric-dot" style="background: var(--ochre);"></span>On-Time Rate</span>
        <span class="metric-number"><?= $kpis['on_time_rate'] !== null ? number_format((float) $kpis['on_time_rate'], 0) . '%' : '&mdash;' ?></span>
        <span class="metric-foot"><?= (int) $kpis['completed_this_month'] ?> done this month</span>
    </div>

    <div class="metric-cell">
        <span class="metric-label"><span class="metric-dot" style="background: var(--terracotta);"></span>Overdue</span>
        <span class="metric-number"><?= (int) $kpis['overdue_tasks'] ?></span>
        <span class="metric-foot">Unfinished past due</span>
    </div>
</section>

<!-- 6 Chart.js Visualizations Grid -->
<section class="charts-grid" aria-label="Distribution charts">
    <article class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Tasks by Status</h2>
        </div>
        <div class="chart-container">
            <?php if ($byStatus === []): ?>
                <div class="chart-empty">No tasks yet. Create tasks to see status distribution.</div>
            <?php else: ?>
                <canvas id="statusChart" aria-label="Tasks by Status Chart"></canvas>
            <?php endif; ?>
        </div>
    </article>

    <article class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Tasks by Priority</h2>
        </div>
        <div class="chart-container">
            <?php if ($byPriority === []): ?>
                <div class="chart-empty">No tasks yet. Priority distribution will appear here.</div>
            <?php else: ?>
                <canvas id="priorityChart" aria-label="Tasks by Priority Chart"></canvas>
            <?php endif; ?>
        </div>
    </article>

    <article class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Category Workload</h2>
            <span class="mono-stamp">Total vs Completed</span>
        </div>
        <div class="chart-container">
            <?php if ($byCategory === []): ?>
                <div class="chart-empty">No category data matches the current scope.</div>
            <?php else: ?>
                <canvas id="categoryChart" aria-label="Tasks by Category Chart"></canvas>
            <?php endif; ?>
        </div>
    </article>

    <article class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Tasks by Tag</h2>
        </div>
        <div class="chart-container">
            <?php if ($tagBreakdown === []): ?>
                <div class="chart-empty">No tagged tasks in the selected period yet.</div>
            <?php else: ?>
                <canvas id="tagChart" aria-label="Tasks by Tag Chart"></canvas>
            <?php endif; ?>
        </div>
    </article>
</section>

<section class="charts-grid-bottom" aria-label="Progress and productivity charts">
    <article class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Completion Progress</h2>
        </div>
        <div class="chart-container chart-container-tall">
            <?php if ($completionBuckets === []): ?>
                <div class="chart-empty">Completion breakdown appears once tasks exist.</div>
            <?php else: ?>
                <canvas id="completionChart" aria-label="Task Completion Progress Chart"></canvas>
            <?php endif; ?>
        </div>
    </article>

    <article class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Monthly Productivity</h2>
            <span class="mono-stamp">Created vs Completed</span>
        </div>
        <div class="chart-container chart-container-tall">
            <?php if ($monthlySeries === []): ?>
                <div class="chart-empty">Monthly trend populates automatically as you create and finish tasks.</div>
            <?php else: ?>
                <canvas id="monthlyChart" aria-label="Monthly Productivity Chart"></canvas>
            <?php endif; ?>
        </div>
    </article>
</section>

<!-- Summary Breakdown Tables -->
<div class="meta-split">
    <section class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Category Breakdown</h2>
        </div>

        <?php if ($byCategory === []): ?>
            <p class="form-hint">No category rows yet for this filter scope.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="task-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Total</th>
                            <th>Completed</th>
                            <th>Avg Progress</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($byCategory as $row): ?>
                            <tr>
                                <td data-label="Category">
                                    <span class="badge badge-soft">
                                        <span class="badge-dot" style="background: <?= Helpers::e((string) $row['color']) ?>;"></span>
                                        <?= Helpers::e((string) $row['label']) ?>
                                    </span>
                                </td>
                                <td data-label="Total"><strong><?= (int) $row['total'] ?></strong></td>
                                <td data-label="Completed"><?= (int) $row['completed_total'] ?></td>
                                <td data-label="Avg Progress"><?= number_format((float) $row['avg_pct'], 1) ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Most Used Tags</h2>
        </div>

        <?php if ($tagBreakdown === []): ?>
            <p class="form-hint">No tagged tasks yet for this filter scope.</p>
        <?php else: ?>
            <ul class="meta-list" style="margin-top: 0;">
                <?php foreach ($tagBreakdown as $row): ?>
                    <li class="meta-item">
                        <div class="meta-item-main">
                            <span class="color-swatch" style="background: <?= Helpers::e((string) $row['color']) ?>;"></span>
                            <span class="meta-item-title">#<?= Helpers::e((string) $row['label']) ?></span>
                        </div>
                        <span class="badge badge-soft">
                            <?= (int) $row['total'] ?> task<?= (int) $row['total'] === 1 ? '' : 's' ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<!-- PHP-generated JSON payload consumed strictly by Chart.js -->
<script id="flowstate-chart-data" type="application/json">
<?= json_encode($chartPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>

<?php require APP_ROOT . '/templates/footer.php'; ?>
