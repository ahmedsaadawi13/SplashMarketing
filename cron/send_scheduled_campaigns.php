#!/usr/bin/env php
<?php
// FILE: /cron/send_scheduled_campaigns.php

// Set timezone to UTC
date_default_timezone_set('UTC');

// Load environment variables
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        list($key, $value) = explode('=', $line, 2);
        putenv(trim($key) . '=' . trim($value));
    }
}

// Autoload classes
spl_autoload_register(function ($class) {
    $paths = [
        __DIR__ . '/../app/core/' . $class . '.php',
        __DIR__ . '/../app/models/' . $class . '.php',
        __DIR__ . '/../app/helpers/' . $class . '.php',
    ];

    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

echo "[" . date('Y-m-d H:i:s') . "] Starting scheduled campaigns cron job\n";

try {
    $campaignModel = new Campaign();
    $scheduledCampaigns = $campaignModel->getScheduledCampaigns();

    echo "Found " . count($scheduledCampaigns) . " scheduled campaigns\n";

    foreach ($scheduledCampaigns as $campaign) {
        echo "Processing campaign ID: {$campaign['id']} - {$campaign['name']}\n";

        $quotaChecker = new QuotaChecker($campaign['tenant_id']);

        if ($campaign['type'] === 'email') {
            $check = $quotaChecker->canSendEmails($campaign['total_recipients']);
        } else {
            $check = $quotaChecker->canSendSMS($campaign['total_recipients']);
        }

        if (!$check['allowed']) {
            echo "Quota exceeded for campaign {$campaign['id']}: {$check['message']}\n";
            $campaignModel->update($campaign['id'], ['status' => 'canceled']);
            continue;
        }

        $campaignModel->update($campaign['id'], ['status' => 'sending']);

        processCampaignSending($campaign['id']);

        echo "Campaign {$campaign['id']} sent successfully\n";
    }

    echo "[" . date('Y-m-d H:i:s') . "] Cron job completed\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

function processCampaignSending($campaignId) {
    $campaignModel = new Campaign();
    $campaign = $campaignModel->find($campaignId);

    $recipientModel = new CampaignRecipient();
    $templateModel = new Template();

    $template = $templateModel->find($campaign['template_id']);
    $recipients = $recipientModel->getPendingRecipients($campaignId, 100);

    $logFile = __DIR__ . '/../storage/logs/' . ($campaign['type'] === 'email' ? 'email_log.txt' : 'sms_log.txt');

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

    $quotaChecker = new QuotaChecker($campaign['tenant_id']);
    if ($campaign['type'] === 'email') {
        $quotaChecker->incrementEmailsSent(count($recipients));
    } else {
        $quotaChecker->incrementSMSSent(count($recipients));
    }

    ActivityLogger::log(
        'sent',
        "Campaign sent via cron: {$campaign['total_recipients']} recipients",
        'campaign',
        $campaignId,
        $campaign['tenant_id']
    );
}
