// FILE: /app/models/Contact.php
<?php

class Contact extends Model {
    protected $table = 'contacts';

    public function getByTenant($tenantId, $status = null) {
        $conditions = ['tenant_id' => $tenantId];

        if ($status) {
            $conditions['status'] = $status;
        }

        return $this->where($conditions, 'created_at DESC');
    }

    public function countByTenant($tenantId, $status = null) {
        $conditions = ['tenant_id' => $tenantId];

        if ($status) {
            $conditions['status'] = $status;
        }

        return $this->count($conditions);
    }

    public function findByEmail($tenantId, $email) {
        return $this->findBy(['tenant_id' => $tenantId, 'email' => $email]);
    }

    public function createContact($tenantId, $data) {
        $existing = $this->findByEmail($tenantId, $data['email']);

        if ($existing) {
            return ['success' => false, 'message' => 'Email already exists', 'contact_id' => $existing['id']];
        }

        $data['tenant_id'] = $tenantId;

        if (isset($data['metadata']) && is_array($data['metadata'])) {
            $data['metadata_json'] = JSONHelper::encode($data['metadata']);
            unset($data['metadata']);
        }

        $contactId = $this->create($data);

        return ['success' => true, 'contact_id' => $contactId];
    }

    public function unsubscribe($contactId, $tenantId) {
        $contact = $this->findBy(['id' => $contactId, 'tenant_id' => $tenantId]);

        if ($contact) {
            return $this->update($contactId, [
                'status' => 'unsubscribed',
                'unsubscribed_at' => date('Y-m-d H:i:s')
            ]);
        }

        return false;
    }

    public function importFromCSV($tenantId, $csvFile, $listId = null) {
        $results = [
            'total' => 0,
            'added' => 0,
            'duplicate' => 0,
            'invalid' => 0,
            'errors' => []
        ];

        if (!file_exists($csvFile)) {
            $results['errors'][] = 'File not found';
            return $results;
        }

        $handle = fopen($csvFile, 'r');
        if (!$handle) {
            $results['errors'][] = 'Cannot open file';
            return $results;
        }

        $headers = fgetcsv($handle);
        if (!$headers) {
            $results['errors'][] = 'Invalid CSV format';
            fclose($handle);
            return $results;
        }

        $headers = array_map('trim', $headers);
        $emailIndex = array_search('email', $headers);

        if ($emailIndex === false) {
            $results['errors'][] = 'Email column not found';
            fclose($handle);
            return $results;
        }

        while (($row = fgetcsv($handle)) !== false) {
            $results['total']++;

            if (!isset($row[$emailIndex]) || empty($row[$emailIndex])) {
                $results['invalid']++;
                continue;
            }

            $email = trim($row[$emailIndex]);

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $results['invalid']++;
                continue;
            }

            $contactData = ['email' => $email];

            foreach ($headers as $index => $header) {
                if ($index === $emailIndex) continue;

                $value = isset($row[$index]) ? trim($row[$index]) : '';

                if (in_array($header, ['first_name', 'last_name', 'phone'])) {
                    $contactData[$header] = $value;
                } elseif ($value !== '') {
                    $contactData['metadata'][$header] = $value;
                }
            }

            $result = $this->createContact($tenantId, $contactData);

            if ($result['success']) {
                $results['added']++;

                if ($listId) {
                    $listModel = new ContactList();
                    $listModel->addContactToList($listId, $result['contact_id'], $tenantId);
                }
            } else {
                $results['duplicate']++;
            }
        }

        fclose($handle);
        return $results;
    }

    public function exportToCSV($tenantId, $listId = null, $segmentId = null) {
        if ($segmentId) {
            $segmentEngine = new SegmentEngine($tenantId);
            $contacts = $segmentEngine->getContactsBySegment($segmentId);
        } elseif ($listId) {
            $sql = "SELECT c.* FROM contacts c
                    JOIN list_contacts lc ON c.id = lc.contact_id
                    WHERE c.tenant_id = :tenant_id AND lc.list_id = :list_id
                    ORDER BY c.created_at DESC";
            $stmt = $this->query($sql, ['tenant_id' => $tenantId, 'list_id' => $listId]);
            $contacts = $stmt->fetchAll();
        } else {
            $contacts = $this->getByTenant($tenantId);
        }

        return $contacts;
    }

    public function getNewContactsThisMonth($tenantId) {
        $startOfMonth = date('Y-m-01 00:00:00');

        $sql = "SELECT COUNT(*) as count FROM contacts
                WHERE tenant_id = :tenant_id
                AND created_at >= :start_date";

        $stmt = $this->query($sql, [
            'tenant_id' => $tenantId,
            'start_date' => $startOfMonth
        ]);

        $result = $stmt->fetch();
        return $result['count'];
    }
}
