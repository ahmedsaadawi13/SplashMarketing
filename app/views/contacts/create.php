// FILE: /app/views/contacts/create.php
<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h1>Add Contact</h1>

<form method="POST" action="/contacts/create" class="form">
    <?php echo CSRFToken::field(); ?>

    <div class="form-group">
        <label for="email">Email Address *</label>
        <input type="email" id="email" name="email" required class="form-control">
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="first_name">First Name</label>
            <input type="text" id="first_name" name="first_name" class="form-control">
        </div>

        <div class="form-group">
            <label for="last_name">Last Name</label>
            <input type="text" id="last_name" name="last_name" class="form-control">
        </div>
    </div>

    <div class="form-group">
        <label for="phone">Phone</label>
        <input type="text" id="phone" name="phone" class="form-control">
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Add Contact</button>
        <a href="/contacts" class="btn">Cancel</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
