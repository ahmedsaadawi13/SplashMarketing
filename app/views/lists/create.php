// FILE: /app/views/lists/create.php
<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<h1>Create List</h1>
<form method="POST" action="/lists/create" class="form">
    <?php echo CSRFToken::field(); ?>
    <div class="form-group">
        <label for="name">List Name *</label>
        <input type="text" id="name" name="name" required class="form-control">
    </div>
    <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description" class="form-control" rows="3"></textarea>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Create List</button>
        <a href="/lists" class="btn">Cancel</a>
    </div>
</form>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
