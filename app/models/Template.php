// FILE: /app/models/Template.php
<?php

class Template extends Model {
    protected $table = 'templates';

    public function getByTenant($tenantId, $type = null) {
        $conditions = ['tenant_id' => $tenantId];

        if ($type) {
            $conditions['type'] = $type;
        }

        return $this->where($conditions, 'created_at DESC');
    }

    public function createTemplate($tenantId, $userId, $data) {
        $data['tenant_id'] = $tenantId;
        $data['created_by_user_id'] = $userId;

        if (isset($data['body_html']) && empty($data['body_text'])) {
            $data['body_text'] = strip_tags($data['body_html']);
        }

        return $this->create($data);
    }

    public function getEmailTemplates($tenantId) {
        return $this->getByTenant($tenantId, 'email');
    }

    public function getSMSTemplates($tenantId) {
        return $this->getByTenant($tenantId, 'sms');
    }

    public function countByTenant($tenantId) {
        return $this->count(['tenant_id' => $tenantId]);
    }
}
