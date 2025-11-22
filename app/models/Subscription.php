// FILE: /app/models/Subscription.php
<?php

class Subscription extends Model {
    protected $table = 'subscriptions';

    public function getByTenant($tenantId) {
        $sql = "SELECT s.*, p.name as plan_name, p.slug as plan_slug
                FROM subscriptions s
                JOIN subscription_plans p ON s.plan_id = p.id
                WHERE s.tenant_id = :tenant_id
                ORDER BY s.created_at DESC
                LIMIT 1";

        $stmt = $this->query($sql, ['tenant_id' => $tenantId]);
        return $stmt->fetch();
    }

    public function createSubscription($tenantId, $planId, $billingCycle = 'monthly', $trialDays = 14) {
        $now = new DateTime('now', new DateTimeZone('UTC'));
        $trialEnd = clone $now;
        $trialEnd->modify("+{$trialDays} days");

        $periodStart = clone $now;
        $periodEnd = clone $now;

        if ($billingCycle === 'monthly') {
            $periodEnd->modify('+1 month');
        } else {
            $periodEnd->modify('+1 year');
        }

        $data = [
            'tenant_id' => $tenantId,
            'plan_id' => $planId,
            'status' => 'trialing',
            'billing_cycle' => $billingCycle,
            'trial_ends_at' => $trialEnd->format('Y-m-d H:i:s'),
            'current_period_start' => $periodStart->format('Y-m-d H:i:s'),
            'current_period_end' => $periodEnd->format('Y-m-d H:i:s'),
        ];

        return $this->create($data);
    }

    public function updateStatus($subscriptionId, $status) {
        return $this->update($subscriptionId, ['status' => $status]);
    }

    public function resetMonthlyCounters($tenantId) {
        $sql = "UPDATE subscriptions
                SET emails_sent_this_month = 0, sms_sent_this_month = 0
                WHERE tenant_id = :tenant_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['tenant_id' => $tenantId]);
    }

    public function getActiveSubscriptionsCount() {
        return $this->count(['status' => 'active']);
    }

    public function getAllWithDetails() {
        $sql = "SELECT s.*, t.name as tenant_name, t.email as tenant_email, p.name as plan_name
                FROM subscriptions s
                JOIN tenants t ON s.tenant_id = t.id
                JOIN subscription_plans p ON s.plan_id = p.id
                ORDER BY s.created_at DESC";

        $stmt = $this->query($sql);
        return $stmt->fetchAll();
    }
}
