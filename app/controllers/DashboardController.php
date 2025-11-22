// FILE: /app/controllers/DashboardController.php
<?php

class DashboardController extends Controller {

    public function __construct() {
        parent::__construct();
        $this->requireAuth();
    }

    public function index() {
        if ($this->userRole === 'platform_admin') {
            $this->platformDashboard();
        } else {
            $this->tenantDashboard();
        }
    }

    private function tenantDashboard() {
        $this->requireTenant();

        $contactModel = new Contact();
        $campaignModel = new Campaign();
        $listModel = new ContactList();

        $totalContacts = $contactModel->countByTenant($this->tenantId);
        $activeContacts = $contactModel->countByTenant($this->tenantId, 'active');
        $newContactsThisMonth = $contactModel->getNewContactsThisMonth($this->tenantId);

        $totalLists = $listModel->countByTenant($this->tenantId);
        $totalCampaigns = $campaignModel->countByTenant($this->tenantId);
        $sentCampaignsThisMonth = $campaignModel->getSentCampaignsThisMonth($this->tenantId);

        $topCampaigns = $campaignModel->getTopPerforming($this->tenantId, 5);

        $subscriptionModel = new Subscription();
        $subscription = $subscriptionModel->getByTenant($this->tenantId);

        $quotaChecker = new QuotaChecker($this->tenantId);
        $plan = $quotaChecker->getPlan();

        $activityModel = new ActivityLog();
        $recentActivity = $activityModel->getByTenant($this->tenantId, 10);

        $this->view('dashboard/tenant', [
            'title' => 'Dashboard',
            'total_contacts' => $totalContacts,
            'active_contacts' => $activeContacts,
            'new_contacts_this_month' => $newContactsThisMonth,
            'total_lists' => $totalLists,
            'total_campaigns' => $totalCampaigns,
            'sent_campaigns_this_month' => $sentCampaignsThisMonth,
            'top_campaigns' => $topCampaigns,
            'subscription' => $subscription,
            'plan' => $plan,
            'recent_activity' => $recentActivity
        ]);
    }

    private function platformDashboard() {
        $tenantModel = new Tenant();
        $subscriptionModel = new Subscription();
        $userModel = new User();

        $activeTenants = $tenantModel->countByStatus('active');
        $suspendedTenants = $tenantModel->countByStatus('suspended');
        $activeSubscriptions = $subscriptionModel->getActiveSubscriptionsCount();

        $subscriptions = $subscriptionModel->getAllWithDetails();
        $recentTenants = $tenantModel->where([], 'created_at DESC', 10);

        $activityModel = new ActivityLog();
        $recentActivity = $activityModel->getRecentActivity(20);

        $this->view('dashboard/platform', [
            'title' => 'Platform Dashboard',
            'active_tenants' => $activeTenants,
            'suspended_tenants' => $suspendedTenants,
            'active_subscriptions' => $activeSubscriptions,
            'subscriptions' => $subscriptions,
            'recent_tenants' => $recentTenants,
            'recent_activity' => $recentActivity
        ]);
    }
}
