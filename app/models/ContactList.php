// FILE: /app/models/ContactList.php
<?php

class ContactList extends Model {
    protected $table = 'lists';

    public function getByTenant($tenantId) {
        return $this->where(['tenant_id' => $tenantId], 'created_at DESC');
    }

    public function countByTenant($tenantId) {
        return $this->count(['tenant_id' => $tenantId]);
    }

    public function createList($tenantId, $data) {
        $data['tenant_id'] = $tenantId;
        return $this->create($data);
    }

    public function addContactToList($listId, $contactId, $tenantId) {
        $sql = "INSERT IGNORE INTO list_contacts (list_id, contact_id, tenant_id)
                VALUES (:list_id, :contact_id, :tenant_id)";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'list_id' => $listId,
            'contact_id' => $contactId,
            'tenant_id' => $tenantId
        ]);
    }

    public function removeContactFromList($listId, $contactId) {
        $sql = "DELETE FROM list_contacts WHERE list_id = :list_id AND contact_id = :contact_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['list_id' => $listId, 'contact_id' => $contactId]);
    }

    public function getContactsByList($listId, $tenantId) {
        $sql = "SELECT c.* FROM contacts c
                JOIN list_contacts lc ON c.id = lc.contact_id
                WHERE lc.list_id = :list_id AND c.tenant_id = :tenant_id
                ORDER BY c.created_at DESC";

        $stmt = $this->query($sql, ['list_id' => $listId, 'tenant_id' => $tenantId]);
        return $stmt->fetchAll();
    }

    public function countContactsInList($listId, $tenantId) {
        $sql = "SELECT COUNT(*) as count FROM list_contacts
                WHERE list_id = :list_id AND tenant_id = :tenant_id";

        $stmt = $this->query($sql, ['list_id' => $listId, 'tenant_id' => $tenantId]);
        $result = $stmt->fetch();
        return $result['count'];
    }

    public function getWithCounts($tenantId) {
        $sql = "SELECT l.*,
                (SELECT COUNT(*) FROM list_contacts lc WHERE lc.list_id = l.id) as contact_count
                FROM lists l
                WHERE l.tenant_id = :tenant_id
                ORDER BY l.created_at DESC";

        $stmt = $this->query($sql, ['tenant_id' => $tenantId]);
        return $stmt->fetchAll();
    }
}
