// FILE: /app/controllers/SubscriptionController.php
<?php

class SubscriptionController extends Controller {

    public function __construct() {
        parent::__construct();
        $this->requireAuth();
    }

    public function index() {
        if ($this->userRole === 'platform_admin') {
            $this->managePlans();
        } else {
            $this->viewSubscription();
        }
    }

    private function viewSubscription() {
        $this->requireTenant();

        $subscriptionModel = new Subscription();
        $subscription = $subscriptionModel->getByTenant($this->tenantId);

        $invoiceModel = new Invoice();
        $invoices = $invoiceModel->getByTenant($this->tenantId);

        $this->view('subscriptions/view', [
            'title' => 'My Subscription',
            'subscription' => $subscription,
            'invoices' => $invoices,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    private function managePlans() {
        $planModel = new SubscriptionPlan();
        $plans = $planModel->all([], 'price_monthly ASC');

        $this->view('subscriptions/plans', [
            'title' => 'Manage Plans',
            'plans' => $plans,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function upgrade() {
        $this->requireRole(['tenant_admin']);
        $this->requireTenant();

        $planModel = new SubscriptionPlan();
        $plans = $planModel->getActive();

        $subscriptionModel = new Subscription();
        $currentSubscription = $subscriptionModel->getByTenant($this->tenantId);

        $this->view('subscriptions/upgrade', [
            'title' => 'Upgrade Plan',
            'plans' => $plans,
            'current_subscription' => $currentSubscription,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function processUpgrade() {
        $this->requireRole(['tenant_admin']);
        $this->requireTenant();
        $this->validateCSRF();

        $planId = $this->input('plan_id');

        $subscriptionModel = new Subscription();
        $currentSubscription = $subscriptionModel->getByTenant($this->tenantId);

        if ($currentSubscription) {
            $subscriptionModel->update($currentSubscription['id'], [
                'plan_id' => $planId,
                'status' => 'active'
            ]);
        } else {
            $subscriptionModel->createSubscription($this->tenantId, $planId);
        }

        $planModel = new SubscriptionPlan();
        $plan = $planModel->find($planId);

        $invoiceModel = new Invoice();
        $invoiceId = $invoiceModel->createInvoice(
            $this->tenantId,
            $currentSubscription['id'],
            $plan['price_monthly'],
            0
        );

        $paymentModel = new Payment();
        $paymentModel->createPayment($invoiceId, $this->tenantId, $plan['price_monthly'], 'credit_card');

        ActivityLogger::log('upgraded', 'Subscription upgraded to ' . $plan['name'], 'subscription', $currentSubscription['id']);

        $_SESSION['success'] = 'Plan upgraded successfully';
        $this->redirect('/subscription');
    }

    public function invoice($id) {
        $invoiceModel = new Invoice();
        $invoice = $invoiceModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$invoice) {
            $_SESSION['error'] = 'Invoice not found';
            $this->redirect('/subscription');
        }

        $this->view('subscriptions/invoice', [
            'title' => 'Invoice #' . $invoice['invoice_number'],
            'invoice' => $invoice
        ]);
    }

    public function payInvoice($id) {
        $this->validateCSRF();

        $invoiceModel = new Invoice();
        $invoice = $invoiceModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$invoice) {
            $_SESSION['error'] = 'Invoice not found';
            $this->redirect('/subscription');
        }

        if ($invoice['status'] === 'paid') {
            $_SESSION['error'] = 'Invoice already paid';
            $this->redirect('/subscription');
        }

        $paymentModel = new Payment();
        $paymentModel->createPayment($id, $this->tenantId, $invoice['total'], 'credit_card');

        $_SESSION['success'] = 'Payment processed successfully';
        $this->redirect('/subscription');
    }
}
