<?php
require_once __DIR__ . '/assets/helper/helper.php';
$current_user = pms_require_access();
$db = pms_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
        pms_flash('error', 'Security token check failed.');
        header('Location: projects', true, 303);
        exit;
    }
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'create') {
        $name   = trim((string) ($_POST['name'] ?? ''));
        $desc   = trim((string) ($_POST['description'] ?? ''));
        $status = in_array($_POST['status'] ?? '', ['planning', 'active', 'on_hold', 'completed', 'cancelled'], true) ? $_POST['status'] : 'planning';
        $start  = trim((string) ($_POST['start_date'] ?? '')) ?: null;
        $due    = trim((string) ($_POST['due_date'] ?? '')) ?: null;
        if ($name === '') {
            pms_flash('error', 'Project name is required.');
        } else {
            try {
                $db->prepare('INSERT INTO pms_projects (name, description, owner_user_id, status, start_date, due_date) VALUES (?, ?, ?, ?, ?, ?)')->execute([$name, $desc ?: null, (string) $current_user['id'], $status, $start, $due]);
                pms_flash('success', 'Project created.');
            } catch (Throwable $e) {
                pms_flash('error', 'Failed to create project.');
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $db->prepare('DELETE FROM pms_projects WHERE id = ?')->execute([$id]);
                pms_flash('success', 'Project deleted.');
            } catch (Throwable $e) {
                pms_flash('error', 'Failed to delete project.');
            }
        }
    }
    header('Location: projects', true, 303);
    exit;
}

$page_title = 'Projects';
require __DIR__ . '/assets/php/header.php';

$all = [];
try {
    $all = $db->query('SELECT * FROM pms_projects ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $all = [];
}
$pag  = dameos_paginate_items($all, 'page', 10);
$csrf = generate_csrf_token();
?>
<div class="portal-header"><div><span class="portal-eyebrow">PMS</span><h1>Projects</h1></div></div>

<div class="portal-card">
    <h2>Create Project</h2>
    <form method="post" class="portal-form-grid">
        <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
        <input type="hidden" name="action" value="create">
        <div class="portal-field"><label>Project Name *</label><input type="text" name="name" required></div>
        <div class="portal-field"><label>Status</label><select name="status"><option value="planning">Planning</option><option value="active">Active</option><option value="on_hold">On Hold</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option></select></div>
        <div class="portal-field"><label>Start Date</label><input type="date" name="start_date"></div>
        <div class="portal-field"><label>Due Date</label><input type="date" name="due_date"></div>
        <div class="portal-field" style="grid-column:1/-1;"><label>Description</label><textarea name="description" rows="2"></textarea></div>
        <div><button type="submit" class="portal-btn portal-btn-primary">Create Project</button></div>
    </form>
</div>

<div class="portal-card">
    <h2>All Projects</h2>
    <?php if (empty($pag['items'])): ?>
        <p class="portal-sub">No projects found.</p>
    <?php else: ?>
        <table class="portal-table">
            <thead><tr><th>Name</th><th>Owner</th><th>Status</th><th>Timeline</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($pag['items'] as $p): ?>
                <tr>
                    <td><strong><?php echo h((string) $p['name']); ?></strong></td>
                    <td><?php echo h((string) $p['owner_user_id']); ?></td>
                    <td><span class="portal-badge"><?php echo h((string) $p['status']); ?></span></td>
                    <td><?php echo h((string) ($p['start_date'] ?? '—')); ?> → <?php echo h((string) ($p['due_date'] ?? '—')); ?></td>
                    <td>
                        <form method="post" onsubmit="return confirm('Delete this project and its tasks?');">
                            <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                            <button type="submit" class="portal-btn portal-btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php dameos_render_pagination($pag); ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/assets/php/footer.php'; ?>
