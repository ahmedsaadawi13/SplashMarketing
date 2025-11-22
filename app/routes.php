// FILE: /app/routes.php
<?php

// Authentication routes
$router->get('/', [AuthController::class, 'showLogin']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/logout', [AuthController::class, 'logout']);

// Dashboard routes
$router->get('/dashboard', [DashboardController::class, 'index']);

// Contact routes
$router->get('/contacts', [ContactController::class, 'index']);
$router->get('/contacts/create', [ContactController::class, 'create']);
$router->post('/contacts/create', [ContactController::class, 'store']);
$router->get('/contacts/edit/{id}', [ContactController::class, 'edit']);
$router->post('/contacts/edit/{id}', [ContactController::class, 'update']);
$router->get('/contacts/delete/{id}', [ContactController::class, 'delete']);
$router->get('/contacts/import', [ContactController::class, 'import']);
$router->post('/contacts/import', [ContactController::class, 'processImport']);
$router->get('/contacts/export', [ContactController::class, 'export']);

// List routes
$router->get('/lists', [ListController::class, 'index']);
$router->get('/lists/create', [ListController::class, 'create']);
$router->post('/lists/create', [ListController::class, 'store']);
$router->get('/lists/view/{id}', [ListController::class, 'view']);
$router->get('/lists/edit/{id}', [ListController::class, 'edit']);
$router->post('/lists/edit/{id}', [ListController::class, 'update']);
$router->get('/lists/delete/{id}', [ListController::class, 'delete']);
$router->post('/lists/add-contact/{id}', [ListController::class, 'addContact']);
$router->get('/lists/remove-contact/{id}/{contactId}', [ListController::class, 'removeContact']);

// Segment routes
$router->get('/segments', [SegmentController::class, 'index']);
$router->get('/segments/create', [SegmentController::class, 'create']);
$router->post('/segments/create', [SegmentController::class, 'store']);
$router->get('/segments/edit/{id}', [SegmentController::class, 'edit']);
$router->post('/segments/edit/{id}', [SegmentController::class, 'update']);
$router->get('/segments/delete/{id}', [SegmentController::class, 'delete']);
$router->get('/segments/preview/{id}', [SegmentController::class, 'preview']);

// Template routes
$router->get('/templates', [TemplateController::class, 'index']);
$router->get('/templates/create', [TemplateController::class, 'create']);
$router->post('/templates/create', [TemplateController::class, 'store']);
$router->get('/templates/edit/{id}', [TemplateController::class, 'edit']);
$router->post('/templates/edit/{id}', [TemplateController::class, 'update']);
$router->get('/templates/delete/{id}', [TemplateController::class, 'delete']);
$router->get('/templates/preview/{id}', [TemplateController::class, 'preview']);

// Campaign routes
$router->get('/campaigns', [CampaignController::class, 'index']);
$router->get('/campaigns/create', [CampaignController::class, 'create']);
$router->post('/campaigns/create', [CampaignController::class, 'store']);
$router->get('/campaigns/view/{id}', [CampaignController::class, 'view']);
$router->post('/campaigns/send/{id}', [CampaignController::class, 'send']);
$router->post('/campaigns/schedule/{id}', [CampaignController::class, 'schedule']);
$router->get('/campaigns/cancel/{id}', [CampaignController::class, 'cancel']);
$router->get('/campaigns/delete/{id}', [CampaignController::class, 'delete']);

// Report routes
$router->get('/reports', [ReportController::class, 'index']);
$router->get('/reports/contacts', [ReportController::class, 'contacts']);
$router->get('/reports/campaigns', [ReportController::class, 'campaigns']);
$router->get('/reports/monthly', [ReportController::class, 'monthly']);
$router->get('/reports/export', [ReportController::class, 'export']);

// Tracking routes
$router->get('/track/open', [TrackingController::class, 'open']);
$router->get('/track/click', [TrackingController::class, 'click']);
$router->get('/unsubscribe', [TrackingController::class, 'unsubscribe']);
$router->post('/unsubscribe', [TrackingController::class, 'unsubscribe']);

// Subscription routes
$router->get('/subscription', [SubscriptionController::class, 'index']);
$router->get('/subscription/upgrade', [SubscriptionController::class, 'upgrade']);
$router->post('/subscription/upgrade', [SubscriptionController::class, 'processUpgrade']);
$router->get('/subscription/invoice/{id}', [SubscriptionController::class, 'invoice']);
$router->post('/subscription/pay/{id}', [SubscriptionController::class, 'payInvoice']);

// Tenant management routes (platform admin only)
$router->get('/tenants', [TenantController::class, 'index']);
$router->get('/tenants/view/{id}', [TenantController::class, 'view']);
$router->get('/tenants/suspend/{id}', [TenantController::class, 'suspend']);
$router->get('/tenants/activate/{id}', [TenantController::class, 'activate']);
$router->get('/tenants/delete/{id}', [TenantController::class, 'delete']);

// API routes
$router->post('/api/contacts/create', [ApiController::class, 'createContact']);
$router->post('/api/lists/add_contact', [ApiController::class, 'addContactToList']);
$router->post('/api/campaigns/create', [ApiController::class, 'createCampaign']);
$router->post('/api/campaigns/send', [ApiController::class, 'sendCampaign']);
$router->post('/api/contacts/unsubscribe', [ApiController::class, 'unsubscribeContact']);
