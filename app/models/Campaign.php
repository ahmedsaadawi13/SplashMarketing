// FILE: /app/models/Campaign.php
<?php

class Campaign extends Model {
    protected $table = 'campaigns';

    public function getByTenant($tenantId, $status = null) {
        $conditions = ['tenant_id' => $tenantId];

        if ($status) {
            $conditions['status'] = $status;
        }

        return $this->where($conditions, 'created_at DESC');
    }

    public function createCampaign($tenantId, $userId, $data) {
        $data['tenant_id'] = $tenantId;
        $data['created_by_user_id'] = $userId;

        return $this->create($data);
    }

    public function getScheduledCampaigns() {
        $now = date('Y-m-d H:i:s');

        $sql = "SELECT * FROM campaigns
                WHERE status = 'scheduled'
                AND scheduled_at <= :now
                ORDER BY scheduled_at ASC";

        $stmt = $this->query($sql, ['now' => $now]);
        return $stmt->fetchAll();
    }

    public function countByTenant($tenantId, $status = null) {
        $conditions = ['tenant_id' => $tenantId];

        if ($status) {
            $conditions['status'] = $status;
        }

        return $this->count($conditions);
    }

    public function getCampaignStats($campaignId, $tenantId) {
        $sql = "SELECT
                COUNT(*) as total_recipients,
                SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                SUM(CASE WHEN status = 'opened' OR open_count > 0 THEN 1 ELSE 0 END) as opened,
                SUM(CASE WHEN status = 'clicked' OR click_count > 0 THEN 1 ELSE 0 END) as clicked,
                SUM(CASE WHEN status = 'bounced' THEN 1 ELSE 0 END) as bounced,
                SUM(CASE WHEN status = 'unsubscribed' THEN 1 ELSE 0 END) as unsubscribed
                FROM campaign_recipients
                WHERE campaign_id = :campaign_id AND tenant_id = :tenant_id";

        $stmt = $this->query($sql, ['campaign_id' => $campaignId, 'tenant_id' => $tenantId]);
        return $stmt->fetch();
    }

    public function getSentCampaignsThisMonth($tenantId) {
        $startOfMonth = date('Y-m-01 00:00:00');

        $sql = "SELECT COUNT(*) as count FROM campaigns
                WHERE tenant_id = :tenant_id
                AND status = 'sent'
                AND sent_at >= :start_date";

        $stmt = $this->query($sql, [
            'tenant_id' => $tenantId,
            'start_date' => $startOfMonth
        ]);

        $result = $stmt->fetch();
        return $result['count'];
    }

    public function getTopPerforming($tenantId, $limit = 5) {
        $sql = "SELECT c.*,
                (SELECT COUNT(*) FROM campaign_recipients cr WHERE cr.campaign_id = c.id AND (cr.status = 'opened' OR cr.open_count > 0)) as open_count,
                (SELECT COUNT(*) FROM campaign_recipients cr WHERE cr.campaign_id = c.id AND (cr.status = 'clicked' OR cr.click_count > 0)) as click_count,
                c.total_recipients
                FROM campaigns c
                WHERE c.tenant_id = :tenant_id AND c.status = 'sent'
                ORDER BY open_count DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
