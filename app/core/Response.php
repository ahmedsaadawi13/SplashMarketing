// FILE: /app/core/Response.php
<?php

class Response {
    public static function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    public static function redirect($url, $statusCode = 302) {
        http_response_code($statusCode);
        header("Location: $url");
        exit;
    }

    public static function setStatusCode($code) {
        http_response_code($code);
    }

    public static function setHeader($key, $value) {
        header("$key: $value");
    }

    public static function download($filePath, $filename = null) {
        if (!file_exists($filePath)) {
            self::setStatusCode(404);
            echo "File not found";
            exit;
        }

        $filename = $filename ?? basename($filePath);

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }

    public static function text($content, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: text/plain');
        echo $content;
        exit;
    }
}
