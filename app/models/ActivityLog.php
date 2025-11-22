// FILE: /app/models/ActivityLog.php
<?php

class ActivityLog extends Model {
    protected $table = 'activity_logs';

    public function getByTenant($tenantId, $limit = 100) {
        $sql = "SELECT al.*, u.email as user_email, u.first_name, u.last_name
                FROM activity_logs al
                LEFT JOIN users u ON al.user_id = u.id
                WHERE al.tenant_id = :tenant_id
                ORDER BY al.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getByUser($userId, $limit = 100) {
        return $this->where(['user_id' => $userId], 'created_at DESC', $limit);
    }

    public function getByEntity($entityType, $entityId, $tenantId) {
        return $this->where([
            'tenant_id' => $tenantId,
            'entity_type' => $entityType,
            'entity_id' => $entityId
        ], 'created_at DESC');
    }

    public function getRecentActivity($limit = 50) {
        $sql = "SELECT al.*, t.name as tenant_name, u.email as user_email
                FROM activity_logs al
                LEFT JOIN tenants t ON al.tenant_id = t.id
                LEFT JOIN users u ON al.user_id = u.id
                ORDER BY al.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
