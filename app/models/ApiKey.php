// FILE: /app/models/ApiKey.php
<?php

class ApiKey extends Model {
    protected $table = 'tenant_api_keys';

    public function getByTenant($tenantId) {
        return $this->where(['tenant_id' => $tenantId], 'created_at DESC');
    }

    public function generateKey($tenantId, $name = null) {
        $apiKey = bin2hex(random_bytes(32));

        $data = [
            'tenant_id' => $tenantId,
            'api_key' => $apiKey,
            'name' => $name,
            'is_active' => 1,
        ];

        $this->create($data);

        return $apiKey;
    }

    public function validateKey($apiKey) {
        $key = $this->findBy(['api_key' => $apiKey, 'is_active' => 1]);

        if ($key) {
            $this->update($key['id'], ['last_used_at' => date('Y-m-d H:i:s')]);
            return $key;
        }

        return false;
    }

    public function revokeKey($keyId) {
        return $this->update($keyId, ['is_active' => 0]);
    }
}
