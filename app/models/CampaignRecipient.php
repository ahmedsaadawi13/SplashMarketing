// FILE: /app/models/CampaignRecipient.php
<?php

class CampaignRecipient extends Model {
    protected $table = 'campaign_recipients';

    public function createRecipients($campaignId, $tenantId, $contacts, $type = 'email') {
        foreach ($contacts as $contact) {
            $data = [
                'tenant_id' => $tenantId,
                'campaign_id' => $campaignId,
                'contact_id' => $contact['id'],
                'email' => $type === 'email' ? $contact['email'] : null,
                'phone' => $type === 'sms' ? $contact['phone'] : null,
                'status' => 'pending'
            ];

            $this->create($data);
        }
    }

    public function getPendingRecipients($campaignId, $limit = 100) {
        $sql = "SELECT * FROM campaign_recipients
                WHERE campaign_id = :campaign_id AND status = 'pending'
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function updateStatus($recipientId, $status, $incrementOpen = false, $incrementClick = false) {
        $updates = ['status' => $status, 'last_event_at' => date('Y-m-d H:i:s')];

        if ($incrementOpen) {
            $sql = "UPDATE campaign_recipients
                    SET status = :status, open_count = open_count + 1, last_event_at = :last_event_at
                    WHERE id = :id";
        } elseif ($incrementClick) {
            $sql = "UPDATE campaign_recipients
                    SET status = :status, click_count = click_count + 1, last_event_at = :last_event_at
                    WHERE id = :id";
        } else {
            $sql = "UPDATE campaign_recipients
                    SET status = :status, last_event_at = :last_event_at
                    WHERE id = :id";
        }

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id' => $recipientId,
            'status' => $status,
            'last_event_at' => $updates['last_event_at']
        ]);
    }

    public function findByTrackingId($recipientId) {
        return $this->find($recipientId);
    }

    public function getByCampaign($campaignId, $tenantId) {
        return $this->where(['campaign_id' => $campaignId, 'tenant_id' => $tenantId]);
    }

    public function countByCampaignAndStatus($campaignId, $status) {
        return $this->count(['campaign_id' => $campaignId, 'status' => $status]);
    }
}
