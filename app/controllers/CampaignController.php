// FILE: /app/controllers/CampaignController.php
<?php

class CampaignController extends Controller {
    private $campaignModel;

    public function __construct() {
        parent::__construct();
        $this->requireRole(['tenant_admin', 'marketer']);
        $this->campaignModel = new Campaign();
    }

    public function index() {
        $campaigns = $this->campaignModel->getByTenant($this->tenantId);

        $this->view('campaigns/index', [
            'title' => 'Campaigns',
            'campaigns' => $campaigns,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function create() {
        $templateModel = new Template();
        $listModel = new ContactList();
        $segmentModel = new Segment();

        $templates = $templateModel->getByTenant($this->tenantId);
        $lists = $listModel->getByTenant($this->tenantId);
        $segments = $segmentModel->getByTenant($this->tenantId);

        $this->view('campaigns/create', [
            'title' => 'Create Campaign',
            'templates' => $templates,
            'lists' => $lists,
            'segments' => $segments,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function store() {
        $this->validateCSRF();

        $data = [
            'name' => $this->sanitize($this->input('name')),
            'type' => $this->sanitize($this->input('type')),
            'subject' => $this->sanitize($this->input('subject')),
            'template_id' => $this->input('template_id'),
            'list_id' => $this->input('list_id') ?: null,
            'segment_id' => $this->input('segment_id') ?: null,
            'scheduled_at' => $this->input('scheduled_at') ?: null,
            'status' => 'draft'
        ];

        if ($data['type'] === 'email' && empty($data['subject'])) {
            $_SESSION['error'] = 'Subject is required for email campaigns';
            $this->redirect('/campaigns/create');
        }

        $campaignId = $this->campaignModel->createCampaign($this->tenantId, $this->userId, $data);

        $this->prepareRecipients($campaignId, $data['list_id'], $data['segment_id'], $data['type']);

        ActivityLogger::log('created', 'Campaign created: ' . $data['name'], 'campaign', $campaignId);

        $_SESSION['success'] = 'Campaign created successfully';
        $this->redirect('/campaigns');
    }

    private function prepareRecipients($campaignId, $listId, $segmentId, $type) {
        $contacts = [];

        if ($segmentId) {
            $segmentEngine = new SegmentEngine($this->tenantId);
            $contacts = $segmentEngine->getContactsBySegment($segmentId);
        } elseif ($listId) {
            $listModel = new ContactList();
            $contacts = $listModel->getContactsByList($listId, $this->tenantId);
        }

        $contacts = array_filter($contacts, function($contact) {
            return $contact['status'] === 'active';
        });

        $recipientModel = new CampaignRecipient();
        $recipientModel->createRecipients($campaignId, $this->tenantId, $contacts, $type);

        $this->campaignModel->update($campaignId, ['total_recipients' => count($contacts)]);
    }

    public function view($id) {
        $campaign = $this->campaignModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$campaign) {
            $_SESSION['error'] = 'Campaign not found';
            $this->redirect('/campaigns');
        }

        $stats = $this->campaignModel->getCampaignStats($id, $this->tenantId);

        $recipientModel = new CampaignRecipient();
        $recipients = $recipientModel->getByCampaign($id, $this->tenantId);

        $this->view('campaigns/view', [
            'title' => 'Campaign Details',
            'campaign' => $campaign,
            'stats' => $stats,
            'recipients' => $recipients,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function send($id) {
        $campaign = $this->campaignModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$campaign) {
            $_SESSION['error'] = 'Campaign not found';
            $this->redirect('/campaigns');
        }

        if ($campaign['status'] !== 'draft') {
            $_SESSION['error'] = 'Campaign cannot be sent';
            $this->redirect('/campaigns/view/' . $id);
        }

        $quotaChecker = new QuotaChecker($this->tenantId);

        if ($campaign['type'] === 'email') {
            $check = $quotaChecker->canSendEmails($campaign['total_recipients']);
        } else {
            $check = $quotaChecker->canSendSMS($campaign['total_recipients']);
        }

        if (!$check['allowed']) {
            $_SESSION['error'] = $check['message'];
            $this->redirect('/campaigns/view/' . $id);
        }

        $this->campaignModel->update($id, ['status' => 'sending']);

        $this->processCampaignSending($id);

        $_SESSION['success'] = 'Campaign sent successfully';
        $this->redirect('/campaigns/view/' . $id);
    }

    private function processCampaignSending($campaignId) {
        $campaign = $this->campaignModel->find($campaignId);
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

        $this->campaignModel->update($campaignId, [
            'status' => 'sent',
            'sent_at' => date('Y-m-d H:i:s')
        ]);

        $quotaChecker = new QuotaChecker($this->tenantId);
        if ($campaign['type'] === 'email') {
            $quotaChecker->incrementEmailsSent(count($recipients));
        } else {
            $quotaChecker->incrementSMSSent(count($recipients));
        }

        ActivityLogger::log('sent', "Campaign sent to {$campaign['total_recipients']} recipients", 'campaign', $campaignId);
    }

    public function schedule($id) {
        $this->validateCSRF();

        $campaign = $this->campaignModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$campaign) {
            $_SESSION['error'] = 'Campaign not found';
            $this->redirect('/campaigns');
        }

        $scheduledAt = $this->input('scheduled_at');

        $this->campaignModel->update($id, [
            'scheduled_at' => $scheduledAt,
            'status' => 'scheduled'
        ]);

        ActivityLogger::log('scheduled', 'Campaign scheduled for ' . $scheduledAt, 'campaign', $id);

        $_SESSION['success'] = 'Campaign scheduled successfully';
        $this->redirect('/campaigns/view/' . $id);
    }

    public function cancel($id) {
        $campaign = $this->campaignModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$campaign) {
            $_SESSION['error'] = 'Campaign not found';
            $this->redirect('/campaigns');
        }

        $this->campaignModel->update($id, ['status' => 'canceled']);

        ActivityLogger::log('canceled', 'Campaign canceled', 'campaign', $id);

        $_SESSION['success'] = 'Campaign canceled successfully';
        $this->redirect('/campaigns/view/' . $id);
    }

    public function delete($id) {
        $campaign = $this->campaignModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$campaign) {
            $_SESSION['error'] = 'Campaign not found';
            $this->redirect('/campaigns');
        }

        if ($campaign['status'] === 'sending') {
            $_SESSION['error'] = 'Cannot delete a campaign that is currently sending';
            $this->redirect('/campaigns');
        }

        $this->campaignModel->delete($id);

        ActivityLogger::log('deleted', 'Campaign deleted: ' . $campaign['name'], 'campaign', $id);

        $_SESSION['success'] = 'Campaign deleted successfully';
        $this->redirect('/campaigns');
    }
}
