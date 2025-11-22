// FILE: /app/views/dashboard/platform.php
<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h1>Platform Dashboard</h1>

<div class="stats-grid">
    <div class="stat-card">
        <h3>Active Tenants</h3>
        <p class="stat-number"><?php echo number_format($active_tenants); ?></p>
    </div>

    <div class="stat-card">
        <h3>Suspended Tenants</h3>
        <p class="stat-number"><?php echo number_format($suspended_tenants); ?></p>
    </div>

    <div class="stat-card">
        <h3>Active Subscriptions</h3>
        <p class="stat-number"><?php echo number_format($active_subscriptions); ?></p>
    </div>
</div>

<div class="dashboard-section">
    <h2>All Subscriptions</h2>
    <table class="table">
        <thead>
            <tr>
                <th>Tenant</th>
                <th>Plan</th>
                <th>Status</th>
                <th>Contacts</th>
                <th>Emails Sent</th>
                <th>Period End</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($subscriptions as $subscription): ?>
            <tr>
                <td><?php echo htmlspecialchars($subscription['tenant_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($subscription['plan_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><span class="badge badge-<?php echo $subscription['status']; ?>"><?php echo ucfirst($subscription['status']); ?></span></td>
                <td><?php echo number_format($subscription['contacts_count']); ?></td>
                <td><?php echo number_format($subscription['emails_sent_this_month']); ?></td>
                <td><?php echo date('M d, Y', strtotime($subscription['current_period_end'])); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="dashboard-section">
    <h2>Recent Tenants</h2>
    <table class="table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Status</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recent_tenants as $tenant): ?>
            <tr>
                <td><?php echo htmlspecialchars($tenant['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($tenant['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><span class="badge badge-<?php echo $tenant['status']; ?>"><?php echo ucfirst($tenant['status']); ?></span></td>
                <td><?php echo date('M d, Y', strtotime($tenant['created_at'])); ?></td>
                <td>
                    <a href="/tenants/view/<?php echo $tenant['id']; ?>" class="btn btn-sm">View</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
