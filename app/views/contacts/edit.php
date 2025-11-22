// FILE: /app/views/contacts/edit.php
<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h1>Edit Contact</h1>

<form method="POST" action="/contacts/edit/<?php echo $contact['id']; ?>" class="form">
    <?php echo CSRFToken::field(); ?>

    <div class="form-group">
        <label for="email">Email Address (Read-only)</label>
        <input type="email" id="email" value="<?php echo htmlspecialchars($contact['email'], ENT_QUOTES, 'UTF-8'); ?>" disabled class="form-control">
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="first_name">First Name</label>
            <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($contact['first_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="form-control">
        </div>

        <div class="form-group">
            <label for="last_name">Last Name</label>
            <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($contact['last_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="form-control">
        </div>
    </div>

    <div class="form-group">
        <label for="phone">Phone</label>
        <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($contact['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="form-control">
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Update Contact</button>
        <a href="/contacts" class="btn">Cancel</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
