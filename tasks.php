<?php
require_once __DIR__ . '/assets/helper/helper.php';
$current_user = pms_require_access();
$db = pms_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
        pms_flash('error', 'Security token check failed.');
        header('Location: tasks', true, 303);
        exit;
    }
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'create') {
        $pid      = (int) ($_POST['project_id'] ?? 0);
        $title    = trim((string) ($_POST['title'] ?? ''));
        $priority = in_array($_POST['priority'] ?? '', ['low', 'medium', 'high', 'urgent'], true) ? $_POST['priority'] : 'medium';
        $due      = trim((string) ($_POST['due_date'] ?? '')) ?: null;
        if ($pid <= 0 || $title === '') {
            pms_flash('error', 'Project and task title are required.');
        } else {
            try {
                $db->prepare('INSERT INTO pms_tasks (project_id, title, created_by, status, priority, due_date) VALUES (?, ?, ?, "todo", ?, ?)')->execute([$pid, $title, (string) $current_user['id'], $priority, $due]);
                pms_flash('success', 'Task created.');
            } catch (Throwable $e) {
                pms_flash('error', 'Failed to create task.');
            }
        }
    } elseif ($action === 'status') {
        $id = (int) ($_POST['id'] ?? 0);
        $st = (string) ($_POST['status'] ?? '');
        if ($id > 0 && in_array($st, ['todo', 'in_progress', 'blocked', 'done', 'cancelled'], true)) {
            try {
                $db->prepare('UPDATE pms_tasks SET status = ? WHERE id = ?')->execute([$st, $id]);
                pms_flash('success', 'Task status updated.');
            } catch (Throwable $e) {
                pms_flash('error', 'Failed to update task.');
            }
        }
    }
    header('Location: tasks', true, 303);
    exit;
}

$page_title = 'Tasks';
require __DIR__ . '/assets/php/header.php';

$projects = [];
$tasks    = [];
try {
    $projects = $db->query('SELECT id, name FROM pms_projects ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $tasks    = $db->query('SELECT t.*, p.name AS project_name FROM pms_tasks t LEFT JOIN pms_projects p ON p.id = t.project_id ORDER BY t.id DESC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $projects = $tasks = [];
}
$pag  = dameos_paginate_items($tasks, 'page', 10);
$csrf = generate_csrf_token();
?>
<div class="portal-header"><div><span class="portal-eyebrow">PMS</span><h1>Tasks</h1></div></div>

<div class="portal-card">
    <h2>Add Task</h2>
    <form method="post" class="portal-form-grid">
        <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
        <input type="hidden" name="action" value="create">
        <div class="portal-field"><label>Project *</label><select name="project_id" required><option value="">Select project</option><?php foreach ($projects as $pr): ?><option value="<?php echo (int) $pr['id']; ?>"><?php echo h((string) $pr['name']); ?></option><?php endforeach; ?></select></div>
        <div class="portal-field"><label>Task Title *</label><input type="text" name="title" required></div>
        <div class="portal-field"><label>Priority</label><select name="priority"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
        <div class="portal-field"><label>Due Date</label><input type="date" name="due_date"></div>
        <div><button type="submit" class="portal-btn portal-btn-primary">Add Task</button></div>
    </form>
</div>

<div class="portal-card">
    <h2>All Tasks</h2>
    <?php if (empty($pag['items'])): ?>
        <p class="portal-sub">No tasks found.</p>
    <?php else: ?>
        <table class="portal-table">
            <thead><tr><th>Task</th><th>Project</th><th>Priority</th><th>Due</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($pag['items'] as $t): ?>
                <tr>
                    <td><strong><?php echo h((string) $t['title']); ?></strong></td>
                    <td><?php echo h((string) ($t['project_name'] ?? '—')); ?></td>
                    <td><span class="portal-badge"><?php echo h((string) $t['priority']); ?></span></td>
                    <td><?php echo h((string) ($t['due_date'] ?? '—')); ?></td>
                    <td>
                        <form method="post" style="display:flex;gap:6px;align-items:center;">
                            <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="id" value="<?php echo (int) $t['id']; ?>">
                            <select name="status" style="padding:6px 10px;border-radius:8px;border:1px solid #e2e8f0;">
                                <?php foreach (['todo', 'in_progress', 'blocked', 'done', 'cancelled'] as $st): ?>
                                    <option value="<?php echo h($st); ?>" <?php echo $t['status'] === $st ? 'selected' : ''; ?>><?php echo h(str_replace('_', ' ', ucfirst($st))); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="portal-btn portal-btn-primary">Save</button>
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
