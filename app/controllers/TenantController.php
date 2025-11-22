// FILE: /app/controllers/TenantController.php
<?php

class TenantController extends Controller {
    private $tenantModel;

    public function __construct() {
        parent::__construct();
        $this->requireRole(['platform_admin']);
        $this->tenantModel = new Tenant();
    }

    public function index() {
        $tenants = $this->tenantModel->all([], 'created_at DESC');

        $this->view('tenants/index', [
            'title' => 'Manage Tenants',
            'tenants' => $tenants,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function view($id) {
        $tenant = $this->tenantModel->find($id);

        if (!$tenant) {
            $_SESSION['error'] = 'Tenant not found';
            $this->redirect('/tenants');
        }

        $userModel = new User();
        $users = $userModel->getByTenant($id);

        $subscriptionModel = new Subscription();
        $subscription = $subscriptionModel->getByTenant($id);

        $contactModel = new Contact();
        $totalContacts = $contactModel->countByTenant($id);

        $campaignModel = new Campaign();
        $totalCampaigns = $campaignModel->countByTenant($id);

        $this->view('tenants/view', [
            'title' => 'Tenant Details',
            'tenant' => $tenant,
            'users' => $users,
            'subscription' => $subscription,
            'total_contacts' => $totalContacts,
            'total_campaigns' => $totalCampaigns
        ]);
    }

    public function suspend($id) {
        $tenant = $this->tenantModel->find($id);

        if (!$tenant) {
            $_SESSION['error'] = 'Tenant not found';
            $this->redirect('/tenants');
        }

        $this->tenantModel->update($id, ['status' => 'suspended']);

        ActivityLogger::log('suspended', 'Tenant suspended', 'tenant', $id, $id);

        $_SESSION['success'] = 'Tenant suspended successfully';
        $this->redirect('/tenants/view/' . $id);
    }

    public function activate($id) {
        $tenant = $this->tenantModel->find($id);

        if (!$tenant) {
            $_SESSION['error'] = 'Tenant not found';
            $this->redirect('/tenants');
        }

        $this->tenantModel->update($id, ['status' => 'active']);

        ActivityLogger::log('activated', 'Tenant activated', 'tenant', $id, $id);

        $_SESSION['success'] = 'Tenant activated successfully';
        $this->redirect('/tenants/view/' . $id);
    }

    public function delete($id) {
        $tenant = $this->tenantModel->find($id);

        if (!$tenant) {
            $_SESSION['error'] = 'Tenant not found';
            $this->redirect('/tenants');
        }

        $this->tenantModel->delete($id);

        ActivityLogger::log('deleted', 'Tenant deleted: ' . $tenant['name'], 'tenant', $id);

        $_SESSION['success'] = 'Tenant deleted successfully';
        $this->redirect('/tenants');
    }
}
