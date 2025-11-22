// FILE: /app/views/lists/view.php
<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<div class="page-header">
    <h1><?php echo htmlspecialchars($list['name'], ENT_QUOTES, 'UTF-8'); ?></h1>
    <div class="page-actions">
        <a href="/lists/edit/<?php echo $list['id']; ?>" class="btn">Edit</a>
    </div>
</div>
<p><?php echo htmlspecialchars($list['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
<h2>Contacts (<?php echo count($contacts); ?>)</h2>
<table class="table">
    <thead><tr><th>Email</th><th>Name</th><th>Actions</th></tr></thead>
    <tbody>
        <?php foreach ($contacts as $contact): ?>
        <tr>
            <td><?php echo htmlspecialchars($contact['email'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars($contact['first_name'] . ' ' . $contact['last_name'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><a href="/lists/remove-contact/<?php echo $list['id']; ?>/<?php echo $contact['id']; ?>" class="btn btn-sm btn-danger">Remove</a></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
