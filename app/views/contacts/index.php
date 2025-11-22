// FILE: /app/views/contacts/index.php
<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="page-header">
    <h1>Contacts</h1>
    <div class="page-actions">
        <a href="/contacts/import" class="btn">Import CSV</a>
        <a href="/contacts/export" class="btn">Export CSV</a>
        <a href="/contacts/create" class="btn btn-primary">Add Contact</a>
    </div>
</div>

<?php if (!empty($contacts)): ?>
<table class="table">
    <thead>
        <tr>
            <th>Email</th>
            <th>Name</th>
            <th>Phone</th>
            <th>Status</th>
            <th>Subscribed</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($contacts as $contact): ?>
        <tr>
            <td><?php echo htmlspecialchars($contact['email'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars($contact['first_name'] . ' ' . $contact['last_name'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars($contact['phone'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
            <td><span class="badge badge-<?php echo $contact['status']; ?>"><?php echo ucfirst($contact['status']); ?></span></td>
            <td><?php echo date('M d, Y', strtotime($contact['subscribed_at'])); ?></td>
            <td>
                <a href="/contacts/edit/<?php echo $contact['id']; ?>" class="btn btn-sm">Edit</a>
                <a href="/contacts/delete/<?php echo $contact['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this contact?')">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php else: ?>
<p>No contacts found. <a href="/contacts/create">Add your first contact</a></p>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
