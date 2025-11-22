// FILE: /app/views/contacts/import.php
<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h1>Import Contacts from CSV</h1>

<div class="import-instructions">
    <h3>CSV Format Requirements:</h3>
    <ul>
        <li>First row must contain column headers</li>
        <li>Required column: <strong>email</strong></li>
        <li>Optional columns: first_name, last_name, phone</li>
        <li>Any additional columns will be stored as custom metadata</li>
    </ul>
</div>

<form method="POST" action="/contacts/import" enctype="multipart/form-data" class="form">
    <?php echo CSRFToken::field(); ?>

    <div class="form-group">
        <label for="csv_file">CSV File *</label>
        <input type="file" id="csv_file" name="csv_file" accept=".csv" required class="form-control">
    </div>

    <div class="form-group">
        <label for="list_id">Add to List (Optional)</label>
        <select id="list_id" name="list_id" class="form-control">
            <option value="">-- Select List --</option>
            <?php foreach ($lists as $list): ?>
            <option value="<?php echo $list['id']; ?>"><?php echo htmlspecialchars($list['name'], ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Import Contacts</button>
        <a href="/contacts" class="btn">Cancel</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
