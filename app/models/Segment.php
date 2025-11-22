// FILE: /app/models/Segment.php
<?php

class Segment extends Model {
    protected $table = 'segments';

    public function getByTenant($tenantId) {
        return $this->where(['tenant_id' => $tenantId], 'created_at DESC');
    }

    public function createSegment($tenantId, $data) {
        $data['tenant_id'] = $tenantId;

        if (isset($data['filters']) && is_array($data['filters'])) {
            $data['filter_json'] = JSONHelper::encode($data['filters']);
            unset($data['filters']);
        }

        return $this->create($data);
    }

    public function updateSegment($segmentId, $data) {
        if (isset($data['filters']) && is_array($data['filters'])) {
            $data['filter_json'] = JSONHelper::encode($data['filters']);
            unset($data['filters']);
        }

        return $this->update($segmentId, $data);
    }

    public function getWithCounts($tenantId) {
        $segments = $this->getByTenant($tenantId);
        $segmentEngine = new SegmentEngine($tenantId);

        foreach ($segments as &$segment) {
            $segment['contact_count'] = $segmentEngine->countContactsBySegment($segment['id']);
        }

        return $segments;
    }

    public function getActive($tenantId) {
        return $this->where(['tenant_id' => $tenantId, 'is_active' => 1], 'created_at DESC');
    }
}
