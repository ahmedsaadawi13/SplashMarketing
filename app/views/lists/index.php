// FILE: /app/views/lists/index.php
<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="page-header">
    <h1>Mailing Lists</h1>
    <div class="page-actions">
        <a href="/lists/create" class="btn btn-primary">Create List</a>
    </div>
</div>

<?php if (!empty($lists)): ?>
<table class="table">
    <thead>
        <tr>
            <th>Name</th>
            <th>Description</th>
            <th>Contacts</th>
            <th>Created</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($lists as $list): ?>
        <tr>
            <td><?php echo htmlspecialchars($list['name'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars($list['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo number_format($list['contact_count'] ?? 0); ?></td>
            <td><?php echo date('M d, Y', strtotime($list['created_at'])); ?></td>
            <td>
                <a href="/lists/view/<?php echo $list['id']; ?>" class="btn btn-sm">View</a>
                <a href="/lists/edit/<?php echo $list['id']; ?>" class="btn btn-sm">Edit</a>
                <a href="/lists/delete/<?php echo $list['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this list?')">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php else: ?>
<p>No lists found. <a href="/lists/create">Create your first list</a></p>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
