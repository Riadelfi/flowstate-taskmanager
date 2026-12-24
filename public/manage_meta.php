<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Core\Helpers;
use App\Core\Session;
use App\Repositories\MetaRepository;

$metaRepo = new MetaRepository();

$editCatId = isset($_GET['edit_category']) ? (int) $_GET['edit_category'] : 0;
$editTagId = isset($_GET['edit_tag']) ? (int) $_GET['edit_tag'] : 0;

$editingCategory = $editCatId > 0 ? $metaRepo->getCategoryById($editCatId) : null;
$editingTag = $editTagId > 0 ? $metaRepo->getTagById($editTagId) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Session::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        Session::setFlash('error', 'Invalid security token. Please try again.');
        Helpers::redirect('manage_meta.php');
    }

    $entity = (string) ($_POST['entity'] ?? '');
    $action = (string) ($_POST['action'] ?? '');

    if ($entity === 'category') {
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $color = strtoupper(trim((string) ($_POST['color'] ?? '#6366F1')));
            $description = trim((string) ($_POST['description'] ?? ''));

            if ($name === '' || mb_strlen($name) > 60) {
                Session::setFlash('error', 'Category name must be between 1 and 60 characters.');
            } elseif (!Helpers::isValidHexColor($color)) {
                Session::setFlash('error', 'Category color must be a valid hex value (e.g., #6366F1).');
            } elseif ($metaRepo->categoryNameExists($name, $id > 0 ? $id : null)) {
                Session::setFlash('error', "A category named \"{$name}\" already exists.");
            } else {
                if ($id > 0) {
                    $metaRepo->updateCategory($id, $name, $color, $description);
                    Session::logActivity('Category', "Updated category \"{$name}\"");
                    Session::setFlash('success', "Category \"{$name}\" updated.");
                } else {
                    $metaRepo->createCategory($name, $color, $description);
                    Session::logActivity('Category', "Created category \"{$name}\"");
                    Session::setFlash('success', "Category \"{$name}\" created.");
                }
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $result = $metaRepo->deleteCategory($id);
            Session::setFlash($result['ok'] ? 'success' : 'error', $result['message']);
        }
    } elseif ($entity === 'tag') {
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $color = strtoupper(trim((string) ($_POST['color'] ?? '#0EA5E9')));

            if ($name === '' || mb_strlen($name) > 40) {
                Session::setFlash('error', 'Tag name must be between 1 and 40 characters.');
            } elseif (!Helpers::isValidHexColor($color)) {
                Session::setFlash('error', 'Tag color must be a valid hex value (e.g., #0EA5E9).');
            } elseif ($metaRepo->tagNameExists($name, $id > 0 ? $id : null)) {
                Session::setFlash('error', "A tag named \"{$name}\" already exists.");
            } else {
                if ($id > 0) {
                    $metaRepo->updateTag($id, $name, $color);
                    Session::logActivity('Tag', "Updated tag \"#{$name}\"");
                    Session::setFlash('success', "Tag \"#{$name}\" updated.");
                } else {
                    $metaRepo->createTag($name, $color);
                    Session::logActivity('Tag', "Created tag \"#{$name}\"");
                    Session::setFlash('success', "Tag \"#{$name}\" created.");
                }
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($metaRepo->deleteTag($id)) {
                Session::setFlash('success', 'Tag deleted and removed from any linked tasks.');
            } else {
                Session::setFlash('error', 'Tag not found.');
            }
        }
    }

    Helpers::redirect('manage_meta.php');
}

$categories = $metaRepo->getAllCategories(true);
$tags = $metaRepo->getAllTags(true);

$pageTitle = 'Categories & Tags';
$activeNav = 'meta';
require APP_ROOT . '/templates/header.php';
?>

