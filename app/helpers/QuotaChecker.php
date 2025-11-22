// FILE: /app/helpers/QuotaChecker.php
<?php

class QuotaChecker {
    private $tenantId;
    private $subscription;
    private $plan;

    public function __construct($tenantId) {
        $this->tenantId = $tenantId;
        $this->loadSubscription();
    }

    private function loadSubscription() {
        $db = Database::getInstance()->getConnection();

        $sql = "SELECT s.*, p.*
                FROM subscriptions s
                JOIN subscription_plans p ON s.plan_id = p.id
                WHERE s.tenant_id = :tenant_id
                AND s.status IN ('trialing', 'active')
                ORDER BY s.id DESC
                LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->execute(['tenant_id' => $this->tenantId]);
        $result = $stmt->fetch();

        if ($result) {
            $this->subscription = $result;
            $this->plan = $result;
        }
    }

    public function canAddContacts($count = 1) {
        if (!$this->subscription) {
            return ['allowed' => false, 'message' => 'No active subscription'];
        }

        if ($this->isExpired()) {
            return ['allowed' => false, 'message' => 'Subscription expired'];
        }

        $currentCount = (int)$this->subscription['contacts_count'];
        $maxContacts = (int)$this->plan['max_contacts'];

        if (($currentCount + $count) > $maxContacts) {
            return ['allowed' => false, 'message' => 'Contact limit reached. Upgrade your plan.'];
        }

        return ['allowed' => true];
    }

    public function canSendEmails($count = 1) {
        if (!$this->subscription) {
            return ['allowed' => false, 'message' => 'No active subscription'];
        }

        if ($this->isExpired()) {
            return ['allowed' => false, 'message' => 'Subscription expired'];
        }

        $currentCount = (int)$this->subscription['emails_sent_this_month'];
        $maxSends = (int)$this->plan['max_sends_per_month'];

        if (($currentCount + $count) > $maxSends) {
            return ['allowed' => false, 'message' => 'Monthly email limit reached. Upgrade your plan.'];
        }

        return ['allowed' => true];
    }

    public function canSendSMS($count = 1) {
        if (!$this->subscription) {
            return ['allowed' => false, 'message' => 'No active subscription'];
        }

        if ($this->isExpired()) {
            return ['allowed' => false, 'message' => 'Subscription expired'];
        }

        if (!$this->plan['sms_sending']) {
            return ['allowed' => false, 'message' => 'SMS sending not available in your plan'];
        }

        $currentCount = (int)$this->subscription['sms_sent_this_month'];
        $maxSends = (int)$this->plan['max_sends_per_month'];

        if (($currentCount + $count) > $maxSends) {
            return ['allowed' => false, 'message' => 'Monthly SMS limit reached. Upgrade your plan.'];
        }

        return ['allowed' => true];
    }

    public function canAddList() {
        if (!$this->subscription) {
            return ['allowed' => false, 'message' => 'No active subscription'];
        }

        $db = Database::getInstance()->getConnection();
        $sql = "SELECT COUNT(*) as count FROM lists WHERE tenant_id = :tenant_id";
        $stmt = $db->prepare($sql);
        $stmt->execute(['tenant_id' => $this->tenantId]);
        $result = $stmt->fetch();

        $currentCount = (int)$result['count'];
        $maxLists = (int)$this->plan['max_lists'];

        if ($currentCount >= $maxLists) {
            return ['allowed' => false, 'message' => 'List limit reached. Upgrade your plan.'];
        }

        return ['allowed' => true];
    }

    public function hasAPIAccess() {
        if (!$this->subscription) {
            return false;
        }

        return (bool)$this->plan['api_access'];
    }

    public function hasAdvancedReports() {
        if (!$this->subscription) {
            return false;
        }

        return (bool)$this->plan['advanced_reports'];
    }

    public function hasABTesting() {
        if (!$this->subscription) {
            return false;
        }

        return (bool)$this->plan['ab_testing'];
    }

    public function isExpired() {
        if (!$this->subscription) {
            return true;
        }

        if (in_array($this->subscription['status'], ['canceled', 'expired'])) {
            return true;
        }

        $now = new DateTime('now', new DateTimeZone('UTC'));
        $periodEnd = new DateTime($this->subscription['current_period_end'], new DateTimeZone('UTC'));

        if ($this->subscription['status'] === 'past_due' && $now > $periodEnd) {
            return true;
        }

        return false;
    }

    public function incrementContactCount($count = 1) {
        $db = Database::getInstance()->getConnection();
        $sql = "UPDATE subscriptions SET contacts_count = contacts_count + :count WHERE tenant_id = :tenant_id";
        $stmt = $db->prepare($sql);
        $stmt->execute(['count' => $count, 'tenant_id' => $this->tenantId]);
    }

    public function incrementEmailsSent($count = 1) {
        $db = Database::getInstance()->getConnection();
        $sql = "UPDATE subscriptions SET emails_sent_this_month = emails_sent_this_month + :count WHERE tenant_id = :tenant_id";
        $stmt = $db->prepare($sql);
        $stmt->execute(['count' => $count, 'tenant_id' => $this->tenantId]);
    }

    public function incrementSMSSent($count = 1) {
        $db = Database::getInstance()->getConnection();
        $sql = "UPDATE subscriptions SET sms_sent_this_month = sms_sent_this_month + :count WHERE tenant_id = :tenant_id";
        $stmt = $db->prepare($sql);
        $stmt->execute(['count' => $count, 'tenant_id' => $this->tenantId]);
    }

    public function getSubscription() {
        return $this->subscription;
    }

    public function getPlan() {
        return $this->plan;
    }
}
