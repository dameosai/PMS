<?php
$page_title = 'Dashboard';
require __DIR__ . '/assets/php/header.php';

$recent = [];
try {
    $recent = pms_db()->query('SELECT id, name, owner_user_id, status, due_date, created_at FROM pms_projects ORDER BY id DESC LIMIT 10')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $recent = [];
}
?>
<div class="portal-header">
    <div>
        <span class="portal-eyebrow">Project Management System</span>
        <h1>PMS Dashboard</h1>
        <p class="portal-sub">Live projects, tasks, milestones, and team members from the PMS database.</p>
    </div>
    <a href="projects" class="portal-btn portal-btn-primary">Manage Projects</a>
</div>

<div class="portal-stats">
    <div class="portal-stat-card"><div class="portal-stat-label">Projects</div><div class="portal-stat-value"><?php echo number_format(pms_count('pms_projects')); ?></div></div>
    <div class="portal-stat-card"><div class="portal-stat-label">Active Projects</div><div class="portal-stat-value"><?php echo number_format(pms_count('pms_projects', "status = 'active'")); ?></div></div>
    <div class="portal-stat-card"><div class="portal-stat-label">Tasks</div><div class="portal-stat-value"><?php echo number_format(pms_count('pms_tasks')); ?></div></div>
    <div class="portal-stat-card"><div class="portal-stat-label">Milestones</div><div class="portal-stat-value"><?php echo number_format(pms_count('pms_milestones')); ?></div></div>
</div>

<div class="portal-card">
    <h2>Recent Projects</h2>
    <?php if (empty($recent)): ?>
        <p class="portal-sub">No projects found.</p>
    <?php else: ?>
        <table class="portal-table">
            <thead><tr><th>Project</th><th>Owner</th><th>Status</th><th>Due Date</th></tr></thead>
            <tbody>
                <?php foreach ($recent as $p): ?>
                <tr>
                    <td><strong><?php echo h((string) $p['name']); ?></strong></td>
                    <td><?php echo h((string) $p['owner_user_id']); ?></td>
                    <td><span class="portal-badge"><?php echo h((string) $p['status']); ?></span></td>
                    <td><?php echo h((string) ($p['due_date'] ?? '—')); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/assets/php/footer.php'; ?>
