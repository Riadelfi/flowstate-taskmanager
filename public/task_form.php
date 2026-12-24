<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Core\Helpers;
use App\Core\Session;
use App\Repositories\MetaRepository;
use App\Repositories\TaskRepository;

$metaRepo = new MetaRepository();
$taskRepo = new TaskRepository(null, $metaRepo);

$categories = $metaRepo->getAllCategories();
$priorities = $metaRepo->getAllPriorities();
$statuses = $metaRepo->getAllStatuses();
$tags = $metaRepo->getAllTags();

$taskId = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : 0);
$isEdit = $taskId > 0;
$existingTask = $isEdit ? $taskRepo->findById($taskId) : null;

if ($isEdit && $existingTask === null) {
    Session::setFlash('error', 'The requested task could not be found.');
    Helpers::redirect('index.php');
}

$defaultCategoryId = isset($categories[0]) ? $categories[0]->getId() : 0;
$defaultPriorityId = isset($priorities[1]) ? $priorities[1]->getId() : (isset($priorities[0]) ? $priorities[0]->getId() : 0);
$defaultStatusId = isset($statuses[0]) ? $statuses[0]->getId() : 0;

// Default form state (populated from existing task when editing)
$formData = [
    'title' => $existingTask?->getTitle() ?? '',
    'description' => $existingTask?->getDescription() ?? '',
    'category_id' => $existingTask?->getCategoryId() ?? $defaultCategoryId,
    'priority_id' => $existingTask?->getPriorityId() ?? $defaultPriorityId,
    'status_id' => $existingTask?->getStatusId() ?? $defaultStatusId,
    'due_date' => $existingTask?->getDueDate() ?? '',
    'completion_pct' => $existingTask?->getCompletionPct() ?? 0,
    'is_archived' => $existingTask?->isArchived() ?? false,
    'tag_ids' => $existingTask?->getTagIds() ?? [],
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Session::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security token mismatch. Please resubmit the form.';
    }

    $formData['title'] = trim((string) ($_POST['title'] ?? ''));
    $formData['description'] = trim((string) ($_POST['description'] ?? ''));
    $formData['category_id'] = (int) ($_POST['category_id'] ?? 0);
    $formData['priority_id'] = (int) ($_POST['priority_id'] ?? 0);
    $formData['status_id'] = (int) ($_POST['status_id'] ?? 0);
    $formData['due_date'] = trim((string) ($_POST['due_date'] ?? ''));
    $formData['completion_pct'] = (int) ($_POST['completion_pct'] ?? 0);
    $formData['is_archived'] = isset($_POST['is_archived']) && $_POST['is_archived'] === '1';

    $rawTags = $_POST['tag_ids'] ?? [];
    $formData['tag_ids'] = is_array($rawTags)
        ? array_values(array_unique(array_filter(array_map('intval', $rawTags), static fn (int $id): bool => $id > 0)))
        : [];

    // Server-side validation
    if ($formData['title'] === '') {
        $errors[] = 'Task title is required.';
    } elseif (mb_strlen($formData['title']) > 160) {
        $errors[] = 'Task title must not exceed 160 characters.';
    }

    if (mb_strlen($formData['description']) > 3000) {
        $errors[] = 'Description must not exceed 3,000 characters.';
    }

    if ($metaRepo->getCategoryById($formData['category_id']) === null) {
        $errors[] = 'Please select a valid category.';
    }

    if ($metaRepo->getPriorityById($formData['priority_id']) === null) {
        $errors[] = 'Please select a valid priority.';
    }

    if ($metaRepo->getStatusById($formData['status_id']) === null) {
        $errors[] = 'Please select a valid status.';
    }

    if ($formData['due_date'] !== '' && !Helpers::isValidDate($formData['due_date'])) {
        $errors[] = 'Due date must be a valid date (YYYY-MM-DD).';
    }

    if ($formData['completion_pct'] < 0 || $formData['completion_pct'] > 100) {
        $errors[] = 'Completion percentage must be between 0 and 100.';
    }

    if ($errors === []) {
        if ($isEdit) {
            $taskRepo->update($taskId, $formData, $formData['tag_ids']);
            Session::logActivity('Edit', "Updated task \"{$formData['title']}\"");
            Session::setFlash('success', "Task \"{$formData['title']}\" updated successfully.");
        } else {
            $taskRepo->create($formData, $formData['tag_ids']);
            Session::logActivity('Create', "Created task \"{$formData['title']}\"");
            Session::setFlash('success', "Task \"{$formData['title']}\" created successfully.");
        }

        Helpers::redirect('index.php');
    }
}

