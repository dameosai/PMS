<?php
require_once __DIR__ . '/assets/helper/helper.php';
$current_user = pms_require_access();
$db = pms_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
        pms_flash('error', 'Security token check failed.');
        header('Location: milestones', true, 303);
        exit;
    }
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'create') {
        $pid  = (int) ($_POST['project_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $due  = trim((string) ($_POST['due_date'] ?? '')) ?: null;
        if ($pid <= 0 || $name === '') {
            pms_flash('error', 'Project and milestone name are required.');
        } else {
            try {
                $db->prepare('INSERT INTO pms_milestones (project_id, name, due_date, status) VALUES (?, ?, ?, "pending")')->execute([$pid, $name, $due]);
                pms_flash('success', 'Milestone created.');
            } catch (Throwable $e) {
                pms_flash('error', 'Failed to create milestone.');
            }
        }
    } elseif ($action === 'status') {
        $id = (int) ($_POST['id'] ?? 0);
        $st = (string) ($_POST['status'] ?? '');
        if ($id > 0 && in_array($st, ['pending', 'in_progress', 'completed', 'cancelled'], true)) {
            try {
                $db->prepare('UPDATE pms_milestones SET status = ? WHERE id = ?')->execute([$st, $id]);
                pms_flash('success', 'Milestone updated.');
            } catch (Throwable $e) {
                pms_flash('error', 'Failed to update milestone.');
            }
        }
    }
    header('Location: milestones', true, 303);
    exit;
}

$page_title = 'Milestones';
require __DIR__ . '/assets/php/header.php';

$projects = [];
$rows     = [];
try {
    $projects = $db->query('SELECT id, name FROM pms_projects ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $rows     = $db->query('SELECT m.*, p.name AS project_name FROM pms_milestones m LEFT JOIN pms_projects p ON p.id = m.project_id ORDER BY m.id DESC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $projects = $rows = [];
}
$pag  = dameos_paginate_items($rows, 'page', 10);
$csrf = generate_csrf_token();
?>
<div class="portal-header"><div><span class="portal-eyebrow">PMS</span><h1>Milestones</h1></div></div>

<div class="portal-card">
    <h2>Add Milestone</h2>
    <form method="post" class="portal-form-grid">
        <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
        <input type="hidden" name="action" value="create">
        <div class="portal-field"><label>Project *</label><select name="project_id" required><option value="">Select project</option><?php foreach ($projects as $pr): ?><option value="<?php echo (int) $pr['id']; ?>"><?php echo h((string) $pr['name']); ?></option><?php endforeach; ?></select></div>
        <div class="portal-field"><label>Milestone Name *</label><input type="text" name="name" required></div>
        <div class="portal-field"><label>Due Date</label><input type="date" name="due_date"></div>
        <div><button type="submit" class="portal-btn portal-btn-primary">Add Milestone</button></div>
    </form>
</div>

<div class="portal-card">
    <h2>All Milestones</h2>
    <?php if (empty($pag['items'])): ?>
        <p class="portal-sub">No milestones found.</p>
    <?php else: ?>
        <table class="portal-table">
            <thead><tr><th>Milestone</th><th>Project</th><th>Due</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($pag['items'] as $m): ?>
                <tr>
                    <td><strong><?php echo h((string) $m['name']); ?></strong></td>
                    <td><?php echo h((string) ($m['project_name'] ?? '—')); ?></td>
                    <td><?php echo h((string) ($m['due_date'] ?? '—')); ?></td>
                    <td>
                        <form method="post" style="display:flex;gap:6px;align-items:center;">
                            <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="id" value="<?php echo (int) $m['id']; ?>">
                            <select name="status" style="padding:6px 10px;border-radius:8px;border:1px solid #e2e8f0;">
                                <?php foreach (['pending', 'in_progress', 'completed', 'cancelled'] as $st): ?>
                                    <option value="<?php echo h($st); ?>" <?php echo $m['status'] === $st ? 'selected' : ''; ?>><?php echo h(str_replace('_', ' ', ucfirst($st))); ?></option>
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