<section class="page-header">
    <div>
        <span class="page-eyebrow">Organization</span>
        <h1 class="page-title">Categories &amp; Tags</h1>
        <p class="page-subtitle">
            Create and customize the categories and tags you use to organize your tasks.
        </p>
    </div>
    <div class="page-actions">
        <a href="index.php" class="btn btn-secondary btn-sm">&larr; Task Board</a>
        <a href="task_form.php" class="btn btn-primary btn-sm">+ New Task</a>
    </div>
</section>

<div class="meta-split">
    <!-- Categories Panel -->
    <section class="panel" aria-labelledby="categories-heading">
        <div class="panel-header">
            <h2 id="categories-heading" class="panel-title">
                Categories (<?= count($categories) ?>)
            </h2>
        </div>

        <form method="post" action="manage_meta.php">
            <input type="hidden" name="csrf_token" value="<?= Helpers::e(Session::getCsrfToken()) ?>">
            <input type="hidden" name="entity" value="category">
            <input type="hidden" name="action" value="save">
            <?php if ($editingCategory !== null): ?>
                <input type="hidden" name="id" value="<?= $editingCategory->getId() ?>">
            <?php endif; ?>

            <div class="form-grid-2" style="margin-bottom: 0.85rem;">
                <div class="form-group">
                    <label for="cat_name" class="form-label">
                        <?= $editingCategory ? 'Edit Category Name' : 'New Category Name' ?> <span class="required-star">*</span>
                    </label>
                    <input
                        type="text"
                        id="cat_name"
                        name="name"
                        class="form-control"
                        maxlength="60"
                        required
                        placeholder="e.g., Fitness"
                        value="<?= Helpers::e($editingCategory?->getName() ?? '') ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="cat_color" class="form-label">Badge Color</label>
                    <?php $catColor = $editingCategory?->getColor() ?? '#6366F1'; ?>
                    <div class="color-input-wrap">
                        <input
                            type="color"
                            class="js-color-sync"
                            data-target="cat_color"
                            value="<?= Helpers::e($catColor) ?>"
                            aria-label="Pick category color"
                        >
                        <input
                            type="text"
                            id="cat_color"
                            name="color"
                            class="form-control"
                            maxlength="7"
                            pattern="^#[0-9A-Fa-f]{6}$"
                            value="<?= Helpers::e($catColor) ?>"
                        >
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 0.9rem;">
                <label for="cat_desc" class="form-label">Short Description</label>
                <input
                    type="text"
                    id="cat_desc"
                    name="description"
                    class="form-control"
                    maxlength="255"
                    placeholder="Optional note on what goes in this category"
                    value="<?= Helpers::e($editingCategory?->getDescription() ?? '') ?>"
                >
            </div>

            <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                <?php if ($editingCategory !== null): ?>
                    <a href="manage_meta.php" class="btn btn-secondary btn-sm">Cancel Edit</a>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary btn-sm">
                    <?= $editingCategory ? 'Update Category' : '+ Add Category' ?>
                </button>
            </div>
        </form>

        <ul class="meta-list">
            <?php foreach ($categories as $cat): ?>
                <li class="meta-item">
                    <div class="meta-item-main">
                        <span class="color-swatch" style="background: <?= Helpers::e($cat->getColor()) ?>;" aria-hidden="true"></span>
                        <div>
                            <div class="meta-item-title">
                                <?= Helpers::e($cat->getName()) ?>
                                <span class="badge badge-soft" style="margin-left: 0.35rem;">
                                    <?= $cat->getTaskCount() ?> task<?= $cat->getTaskCount() === 1 ? '' : 's' ?>
                                </span>
                            </div>
                            <?php if ($cat->getDescription()): ?>
                                <div class="meta-item-desc"><?= Helpers::e($cat->getDescription()) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="meta-item-actions">
                        <a href="manage_meta.php?edit_category=<?= $cat->getId() ?>" class="btn btn-secondary btn-xs">Edit</a>
                        <form
                            method="post"
                            action="manage_meta.php"
                            class="inline-action-form"
                            data-confirm="Delete category '<?= Helpers::e($cat->getName()) ?>'?"
                        >
                            <input type="hidden" name="csrf_token" value="<?= Helpers::e(Session::getCsrfToken()) ?>">
                            <input type="hidden" name="entity" value="category">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $cat->getId() ?>">
                            <button type="submit" class="btn btn-danger-outline btn-xs">Delete</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <!-- Tags Panel -->
    <section class="panel" aria-labelledby="tags-heading">
        <div class="panel-header">
            <h2 id="tags-heading" class="panel-title">
                Tags (<?= count($tags) ?>)
            </h2>
        </div>

        <form method="post" action="manage_meta.php">
            <input type="hidden" name="csrf_token" value="<?= Helpers::e(Session::getCsrfToken()) ?>">
            <input type="hidden" name="entity" value="tag">
            <input type="hidden" name="action" value="save">
            <?php if ($editingTag !== null): ?>
                <input type="hidden" name="id" value="<?= $editingTag->getId() ?>">
            <?php endif; ?>

            <div class="form-grid-2" style="margin-bottom: 0.9rem;">
                <div class="form-group">
                    <label for="tag_name" class="form-label">
                        <?= $editingTag ? 'Edit Tag Name' : 'New Tag Name' ?> <span class="required-star">*</span>
                    </label>
                    <input
                        type="text"
                        id="tag_name"
                        name="name"
                        class="form-control"
                        maxlength="40"
                        required
                        placeholder="e.g., Group Project"
                        value="<?= Helpers::e($editingTag?->getName() ?? '') ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="tag_color" class="form-label">Tag Color</label>
                    <?php $tagColor = $editingTag?->getColor() ?? '#0EA5E9'; ?>
                    <div class="color-input-wrap">
                        <input
                            type="color"
                            class="js-color-sync"
                            data-target="tag_color"
                            value="<?= Helpers::e($tagColor) ?>"
                            aria-label="Pick tag color"
                        >
                        <input
                            type="text"
                            id="tag_color"
                            name="color"
                            class="form-control"
                            maxlength="7"
                            pattern="^#[0-9A-Fa-f]{6}$"
                            value="<?= Helpers::e($tagColor) ?>"
                        >
                    </div>
                </div>
            </div>

            <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                <?php if ($editingTag !== null): ?>
                    <a href="manage_meta.php" class="btn btn-secondary btn-sm">Cancel Edit</a>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary btn-sm">
                    <?= $editingTag ? 'Update Tag' : '+ Add Tag' ?>
                </button>
            </div>
        </form>

        <ul class="meta-list">
            <?php foreach ($tags as $tag): ?>
                <li class="meta-item">
                    <div class="meta-item-main">
                        <span class="color-swatch" style="background: <?= Helpers::e($tag->getColor()) ?>;" aria-hidden="true"></span>
                        <div>
                            <div class="meta-item-title">
                                #<?= Helpers::e($tag->getName()) ?>
                                <span class="badge badge-soft" style="margin-left: 0.35rem;">
                                    <?= $tag->getTaskCount() ?> linked
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="meta-item-actions">
                        <a href="index.php?tag_id=<?= $tag->getId() ?>" class="btn btn-ghost btn-xs">Filter</a>
                        <a href="manage_meta.php?edit_tag=<?= $tag->getId() ?>" class="btn btn-secondary btn-xs">Edit</a>
                        <form
                            method="post"
                            action="manage_meta.php"
                            class="inline-action-form"
                            data-confirm="Delete tag '#<?= Helpers::e($tag->getName()) ?>'? It will be unlinked from all tasks."
                        >
                            <input type="hidden" name="csrf_token" value="<?= Helpers::e(Session::getCsrfToken()) ?>">
                            <input type="hidden" name="entity" value="tag">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $tag->getId() ?>">
                            <button type="submit" class="btn btn-danger-outline btn-xs">Delete</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<?php require APP_ROOT . '/templates/footer.php'; ?>
