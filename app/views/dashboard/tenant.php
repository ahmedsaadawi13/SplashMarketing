// FILE: /app/views/dashboard/tenant.php
<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h1>Dashboard</h1>

<div class="stats-grid">
    <div class="stat-card">
        <h3>Total Contacts</h3>
        <p class="stat-number"><?php echo number_format($total_contacts); ?></p>
        <small><?php echo number_format($new_contacts_this_month); ?> new this month</small>
    </div>

    <div class="stat-card">
        <h3>Active Contacts</h3>
        <p class="stat-number"><?php echo number_format($active_contacts); ?></p>
    </div>

    <div class="stat-card">
        <h3>Mailing Lists</h3>
        <p class="stat-number"><?php echo number_format($total_lists); ?></p>
    </div>

    <div class="stat-card">
        <h3>Campaigns</h3>
        <p class="stat-number"><?php echo number_format($total_campaigns); ?></p>
        <small><?php echo number_format($sent_campaigns_this_month); ?> sent this month</small>
    </div>
</div>

<div class="dashboard-section">
    <h2>Subscription Usage</h2>
    <div class="usage-info">
        <p><strong>Plan:</strong> <?php echo htmlspecialchars($plan['name'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></p>
        <p><strong>Status:</strong> <span class="badge badge-<?php echo $subscription['status'] ?? 'inactive'; ?>"><?php echo ucfirst($subscription['status'] ?? 'N/A'); ?></span></p>

        <div class="usage-bar">
            <label>Contacts: <?php echo $subscription['contacts_count']; ?> / <?php echo $plan['max_contacts']; ?></label>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo min(100, ($subscription['contacts_count'] / $plan['max_contacts']) * 100); ?>%"></div>
            </div>
        </div>

        <div class="usage-bar">
            <label>Emails Sent This Month: <?php echo $subscription['emails_sent_this_month']; ?> / <?php echo $plan['max_sends_per_month']; ?></label>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo min(100, ($subscription['emails_sent_this_month'] / $plan['max_sends_per_month']) * 100); ?>%"></div>
            </div>
        </div>
    </div>
</div>

<div class="dashboard-section">
    <h2>Top Performing Campaigns</h2>
    <?php if (!empty($top_campaigns)): ?>
    <table class="table">
        <thead>
            <tr>
                <th>Campaign</th>
                <th>Type</th>
                <th>Recipients</th>
                <th>Opens</th>
                <th>Clicks</th>
                <th>Sent At</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($top_campaigns as $campaign): ?>
            <tr>
                <td><?php echo htmlspecialchars($campaign['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo ucfirst($campaign['type']); ?></td>
                <td><?php echo number_format($campaign['total_recipients']); ?></td>
                <td><?php echo number_format($campaign['open_count']); ?></td>
                <td><?php echo number_format($campaign['click_count']); ?></td>
                <td><?php echo date('M d, Y', strtotime($campaign['sent_at'])); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>No campaigns sent yet.</p>
    <?php endif; ?>
</div>

<div class="dashboard-section">
    <h2>Recent Activity</h2>
    <?php if (!empty($recent_activity)): ?>
    <ul class="activity-list">
        <?php foreach ($recent_activity as $activity): ?>
        <li>
            <strong><?php echo htmlspecialchars($activity['user_email'] ?? 'System', ENT_QUOTES, 'UTF-8'); ?></strong>
            <?php echo htmlspecialchars($activity['action'], ENT_QUOTES, 'UTF-8'); ?>
            <?php if ($activity['description']): ?>
            - <?php echo htmlspecialchars($activity['description'], ENT_QUOTES, 'UTF-8'); ?>
            <?php endif; ?>
            <small>(<?php echo date('M d, Y H:i', strtotime($activity['created_at'])); ?>)</small>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php else: ?>
    <p>No recent activity.</p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