$pageTitle = $isEdit ? 'Edit Task' : 'New Task';
$activeNav = $isEdit ? 'dashboard' : 'new_task';
require APP_ROOT . '/templates/header.php';
?>

<section class="page-header">
    <div>
        <span class="page-eyebrow"><?= $isEdit ? "Editing Task #{$taskId}" : 'New Entry' ?></span>
        <h1 class="page-title"><?= $isEdit ? 'Edit Task' : 'Create New Task' ?></h1>
        <p class="page-subtitle">
            <?= $isEdit
                ? 'Update task details, progress, due date, or assigned tags.'
                : 'Add a personal task with category, priority, deadline, and multi-select tags.' ?>
        </p>
    </div>
    <div class="page-actions">
        <a href="index.php" class="btn btn-secondary btn-sm">&larr; Task Board</a>
    </div>
</section>

<?php if ($errors !== []): ?>
    <div class="form-errors" role="alert">
        <h2>Please fix the following errors:</h2>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= Helpers::e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="<?= $isEdit ? 'form-layout' : '' ?>">
    <form method="post" action="task_form.php<?= $isEdit ? '?id=' . $taskId : '' ?>" class="panel" novalidate>
        <input type="hidden" name="csrf_token" value="<?= Helpers::e(Session::getCsrfToken()) ?>">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= $taskId ?>">
        <?php endif; ?>

        <fieldset class="form-fieldset">
            <legend>Task Details</legend>

            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="title" class="form-label">
                    Task Title <span class="required-star" aria-hidden="true">*</span>
                </label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    class="form-control"
                    maxlength="160"
                    required
                    placeholder="e.g., Prepare for Point Mechanics midterm"
                    value="<?= Helpers::e($formData['title']) ?>"
                >
            </div>

            <div class="form-group">
                <label for="description" class="form-label">Description</label>
                <textarea
                    id="description"
                    name="description"
                    class="form-control"
                    rows="4"
                    maxlength="3000"
                    placeholder="Add study chapters, deliverable notes, or subtasks..."
                ><?= Helpers::e($formData['description']) ?></textarea>
            </div>
        </fieldset>

        <fieldset class="form-fieldset">
            <legend>Classification &amp; Schedule</legend>

            <div class="form-grid-3" style="margin-bottom: 1rem;">
                <div class="form-group">
                    <label for="category_id" class="form-label">
                        Category <span class="required-star" aria-hidden="true">*</span>
                    </label>
                    <select id="category_id" name="category_id" class="form-select" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= $category->getId() ?>"
                                <?= $formData['category_id'] === $category->getId() ? 'selected' : '' ?>
                            >
                                <?= Helpers::e($category->getName()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="priority_id" class="form-label">
                        Priority <span class="required-star" aria-hidden="true">*</span>
                    </label>
                    <select id="priority_id" name="priority_id" class="form-select" required>
                        <option value="">Select Priority</option>
                        <?php foreach ($priorities as $priority): ?>
                            <option
                                value="<?= $priority->getId() ?>"
                                <?= $formData['priority_id'] === $priority->getId() ? 'selected' : '' ?>
                            >
                                <?= Helpers::e($priority->getName()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="status_id" class="form-label">
                        Status <span class="required-star" aria-hidden="true">*</span>
                    </label>
                    <select id="status_id" name="status_id" class="form-select" required>
                        <option value="">Select Status</option>
                        <?php foreach ($statuses as $status): ?>
                            <option
                                value="<?= $status->getId() ?>"
                                data-slug="<?= Helpers::e($status->getSlug()) ?>"
                                <?= $formData['status_id'] === $status->getId() ? 'selected' : '' ?>
                            >
                                <?= Helpers::e($status->getName()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="due_date" class="form-label">Due Date (optional)</label>
                    <input
                        type="date"
                        id="due_date"
                        name="due_date"
                        class="form-control"
                        value="<?= Helpers::e($formData['due_date']) ?>"
                    >
                    <span class="form-hint">Leave blank for open-ended tasks without a deadline.</span>
                </div>

                <div class="form-group">
                    <label for="completion_pct" class="form-label">Completion Progress</label>
                    <div class="range-row">
                        <input
                            type="range"
                            id="completion_pct"
                            name="completion_pct"
                            min="0"
                            max="100"
                            step="5"
                            value="<?= (int) $formData['completion_pct'] ?>"
                        >
                        <output id="completion_pct_output" class="range-value" for="completion_pct">
                            <?= (int) $formData['completion_pct'] ?>%
                        </output>
                    </div>
                    <span class="form-hint">Automatically set to 100% when status is Completed.</span>
                </div>
            </div>
        </fieldset>

        <fieldset class="form-fieldset">
            <legend>Tags</legend>
            <?php if ($tags !== []): ?>
                <div class="tag-checkbox-grid">
                    <?php foreach ($tags as $tag): ?>
                        <?php $checked = in_array($tag->getId(), $formData['tag_ids'], true); ?>
                        <label class="tag-checkbox" style="--tag-color: <?= Helpers::e($tag->getColor()) ?>;">
                            <input
                                type="checkbox"
                                name="tag_ids[]"
                                value="<?= $tag->getId() ?>"
                                <?= $checked ? 'checked' : '' ?>
                            >
                            <span class="tag-dot" aria-hidden="true"></span>
                            <span>#<?= Helpers::e($tag->getName()) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="form-hint" style="margin-top: 0.65rem;">
                    Select any combination of tags, or <a href="manage_meta.php">manage tags &amp; categories</a>.
                </p>
            <?php else: ?>
                <p class="form-hint">No tags defined yet. <a href="manage_meta.php">Create tags here</a>.</p>
            <?php endif; ?>
        </fieldset>

        <?php if ($isEdit): ?>
            <div style="margin-bottom: 1rem;">
                <label class="checkbox-inline">
                    <input type="checkbox" name="is_archived" value="1" <?= $formData['is_archived'] ? 'checked' : '' ?>>
                    <span>Archive this task (hides it from the default active view)</span>
                </label>
            </div>
        <?php endif; ?>

        <div class="form-footer-actions">
            <a href="index.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">
                <?= $isEdit ? 'Save Changes' : 'Create Task' ?>
            </button>
        </div>
    </form>

    <?php if ($isEdit && $existingTask !== null): ?>
        <aside class="panel" aria-label="Task metadata">
            <div class="panel-header">
                <h2 class="panel-title">Task Info</h2>
            </div>
            <ul class="meta-info-list">
                <li>
                    <span class="text-muted">Task ID</span>
                    <strong>#<?= $existingTask->getId() ?></strong>
                </li>
                <li>
                    <span>Created</span>
                    <strong><?= Helpers::e(Helpers::formatDateTime($existingTask->getCreatedAt())) ?></strong>
                </li>
                <li>
                    <span>Last Modified</span>
                    <strong><?= Helpers::e(Helpers::formatDateTime($existingTask->getUpdatedAt())) ?></strong>
                </li>
                <li>
                    <span>Completed</span>
                    <strong><?= Helpers::e(Helpers::formatDateTime($existingTask->getCompletedAt())) ?></strong>
                </li>
                <li>
                    <span>Archive State</span>
                    <strong><?= $existingTask->isArchived() ? 'Archived' : 'Active' ?></strong>
                </li>
            </ul>

            <div style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--hairline);">
                <form
                    method="post"
                    action="task_action.php"
                    data-confirm="Permanently delete this task? This cannot be undone."
                >
                    <input type="hidden" name="csrf_token" value="<?= Helpers::e(Session::getCsrfToken()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="task_id" value="<?= $existingTask->getId() ?>">
                    <button type="submit" class="btn btn-danger-outline btn-sm" style="width: 100%;">
                        Delete Task Permanently
                    </button>
                </form>
            </div>
        </aside>
    <?php endif; ?>
</div>

<?php require APP_ROOT . '/templates/footer.php'; ?>
