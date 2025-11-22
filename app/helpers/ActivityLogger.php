// FILE: /app/helpers/ActivityLogger.php
<?php

class ActivityLogger {
    public static function log($action, $description = null, $entityType = null, $entityId = null, $tenantId = null, $userId = null) {
        $db = Database::getInstance()->getConnection();

        if ($tenantId === null && isset($_SESSION['tenant_id'])) {
            $tenantId = $_SESSION['tenant_id'];
        }

        if ($userId === null && isset($_SESSION['user_id'])) {
            $userId = $_SESSION['user_id'];
        }

        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        $sql = "INSERT INTO activity_logs (tenant_id, user_id, entity_type, entity_id, action, description, ip_address, user_agent)
                VALUES (:tenant_id, :user_id, :entity_type, :entity_id, :action, :description, :ip_address, :user_agent)";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'description' => $description,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);

        return $db->lastInsertId();
    }
}
