// FILE: /app/controllers/TrackingController.php
<?php

class TrackingController extends Controller {

    public function __construct() {
        parent::__construct();
    }

    public function open() {
        $recipientId = Request::get('rid');

        if (!$recipientId) {
            $this->sendTrackingPixel();
        }

        $recipientModel = new CampaignRecipient();
        $recipient = $recipientModel->find($recipientId);

        if ($recipient) {
            $recipientModel->updateStatus($recipientId, 'opened', true, false);

            ActivityLogger::log(
                'opened',
                'Email opened',
                'campaign_recipient',
                $recipientId,
                $recipient['tenant_id']
            );
        }

        $this->sendTrackingPixel();
    }

    private function sendTrackingPixel() {
        header('Content-Type: image/png');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        $img = imagecreatetruecolor(1, 1);
        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefill($img, 0, 0, $transparent);
        imagesavealpha($img, true);

        imagepng($img);
        imagedestroy($img);
        exit;
    }

    public function click() {
        $recipientId = Request::get('rid');
        $url = Request::get('url');

        if (!$recipientId || !$url) {
            $this->redirect('/');
        }

        $url = urldecode($url);

        $recipientModel = new CampaignRecipient();
        $recipient = $recipientModel->find($recipientId);

        if ($recipient) {
            $recipientModel->updateStatus($recipientId, 'clicked', false, true);

            ActivityLogger::log(
                'clicked',
                'Link clicked: ' . substr($url, 0, 100),
                'campaign_recipient',
                $recipientId,
                $recipient['tenant_id']
            );
        }

        $this->redirect($url);
    }

    public function unsubscribe() {
        $contactId = Request::get('contact');
        $campaignId = Request::get('campaign');

        if (!$contactId) {
            echo "Invalid unsubscribe link";
            exit;
        }

        if (Request::isPost()) {
            $contactModel = new Contact();
            $contact = $contactModel->find($contactId);

            if ($contact) {
                $contactModel->unsubscribe($contactId, $contact['tenant_id']);

                if ($campaignId) {
                    $sql = "UPDATE campaign_recipients
                            SET status = 'unsubscribed'
                            WHERE contact_id = :contact_id AND campaign_id = :campaign_id";

                    $db = Database::getInstance()->getConnection();
                    $stmt = $db->prepare($sql);
                    $stmt->execute([
                        'contact_id' => $contactId,
                        'campaign_id' => $campaignId
                    ]);
                }

                ActivityLogger::log(
                    'unsubscribed',
                    'Contact unsubscribed',
                    'contact',
                    $contactId,
                    $contact['tenant_id']
                );

                $this->view('tracking/unsubscribe_success', [
                    'title' => 'Unsubscribed'
                ]);
            } else {
                echo "Contact not found";
            }
        } else {
            $this->view('tracking/unsubscribe_confirm', [
                'title' => 'Unsubscribe',
                'contact_id' => $contactId,
                'campaign_id' => $campaignId,
                'csrf_token' => CSRFToken::generate()
            ]);
        }
    }
}
