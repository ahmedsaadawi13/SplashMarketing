// FILE: /app/models/Automation.php
<?php

class Automation extends Model {
    protected $table = 'automations';

    public function getByTenant($tenantId) {
        return $this->where(['tenant_id' => $tenantId], 'created_at DESC');
    }

    public function getActive($tenantId) {
        return $this->where(['tenant_id' => $tenantId, 'is_active' => 1], 'created_at DESC');
    }

    public function createAutomation($tenantId, $data) {
        $data['tenant_id'] = $tenantId;
        return $this->create($data);
    }

    public function getByTrigger($triggerType, $tenantId) {
        return $this->where([
            'tenant_id' => $tenantId,
            'trigger_type' => $triggerType,
            'is_active' => 1
        ]);
    }
}
