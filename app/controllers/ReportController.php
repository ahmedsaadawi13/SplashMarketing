// FILE: /app/controllers/ReportController.php
<?php

class ReportController extends Controller {

    public function __construct() {
        parent::__construct();
        $this->requireRole(['tenant_admin', 'marketer', 'viewer']);
    }

    public function index() {
        $this->view('reports/index', [
            'title' => 'Reports',
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function contacts() {
        $contactModel = new Contact();
        $listModel = new ContactList();

        $totalContacts = $contactModel->countByTenant($this->tenantId);
        $activeContacts = $contactModel->countByTenant($this->tenantId, 'active');
        $bouncedContacts = $contactModel->countByTenant($this->tenantId, 'bounced');
        $unsubscribedContacts = $contactModel->countByTenant($this->tenantId, 'unsubscribed');
        $newContactsThisMonth = $contactModel->getNewContactsThisMonth($this->tenantId);

        $lists = $listModel->getWithCounts($this->tenantId);

        $this->view('reports/contacts', [
            'title' => 'Contacts Report',
            'total_contacts' => $totalContacts,
            'active_contacts' => $activeContacts,
            'bounced_contacts' => $bouncedContacts,
            'unsubscribed_contacts' => $unsubscribedContacts,
            'new_contacts_this_month' => $newContactsThisMonth,
            'lists' => $lists
        ]);
    }

    public function campaigns() {
        $campaignModel = new Campaign();
        $campaigns = $campaignModel->getByTenant($this->tenantId, 'sent');

        $reportData = [];

        foreach ($campaigns as $campaign) {
            $stats = $campaignModel->getCampaignStats($campaign['id'], $this->tenantId);

            $openRate = $stats['total_recipients'] > 0
                ? round(($stats['opened'] / $stats['total_recipients']) * 100, 2)
                : 0;

            $clickRate = $stats['total_recipients'] > 0
                ? round(($stats['clicked'] / $stats['total_recipients']) * 100, 2)
                : 0;

            $bounceRate = $stats['total_recipients'] > 0
                ? round(($stats['bounced'] / $stats['total_recipients']) * 100, 2)
                : 0;

            $unsubscribeRate = $stats['total_recipients'] > 0
                ? round(($stats['unsubscribed'] / $stats['total_recipients']) * 100, 2)
                : 0;

            $reportData[] = array_merge($campaign, $stats, [
                'open_rate' => $openRate,
                'click_rate' => $clickRate,
                'bounce_rate' => $bounceRate,
                'unsubscribe_rate' => $unsubscribeRate
            ]);
        }

        $this->view('reports/campaigns', [
            'title' => 'Campaign Performance Report',
            'campaigns' => $reportData
        ]);
    }

    public function monthly() {
        $startDate = date('Y-m-01 00:00:00');
        $endDate = date('Y-m-t 23:59:59');

        $db = Database::getInstance()->getConnection();

        $sql = "SELECT
                    COUNT(DISTINCT cr.campaign_id) as campaigns_sent,
                    COUNT(*) as total_sent,
                    SUM(CASE WHEN cr.status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                    SUM(CASE WHEN cr.status = 'opened' OR cr.open_count > 0 THEN 1 ELSE 0 END) as opened,
                    SUM(CASE WHEN cr.status = 'clicked' OR cr.click_count > 0 THEN 1 ELSE 0 END) as clicked,
                    SUM(CASE WHEN cr.status = 'bounced' THEN 1 ELSE 0 END) as bounced,
                    SUM(CASE WHEN cr.status = 'unsubscribed' THEN 1 ELSE 0 END) as unsubscribed
                FROM campaign_recipients cr
                JOIN campaigns c ON cr.campaign_id = c.id
                WHERE cr.tenant_id = :tenant_id
                AND c.sent_at >= :start_date
                AND c.sent_at <= :end_date";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            'tenant_id' => $this->tenantId,
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);

        $stats = $stmt->fetch();

        $this->view('reports/monthly', [
            'title' => 'Monthly Summary',
            'stats' => $stats,
            'month' => date('F Y')
        ]);
    }

    public function export() {
        $type = Request::get('type', 'contacts');

        if ($type === 'contacts') {
            $this->exportContacts();
        } elseif ($type === 'campaigns') {
            $this->exportCampaigns();
        }
    }

    private function exportContacts() {
        $contactModel = new Contact();
        $contacts = $contactModel->getByTenant($this->tenantId);

        $filename = 'contacts_report_' . date('Y-m-d_His') . '.csv';
        $filepath = __DIR__ . '/../../storage/uploads/' . $filename;

        $handle = fopen($filepath, 'w');
        fputcsv($handle, ['Email', 'First Name', 'Last Name', 'Phone', 'Status', 'Subscribed At', 'Unsubscribed At']);

        foreach ($contacts as $contact) {
            fputcsv($handle, [
                $contact['email'],
                $contact['first_name'],
                $contact['last_name'],
                $contact['phone'],
                $contact['status'],
                $contact['subscribed_at'],
                $contact['unsubscribed_at']
            ]);
        }

        fclose($handle);

        ActivityLogger::log('exported', 'Contacts report exported', 'report', null);

        Response::download($filepath, $filename);
    }

    private function exportCampaigns() {
        $campaignModel = new Campaign();
        $campaigns = $campaignModel->getByTenant($this->tenantId, 'sent');

        $filename = 'campaigns_report_' . date('Y-m-d_His') . '.csv';
        $filepath = __DIR__ . '/../../storage/uploads/' . $filename;

        $handle = fopen($filepath, 'w');
        fputcsv($handle, ['Campaign Name', 'Type', 'Total Recipients', 'Delivered', 'Opened', 'Clicked', 'Bounced', 'Unsubscribed', 'Sent At']);

        foreach ($campaigns as $campaign) {
            $stats = $campaignModel->getCampaignStats($campaign['id'], $this->tenantId);

            fputcsv($handle, [
                $campaign['name'],
                $campaign['type'],
                $stats['total_recipients'],
                $stats['delivered'],
                $stats['opened'],
                $stats['clicked'],
                $stats['bounced'],
                $stats['unsubscribed'],
                $campaign['sent_at']
            ]);
        }

        fclose($handle);

        ActivityLogger::log('exported', 'Campaigns report exported', 'report', null);

        Response::download($filepath, $filename);
    }
}
