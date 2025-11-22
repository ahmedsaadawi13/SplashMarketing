// FILE: /app/helpers/TemplateRenderer.php
<?php

class TemplateRenderer {
    public static function render($template, $contact, $trackingId = null) {
        $content = $template['body_html'] ?? $template['body_text'] ?? '';

        $placeholders = [
            '{{first_name}}' => $contact['first_name'] ?? '',
            '{{last_name}}' => $contact['last_name'] ?? '',
            '{{email}}' => $contact['email'] ?? '',
            '{{phone}}' => $contact['phone'] ?? '',
        ];

        if (!empty($contact['metadata_json'])) {
            $metadata = json_decode($contact['metadata_json'], true);
            if (is_array($metadata)) {
                foreach ($metadata as $key => $value) {
                    $placeholders["{{$key}}"] = $value;
                }
            }
        }

        $content = str_replace(array_keys($placeholders), array_values($placeholders), $content);

        if ($trackingId && $template['type'] === 'email') {
            $config = require __DIR__ . '/../../config/app.php';
            $baseUrl = rtrim($config['url'], '/');

            $trackingPixel = '<img src="' . $baseUrl . '/track/open?rid=' . $trackingId . '" width="1" height="1" alt="" />';
            $content .= $trackingPixel;

            $content = self::replaceLinksWithTracking($content, $trackingId, $baseUrl);
        }

        return $content;
    }

    public static function renderSubject($subject, $contact) {
        $placeholders = [
            '{{first_name}}' => $contact['first_name'] ?? '',
            '{{last_name}}' => $contact['last_name'] ?? '',
            '{{email}}' => $contact['email'] ?? '',
        ];

        return str_replace(array_keys($placeholders), array_values($placeholders), $subject);
    }

    private static function replaceLinksWithTracking($content, $trackingId, $baseUrl) {
        $pattern = '/<a\s+(?:[^>]*?\s+)?href="([^"]*)"([^>]*)>/i';

        $callback = function($matches) use ($trackingId, $baseUrl) {
            $originalUrl = $matches[1];

            if (strpos($originalUrl, $baseUrl . '/track/') === 0 ||
                strpos($originalUrl, $baseUrl . '/unsubscribe') === 0) {
                return $matches[0];
            }

            $encodedUrl = urlencode($originalUrl);
            $trackingUrl = $baseUrl . '/track/click?rid=' . $trackingId . '&url=' . $encodedUrl;

            return '<a href="' . $trackingUrl . '"' . $matches[2] . '>';
        };

        return preg_replace_callback($pattern, $callback, $content);
    }
}
