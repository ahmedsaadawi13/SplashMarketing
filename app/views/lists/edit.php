// FILE: /app/views/lists/edit.php
<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<h1>Edit List</h1>
<form method="POST" action="/lists/edit/<?php echo $list['id']; ?>" class="form">
    <?php echo CSRFToken::field(); ?>
    <div class="form-group">
        <label for="name">List Name *</label>
        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($list['name'], ENT_QUOTES, 'UTF-8'); ?>" required class="form-control">
    </div>
    <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description" class="form-control" rows="3"><?php echo htmlspecialchars($list['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Update List</button>
        <a href="/lists" class="btn">Cancel</a>
    </div>
</form>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
