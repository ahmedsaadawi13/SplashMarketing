// FILE: /app/models/Tenant.php
<?php

class Tenant extends Model {
    protected $table = 'tenants';

    public function createTenant($data) {
        if (!isset($data['slug'])) {
            $data['slug'] = $this->generateSlug($data['name']);
        }

        return $this->create($data);
    }

    private function generateSlug($name) {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');

        $originalSlug = $slug;
        $counter = 1;

        while ($this->findBy(['slug' => $slug])) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    public function getActive() {
        return $this->where(['status' => 'active'], 'created_at DESC');
    }

    public function countByStatus($status) {
        return $this->count(['status' => $status]);
    }
}
