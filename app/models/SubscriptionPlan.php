// FILE: /app/models/SubscriptionPlan.php
<?php

class SubscriptionPlan extends Model {
    protected $table = 'subscription_plans';

    public function getActive() {
        return $this->where(['is_active' => 1], 'price_monthly ASC');
    }

    public function findBySlug($slug) {
        return $this->findBy(['slug' => $slug]);
    }
}
