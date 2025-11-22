// FILE: /app/controllers/ApiController.php
<?php

class ApiController extends Controller {
    private $tenantId;
    private $apiKey;

    public function __construct() {
        header('Content-Type: application/json');

        $this->authenticateAPI();
    }

    private function authenticateAPI() {
        $apiKey = Request::header('X-API-KEY');

        if (!$apiKey) {
            $this->json(['error' => 'API key required'], 401);
        }

        $apiKeyModel = new ApiKey();
        $keyData = $apiKeyModel->validateKey($apiKey);

        if (!$keyData) {
            $this->json(['error' => 'Invalid API key'], 401);
        }

        $quotaChecker = new QuotaChecker($keyData['tenant_id']);

        if (!$quotaChecker->hasAPIAccess()) {
            $this->json(['error' => 'API access not available in your plan'], 403);
        }

        $this->tenantId = $keyData['tenant_id'];
        $this->apiKey = $keyData;
    }

    public function createContact() {
        if (!Request::isPost()) {
            $this->json(['error' => 'Method not allowed'], 405);
        }

        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['email'])) {
            $this->json(['error' => 'Email is required'], 400);
        }

        $quotaChecker = new QuotaChecker($this->tenantId);
        $check = $quotaChecker->canAddContacts(1);

        if (!$check['allowed']) {
            $this->json(['error' => $check['message']], 403);
        }

        $contactData = [
            'email' => $data['email'],
            'first_name' => $data['first_name'] ?? null,
            'last_name' => $data['last_name'] ?? null,
            'phone' => $data['phone'] ?? null,
            'status' => 'active'
        ];

        if (isset($data['metadata']) && is_array($data['metadata'])) {
            $contactData['metadata'] = $data['metadata'];
        }

        $contactModel = new Contact();
        $result = $contactModel->createContact($this->tenantId, $contactData);

        if ($result['success']) {
            $quotaChecker->incrementContactCount(1);

            if (isset($data['list_id'])) {
                $listModel = new ContactList();
                $listModel->addContactToList($data['list_id'], $result['contact_id'], $this->tenantId);
            }

            ActivityLogger::log('created', 'Contact created via API', 'contact', $result['contact_id'], $this->tenantId);

            $this->json([
                'status' => 'success',
                'contact_id' => $result['contact_id']
            ], 201);
        } else {
            $this->json(['error' => $result['message']], 400);
        }
    }

    public function addContactToList() {
        if (!Request::isPost()) {
            $this->json(['error' => 'Method not allowed'], 405);
        }

        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['contact_id']) || !isset($data['list_id'])) {
            $this->json(['error' => 'contact_id and list_id are required'], 400);
        }

        $contactModel = new Contact();
        $contact = $contactModel->findBy(['id' => $data['contact_id'], 'tenant_id' => $this->tenantId]);

        if (!$contact) {
            $this->json(['error' => 'Contact not found'], 404);
        }

        $listModel = new ContactList();
        $list = $listModel->findBy(['id' => $data['list_id'], 'tenant_id' => $this->tenantId]);

        if (!$list) {
            $this->json(['error' => 'List not found'], 404);
        }

        $listModel->addContactToList($data['list_id'], $data['contact_id'], $this->tenantId);

        $this->json(['status' => 'success', 'message' => 'Contact added to list'], 200);
    }

    public function createCampaign() {
        if (!Request::isPost()) {
            $this->json(['error' => 'Method not allowed'], 405);
        }

        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['name']) || !isset($data['type']) || !isset($data['template_id'])) {
            $this->json(['error' => 'name, type, and template_id are required'], 400);
        }

        $campaignData = [
            'name' => $data['name'],
            'type' => $data['type'],
            'subject' => $data['subject'] ?? null,
            'template_id' => $data['template_id'],
            'list_id' => $data['list_id'] ?? null,
            'segment_id' => $data['segment_id'] ?? null,
            'status' => 'draft'
        ];

        $campaignModel = new Campaign();
        $campaignId = $campaignModel->create(array_merge($campaignData, [
            'tenant_id' => $this->tenantId,
            'created_by_user_id' => 1
        ]));

        $recipientModel = new CampaignRecipient();

        if ($campaignData['segment_id']) {
            $segmentEngine = new SegmentEngine($this->tenantId);
            $contacts = $segmentEngine->getContactsBySegment($campaignData['segment_id']);
        } elseif ($campaignData['list_id']) {
            $listModel = new ContactList();
            $contacts = $listModel->getContactsByList($campaignData['list_id'], $this->tenantId);
        } else {
            $contacts = [];
        }

        $contacts = array_filter($contacts, function($contact) {
            return $contact['status'] === 'active';
        });

        $recipientModel->createRecipients($campaignId, $this->tenantId, $contacts, $campaignData['type']);
        $campaignModel->update($campaignId, ['total_recipients' => count($contacts)]);

        ActivityLogger::log('created', 'Campaign created via API', 'campaign', $campaignId, $this->tenantId);

        $this->json([
            'status' => 'success',
            'campaign_id' => $campaignId,
            'total_recipients' => count($contacts)
        ], 201);
    }

    public function sendCampaign() {
        if (!Request::isPost()) {
            $this->json(['error' => 'Method not allowed'], 405);
        }

        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['campaign_id'])) {
            $this->json(['error' => 'campaign_id is required'], 400);
        }

        $campaignModel = new Campaign();
        $campaign = $campaignModel->findBy(['id' => $data['campaign_id'], 'tenant_id' => $this->tenantId]);

        if (!$campaign) {
            $this->json(['error' => 'Campaign not found'], 404);
        }

        if ($campaign['status'] !== 'draft') {
            $this->json(['error' => 'Campaign cannot be sent'], 400);
        }

        $quotaChecker = new QuotaChecker($this->tenantId);

        if ($campaign['type'] === 'email') {
            $check = $quotaChecker->canSendEmails($campaign['total_recipients']);
        } else {
            $check = $quotaChecker->canSendSMS($campaign['total_recipients']);
        }

        if (!$check['allowed']) {
            $this->json(['error' => $check['message']], 403);
        }

        $campaignModel->update($campaign['id'], ['status' => 'sending']);

        $this->processCampaignSending($campaign['id']);

        ActivityLogger::log('sent', 'Campaign sent via API', 'campaign', $campaign['id'], $this->tenantId);

        $this->json([
            'status' => 'success',
            'message' => 'Campaign sent successfully',
            'recipients_count' => $campaign['total_recipients']
        ], 200);
    }

    private function processCampaignSending($campaignId) {
        $campaignModel = new Campaign();
        $campaign = $campaignModel->find($campaignId);

        $recipientModel = new CampaignRecipient();
        $templateModel = new Template();

        $template = $templateModel->find($campaign['template_id']);
        $recipients = $recipientModel->getPendingRecipients($campaignId, 100);

        $logFile = __DIR__ . '/../../storage/logs/' . ($campaign['type'] === 'email' ? 'email_log.txt' : 'sms_log.txt');

        foreach ($recipients as $recipient) {
            $contactModel = new Contact();
            $contact = $contactModel->find($recipient['contact_id']);

            if ($campaign['type'] === 'email') {
                $subject = TemplateRenderer::renderSubject($campaign['subject'], $contact);
                $body = TemplateRenderer::render($template, $contact, $recipient['id']);

                $logEntry = date('Y-m-d H:i:s') . " | TO: {$contact['email']} | SUBJECT: $subject\n";
                file_put_contents($logFile, $logEntry, FILE_APPEND);
            } else {
                $body = TemplateRenderer::render($template, $contact);

                $logEntry = date('Y-m-d H:i:s') . " | TO: {$contact['phone']} | MESSAGE: " . substr($body, 0, 50) . "...\n";
                file_put_contents($logFile, $logEntry, FILE_APPEND);
            }

            $recipientModel->updateStatus($recipient['id'], 'delivered');
        }

        $campaignModel->update($campaignId, [
            'status' => 'sent',
            'sent_at' => date('Y-m-d H:i:s')
        ]);

        $quotaChecker = new QuotaChecker($this->tenantId);
        if ($campaign['type'] === 'email') {
            $quotaChecker->incrementEmailsSent(count($recipients));
        } else {
            $quotaChecker->incrementSMSSent(count($recipients));
        }
    }

    public function unsubscribeContact() {
        if (!Request::isPost()) {
            $this->json(['error' => 'Method not allowed'], 405);
        }

        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['contact_id'])) {
            $this->json(['error' => 'contact_id is required'], 400);
        }

        $contactModel = new Contact();
        $contact = $contactModel->findBy(['id' => $data['contact_id'], 'tenant_id' => $this->tenantId]);

        if (!$contact) {
            $this->json(['error' => 'Contact not found'], 404);
        }

        $contactModel->unsubscribe($data['contact_id'], $this->tenantId);

        ActivityLogger::log('unsubscribed', 'Contact unsubscribed via API', 'contact', $data['contact_id'], $this->tenantId);

        $this->json(['status' => 'success', 'message' => 'Contact unsubscribed'], 200);
    }
}
